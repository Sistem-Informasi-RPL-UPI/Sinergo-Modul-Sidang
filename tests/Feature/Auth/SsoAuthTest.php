<?php

namespace Tests\Feature\Auth;

use App\Services\SsoService;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SsoAuthTest extends TestCase
{
    public function test_guest_is_redirected_to_login_from_root_and_protected_portals(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/mahasiswa/beranda')->assertRedirect('/login');
        $this->get('/dosen/beranda')->assertRedirect('/login');
        $this->get('/kaprodi/beranda')->assertRedirect('/login');
    }

    public function test_authenticated_user_root_redirects_to_role_home(): void
    {
        $this->actingAsMahasiswa();
        $this->get('/')->assertRedirect('/mahasiswa/beranda');

        $this->actingAsDosen();
        $this->get('/')->assertRedirect('/dosen/beranda');

        $this->actingAsKaprodi();
        $this->get('/')->assertRedirect('/kaprodi/beranda');

        $this->actingAsStaff();
        $this->get('/')->assertRedirect('/staff/beranda');
    }

    public function test_rbac_blocks_cross_portal_access_with_403(): void
    {
        $this->actingAsMahasiswa();
        $this->get('/mahasiswa/beranda')->assertStatus(200);
        $this->get('/dosen/beranda')->assertStatus(403);
        $this->get('/kaprodi/beranda')->assertStatus(403);
        $this->get('/staff/beranda')->assertStatus(403);

        $this->actingAsDosen();
        $this->get('/dosen/beranda')->assertStatus(200);
        $this->get('/mahasiswa/beranda')->assertStatus(403);
        $this->get('/kaprodi/beranda')->assertStatus(403);
        $this->get('/staff/beranda')->assertStatus(403);

        $this->actingAsKaprodi();
        $this->get('/kaprodi/beranda')->assertStatus(200);
        $this->get('/dosen/beranda')->assertStatus(200);
        $this->get('/staff/beranda')->assertStatus(200);
        $this->get('/mahasiswa/beranda')->assertStatus(403);

        $this->actingAsStaff();
        $this->get('/staff/beranda')->assertStatus(200);
        $this->get('/mahasiswa/beranda')->assertStatus(403);
        $this->get('/dosen/beranda')->assertStatus(403);
        $this->get('/kaprodi/beranda')->assertStatus(403);
    }

    public function test_sso_entry_routes_redirect_directly_to_sacibiru_with_pkce_state_and_nonce(): void
    {
        foreach (['/login', '/sso/login', '/auth/login'] as $entryUrl) {
            $response = $this->get($entryUrl);

            $response->assertStatus(302);
            $location = (string) $response->headers->get('Location');
            $this->assertStringStartsWith('https://verval-two.vercel.app/api/sso/authorize?', $location);

            parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
            $this->assertSame('code', $query['response_type'] ?? null);
            $this->assertSame('S256', $query['code_challenge_method'] ?? null);
            $this->assertNotEmpty($query['code_challenge'] ?? null);
            $this->assertNotEmpty($query['state'] ?? null);
            $this->assertNotEmpty($query['nonce'] ?? null);

            $response->assertSessionHas('sso_state', $query['state']);
            $response->assertSessionHas('sso_nonce', $query['nonce']);
            $this->assertNotEmpty(session('sso_code_verifier'));
        }
    }

    public function test_sso_callback_rejects_mismatched_state_with_401_error_page(): void
    {
        $response = $this->withSession([
            'sso_state' => 'expected-state-value',
            'sso_nonce' => 'expected-nonce-value',
            'sso_code_verifier' => 'expected-verifier-value',
        ])->get('/auth/callback?state=tampered-state&code=dummy-code');

        $response->assertStatus(401);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Auth/SsoError')
            ->has('message')
            ->has('logoutUrl')
        );
        $this->assertGuest();
    }

    public function test_sso_callback_displays_sanitized_error_description_and_logout_url(): void
    {
        $response = $this->withSession([
            'sso_state' => 'valid-state',
            'sso_nonce' => 'valid-nonce',
            'sso_code_verifier' => 'valid-verifier',
        ])->get('/auth/callback?state=valid-state&error=access_denied&error_description=' . urlencode('<b>Role Admin</b> tidak diizinkan mengakses modul ini.'));

        $response->assertStatus(401);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Auth/SsoError')
            ->where('message', 'Otorisasi SSO ditolak: Role Admin tidak diizinkan mengakses modul ini.')
            ->where('logoutUrl', fn (string $url) => str_starts_with($url, 'https://verval-two.vercel.app/api/sso/logout?'))
        );
        $this->assertGuest();
    }

    public function test_sso_callback_renders_loading_page_and_requires_pending_session_to_complete(): void
    {
        $callbackResponse = $this->withSession([
            'sso_state' => 'valid-state',
            'sso_nonce' => 'valid-nonce',
            'sso_code_verifier' => 'valid-verifier',
        ])->get('/auth/callback?state=valid-state&code=valid-auth-code');

        $callbackResponse->assertStatus(200);
        $callbackResponse->assertInertia(fn (Assert $page) => $page
            ->component('Auth/SsoCallback')
            ->missing('code')
        );
        $callbackResponse->assertSessionHas('sso_pending_code', 'valid-auth-code');
        $this->assertGuest();

        $completeWithoutPending = $this->post('/auth/callback/complete');
        $completeWithoutPending->assertStatus(401);
        $completeWithoutPending->assertInertia(fn (Assert $page) => $page
            ->component('Auth/SsoError')
            ->has('message')
        );
        $this->assertGuest();
    }

    public function test_sso_role_normalization_allows_only_three_portal_roles(): void
    {
        $service = app(SsoService::class);

        $this->assertSame('mahasiswa', $service->normalizeRole('Mahasiswa'));
        $this->assertSame('dosen', $service->normalizeRole('Dosen'));
        $this->assertSame('kaprodi', $service->normalizeRole('Kaprodi'));
        $this->assertSame('staff_kaprodi', $service->normalizeRole('Staff_Kaprodi'));
        $this->assertSame('staff_kaprodi', $service->normalizeRole('Staff Kaprodi'));
        $this->assertNull($service->normalizeRole('Admin'));
        $this->assertNull($service->normalizeRole('superadmin'));
        $this->assertNull($service->normalizeRole(''));
    }

    public function test_logout_invalidates_local_session_and_redirects_to_sso_logout(): void
    {
        $this->actingAsMahasiswa();

        $response = $this->post('/auth/logout');

        $response->assertStatus(302);
        $location = (string) $response->headers->get('Location');
        $this->assertStringStartsWith('https://verval-two.vercel.app/api/sso/logout?', $location);
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('sinergo-modul-sidang', $query['client_id'] ?? null);
        $this->assertNotEmpty($query['post_logout_redirect_uri'] ?? null);
        $this->assertGuest();
    }

    public function test_verify_id_token_tolerates_clock_skew_leeway_and_rejects_expired_tokens(): void
    {
        $opensslConfig = 'C:/php-8.5.5/extras/ssl/openssl.cnf';
        $options = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];
        if (is_file($opensslConfig)) {
            $options['config'] = $opensslConfig;
        }

        $keyResource = openssl_pkey_new($options);
        if ($keyResource === false) {
            $this->markTestSkipped('OpenSSL RSA key generation tidak tersedia pada lingkungan ini.');
        }

        openssl_pkey_export($keyResource, $privateKeyPem, null, is_file($opensslConfig) ? ['config' => $opensslConfig] : null);
        $details = openssl_pkey_get_details($keyResource);
        $this->assertIsArray($details);

        $b64Url = static fn (string $bytes): string => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
        $kid = 'test-rsa-key-1';
        $jwks = [
            'keys' => [
                [
                    'kty' => 'RSA',
                    'kid' => $kid,
                    'alg' => 'RS256',
                    'use' => 'sig',
                    'n' => $b64Url($details['rsa']['n']),
                    'e' => $b64Url($details['rsa']['e']),
                ],
            ],
        ];

        Cache::put('sso.jwks', $jwks, 300);

        $service = app(SsoService::class);
        $now = time();
        $clientId = (string) config('sso.client_id', 'sinergo-modul-sidang');
        $issuer = rtrim((string) config('sso.url', 'https://verval-two.vercel.app'), '/');

        $skewedToken = JWT::encode([
            'iss' => $issuer,
            'aud' => $clientId,
            'sub' => 'user-skew-1',
            'email' => 'dosen.uji@upi.edu',
            'role' => 'dosen',
            'nonce' => 'nonce-skew-1',
            'iat' => $now + 5,
            'nbf' => $now + 5,
            'exp' => $now + 300,
        ], $privateKeyPem, 'RS256', $kid);

        $claims = $service->verifyIdToken($skewedToken, 'nonce-skew-1');
        $this->assertSame('user-skew-1', $claims['sub'] ?? null);

        $expiredToken = JWT::encode([
            'iss' => $issuer,
            'aud' => $clientId,
            'sub' => 'user-expired-1',
            'email' => 'dosen.uji@upi.edu',
            'role' => 'dosen',
            'nonce' => 'nonce-expired-1',
            'iat' => $now - 600,
            'exp' => $now - 120,
        ], $privateKeyPem, 'RS256', $kid);

        $this->expectException(ExpiredException::class);
        $service->verifyIdToken($expiredToken, 'nonce-expired-1');
    }
}
