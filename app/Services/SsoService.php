<?php

namespace App\Services;

use App\Models\User;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SsoService
{
    /**
     * Hasilkan pasangan PKCE verifier dan code_challenge metode S256.
     *
     * @return array{verifier: string, challenge: string}
     */
    public function generatePkcePair(): array
    {
        $verifier = $this->base64UrlEncode(random_bytes(32));
        $challenge = $this->base64UrlEncode(hash('sha256', $verifier, true));

        return [
            'verifier' => $verifier,
            'challenge' => $challenge,
        ];
    }

    /**
     * Susun URL otorisasi OIDC untuk mengarahkan pengguna ke halaman login SSO.
     */
    public function buildAuthorizationUrl(string $state, string $nonce, string $codeChallenge): string
    {
        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $this->clientId(),
            'redirect_uri' => $this->resolveRedirectUri(),
            'scope' => 'openid profile email',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);

        return $this->baseUrl().'/api/sso/authorize?'.$query;
    }

    /**
     * Tukar authorization code dengan token akses dan ID token dari server SSO.
     *
     * @return array<string, mixed>
     */
    public function exchangeCodeForTokens(string $code, string $codeVerifier): array
    {
        $payload = [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => $this->resolveRedirectUri(),
            'client_id' => $this->clientId(),
            'code_verifier' => $codeVerifier,
        ];

        $secret = (string) config('sso.client_secret', '');
        if ($secret !== '') {
            $payload['client_secret'] = $secret;
        }

        $response = $this->httpClient()
            ->asForm()
            ->post($this->baseUrl().'/api/sso/token', $payload);

        $response->throw();

        $decoded = $response->json();
        if (! is_array($decoded)) {
            throw new RuntimeException('Respons token SSO tidak valid.');
        }

        return $decoded;
    }

    /**
     * Verifikasi tanda tangan RS256 JWKS dan klaim wajib pada ID token OIDC.
     *
     * @return array<string, mixed>
     */
    public function verifyIdToken(string $idToken, string $expectedNonce): array
    {
        $jwks = $this->fetchJwks();
        $keys = JWK::parseKeySet($jwks, 'RS256');

        $previousLeeway = JWT::$leeway;
        JWT::$leeway = 60;

        try {
            $decoded = (array) JWT::decode($idToken, $keys);
        } finally {
            JWT::$leeway = $previousLeeway;
        }

        $issuer = rtrim((string) ($decoded['iss'] ?? ''), '/');
        if ($issuer !== $this->baseUrl()) {
            throw new RuntimeException('Issuer ID token SSO tidak sesuai.');
        }

        $audience = $decoded['aud'] ?? null;
        $validAudience = is_array($audience)
            ? in_array($this->clientId(), $audience, true)
            : $audience === $this->clientId();

        if (! $validAudience) {
            throw new RuntimeException('Audience ID token SSO tidak sesuai.');
        }

        if (array_key_exists('nonce', $decoded)) {
            $tokenNonce = (string) ($decoded['nonce'] ?? '');
            if ($tokenNonce === '' || ! hash_equals($expectedNonce, $tokenNonce)) {
                throw new RuntimeException('Nonce ID token SSO tidak cocok.');
            }
        }

        if (trim((string) ($decoded['sub'] ?? '')) === '') {
            throw new RuntimeException('Subject ID token SSO kosong.');
        }

        return $decoded;
    }

    /**
     * Ambil klaim profil tambahan dari endpoint UserInfo OIDC.
     *
     * @return array<string, mixed>
     */
    public function fetchUserInfo(string $accessToken): array
    {
        $response = $this->httpClient()
            ->withToken($accessToken)
            ->get($this->baseUrl().'/api/sso/userinfo');

        $response->throw();

        $decoded = $response->json();

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Normalisasi role dari SSO dengan kebijakan fail-closed untuk nilai tidak dikenal.
     */
    public function normalizeRole(?string $rawRole): ?string
    {
        $normalized = strtolower(trim((string) $rawRole));

        return match ($normalized) {
            'mahasiswa', 'dosen', 'kaprodi' => $normalized,
            'staff_kaprodi', 'staff kaprodi', 'staff-kaprodi' => 'staff_kaprodi',
            default => null,
        };
    }

    /**
     * Sinkronkan klaim pengguna terverifikasi ke tabel users PostgreSQL.
     *
     * @param array<string, mixed> $claims
     */
    public function syncUser(array $claims): User
    {
        $sub = trim((string) ($claims['sub'] ?? ''));
        $email = strtolower(trim((string) ($claims['email'] ?? '')));
        $role = $this->normalizeRole(isset($claims['role']) ? (string) $claims['role'] : null);

        if ($sub === '' || $email === '' || $role === null) {
            throw new RuntimeException('Klaim identitas atau role SSO tidak lengkap.');
        }

        $user = User::query()
            ->where('sso_sub', $sub)
            ->orWhere('email', $email)
            ->first();

        $name = trim((string) ($claims['name'] ?? ($user?->name ?? $email)));
        $rawIdentifier = isset($claims['nip']) ? trim((string) $claims['nip']) : '';
        $rawNim = isset($claims['nim']) ? trim((string) $claims['nim']) : '';

        $attributes = [
            'sso_sub' => $sub,
            'email' => $email,
            'name' => $name !== '' ? $name : $email,
            'role' => $role,
            'email_verified_at' => $user?->email_verified_at ?? now(),
        ];

        if ($role === 'mahasiswa') {
            $attributes['nim'] = $rawNim !== '' ? $rawNim : ($rawIdentifier !== '' ? $rawIdentifier : $user?->nim);
            $attributes['nip'] = null;
        } else {
            $attributes['nip'] = $rawIdentifier !== '' ? $rawIdentifier : $user?->nip;
            $attributes['nim'] = null;
        }

        if ($user) {
            $user->forceFill($attributes)->save();

            return $user;
        }

        return User::create($attributes);
    }

    /**
     * Tentukan rute beranda sesuai role pengguna.
     */
    public static function homeRouteForRole(?string $role): string
    {
        return match ($role) {
            'mahasiswa' => '/mahasiswa/beranda',
            'dosen' => '/dosen/beranda',
            'kaprodi' => '/kaprodi/beranda',
            'staff_kaprodi' => '/staff/beranda',
            default => '/sso/login',
        };
    }

    /**
     * Susun URL Single Logout pada penyedia SSO.
     */
    public function buildLogoutUrl(?string $idTokenHint = null): string
    {
        $params = [
            'client_id' => $this->clientId(),
            'post_logout_redirect_uri' => $this->resolvePostLogoutUri(),
        ];

        if ($idTokenHint !== null && $idTokenHint !== '') {
            $params['id_token_hint'] = $idTokenHint;
        }

        return $this->baseUrl().'/api/sso/logout?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * @return array<string, mixed>
     */
    protected function fetchJwks(): array
    {
        $ttl = max(60, (int) config('sso.jwks_cache_ttl', 300));

        return Cache::remember('sso.jwks', $ttl, function (): array {
            $response = $this->httpClient()
                ->get($this->baseUrl().'/api/sso/jwks');

            $response->throw();

            $decoded = $response->json();
            if (! is_array($decoded) || ! isset($decoded['keys'])) {
                throw new RuntimeException('JWKS SSO tidak valid.');
            }

            return $decoded;
        });
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('sso.url', 'https://verval-two.vercel.app'), '/');
    }

    private function clientId(): string
    {
        return (string) config('sso.client_id', 'sinergo-modul-sidang');
    }

    private function resolveRedirectUri(): string
    {
        $configured = trim((string) config('sso.redirect_uri', ''));

        return $configured !== '' ? $configured : url('/auth/callback');
    }

    private function resolvePostLogoutUri(): string
    {
        $configured = trim((string) config('sso.post_logout_uri', ''));

        return $configured !== '' ? $configured : url('/');
    }

    private function httpClient(): PendingRequest
    {
        $client = Http::acceptJson()->timeout(10);
        $caBundle = $this->resolveCaBundlePath();

        if ($caBundle !== null) {
            $client = $client->withOptions(['verify' => $caBundle]);
        }

        return $client;
    }

    private function resolveCaBundlePath(): ?string
    {
        $configured = trim((string) config('sso.ca_bundle', ''));
        if ($configured !== '' && is_file($configured)) {
            return $configured;
        }

        if (trim((string) ini_get('curl.cainfo')) !== '' || trim((string) ini_get('openssl.cafile')) !== '') {
            return null;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $candidates = [
                'C:\\Program Files\\Git\\mingw64\\etc\\ssl\\certs\\ca-bundle.crt',
                'C:\\Program Files\\Git\\usr\\ssl\\certs\\ca-bundle.crt',
            ];

            foreach ($candidates as $candidate) {
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    private function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }
}
