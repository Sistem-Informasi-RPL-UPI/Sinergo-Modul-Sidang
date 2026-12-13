<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SsoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Throwable;

class SsoAuthController extends Controller
{
    public function __construct(private readonly SsoService $ssoService)
    {
    }

    /**
     * Arahkan pengguna langsung ke halaman otorisasi SSO Sacibiru dengan PKCE S256, state, dan nonce.
     */
    public function redirectToSso(Request $request): RedirectResponse
    {
        if ($request->user()) {
            return redirect()->to(SsoService::homeRouteForRole($request->user()->role));
        }

        $state = Str::random(40);
        $nonce = Str::random(40);
        $pkce = $this->ssoService->generatePkcePair();

        $request->session()->put([
            'sso_state' => $state,
            'sso_nonce' => $nonce,
            'sso_code_verifier' => $pkce['verifier'],
        ]);

        $authorizeUrl = $this->ssoService->buildAuthorizationUrl(
            $state,
            $nonce,
            $pkce['challenge']
        );

        return redirect()->away($authorizeUrl);
    }

    /**
     * Validasi awal callback OIDC, lalu tampilkan layar loading sebelum pertukaran token PKCE.
     */
    public function callback(Request $request): SymfonyResponse
    {
        $expectedState = (string) $request->session()->get('sso_state', '');
        $expectedNonce = (string) $request->session()->get('sso_nonce', '');
        $codeVerifier = (string) $request->session()->get('sso_code_verifier', '');

        $clearAuthSession = static function () use ($request): void {
            $request->session()->forget(['sso_state', 'sso_nonce', 'sso_code_verifier', 'sso_pending_code']);
        };

        $providedState = (string) $request->query('state', '');
        if ($expectedState === '' || $providedState === '' || ! hash_equals($expectedState, $providedState)) {
            $clearAuthSession();

            return $this->renderSsoError(
                $request,
                'Sesi autentikasi SSO tidak valid atau sudah kedaluwarsa. Silakan coba masuk kembali melalui SSO.'
            );
        }

        if ($request->filled('error')) {
            $clearAuthSession();
            $description = trim(strip_tags((string) $request->query('error_description', '')));
            $safeDescription = $description !== '' ? Str::limit($description, 200) : '';
            $message = $safeDescription !== ''
                ? 'Otorisasi SSO ditolak: '.$safeDescription
                : 'Proses otorisasi SSO dibatalkan atau ditolak oleh server identitas.';

            return $this->renderSsoError($request, $message);
        }

        $code = trim((string) $request->query('code', ''));
        if ($code === '' || $expectedNonce === '' || $codeVerifier === '') {
            $clearAuthSession();

            return $this->renderSsoError($request, 'Parameter otorisasi SSO tidak lengkap.');
        }

        $request->session()->put('sso_pending_code', $code);

        return Inertia::render('Auth/SsoCallback')->toResponse($request);
    }

    /**
     * Selesaikan pertukaran kode PKCE, verifikasi ID token, sinkronkan user ke PostgreSQL, lalu masuk ke portal.
     */
    public function completeCallback(Request $request): SymfonyResponse
    {
        $code = (string) $request->session()->pull('sso_pending_code', '');
        $expectedNonce = (string) $request->session()->pull('sso_nonce', '');
        $codeVerifier = (string) $request->session()->pull('sso_code_verifier', '');
        $request->session()->forget('sso_state');

        if ($code === '' || $expectedNonce === '' || $codeVerifier === '') {
            return $this->renderSsoError(
                $request,
                'Sesi autentikasi SSO tidak valid atau sudah kedaluwarsa. Silakan coba masuk kembali melalui SSO.'
            );
        }

        try {
            $tokens = $this->ssoService->exchangeCodeForTokens($code, $codeVerifier);
            $idToken = (string) ($tokens['id_token'] ?? '');
            if ($idToken === '') {
                return $this->renderSsoError($request, 'ID token SSO tidak ditemukan pada respons otorisasi.');
            }

            $claims = $this->ssoService->verifyIdToken($idToken, $expectedNonce);

            if (
                (! isset($claims['email']) || ! isset($claims['role']) || ! isset($claims['name']))
                && ! empty($tokens['access_token'])
            ) {
                $userInfo = $this->ssoService->fetchUserInfo((string) $tokens['access_token']);
                $claims = array_merge($userInfo, $claims);
            }

            $user = $this->ssoService->syncUser($claims);

            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->put('sso_id_token', $idToken);

            return redirect()->to(self::resolveSafeIntendedUrl($request, $user->role));
        } catch (Throwable $e) {
            Log::warning('SSO callback failed', [
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return $this->renderSsoError(
                $request,
                'Verifikasi identitas SSO gagal atau role akun tidak memiliki akses ke Modul Sidang.'
            );
        }
    }

    /**
     * Akhiri sesi aplikasi lokal dan arahkan ke endpoint logout SSO Sacibiru.
     */
    public function logout(Request $request): SymfonyResponse
    {
        $idToken = $request->session()->get('sso_id_token');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Inertia::location(
            $this->ssoService->buildLogoutUrl(is_string($idToken) ? $idToken : null)
        );
    }

    /**
     * Pastikan tujuan redirect pasca-login tetap same-origin dan sesuai otorisasi role pengguna.
     */
    public static function resolveSafeIntendedUrl(Request $request, ?string $role): string
    {
        $fallback = SsoService::homeRouteForRole($role);
        $rawIntended = $request->session()->pull('url.intended');

        if (! is_string($rawIntended)) {
            return $fallback;
        }

        $intended = trim($rawIntended);
        if ($intended === '' || str_starts_with($intended, '//') || preg_match('/[\x00-\x1F\x7F\\\\]/', $intended) === 1) {
            return $fallback;
        }

        $parsed = parse_url($intended);
        if (! is_array($parsed)) {
            return $fallback;
        }

        if (isset($parsed['scheme']) || isset($parsed['host'])) {
            $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
            $host = strtolower((string) ($parsed['host'] ?? ''));
            if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
                return $fallback;
            }

            $intendedOrigin = $scheme.'://'.$host.(isset($parsed['port']) ? ':'.$parsed['port'] : '');
            if ($intendedOrigin !== strtolower($request->getSchemeAndHttpHost())) {
                return $fallback;
            }
        }

        $path = '/'.ltrim((string) ($parsed['path'] ?? ''), '/');
        $allowedByRole = match ($role) {
            'mahasiswa' => str_starts_with($path, '/mahasiswa'),
            'dosen' => str_starts_with($path, '/dosen'),
            'kaprodi' => str_starts_with($path, '/kaprodi') || str_starts_with($path, '/dosen') || str_starts_with($path, '/staff'),
            'staff_kaprodi' => str_starts_with($path, '/staff'),
            default => false,
        };

        if (! $allowedByRole) {
            return $fallback;
        }

        return isset($parsed['query']) && $parsed['query'] !== ''
            ? $path.'?'.$parsed['query']
            : $path;
    }

    private function renderSsoError(Request $request, string $message): SymfonyResponse
    {
        return Inertia::render('Auth/SsoError', [
            'message' => $message,
            'logoutUrl' => $this->ssoService->buildLogoutUrl(),
        ])->toResponse($request)->setStatusCode(401);
    }
}
