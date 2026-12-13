<?php
declare(strict_types=1);

namespace App\Services;

use App\Helpers\Security;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;

/**
 * Google OAuth 2.0 / OpenID Connect client with State, Nonce, PKCE (S256),
 * and full JWKS cryptographic ID token validation.
 */
final class GoogleOAuthService
{
    private const AUTH_ENDPOINT = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_ENDPOINT = 'https://oauth2.googleapis.com/token';
    private const JWKS_ENDPOINT = 'https://www.googleapis.com/oauth2/v3/certs';
    private const VALID_ISSUERS = ['https://accounts.google.com', 'accounts.google.com'];

    public function __construct(private readonly array $googleConfig)
    {
    }

    public function isConfigured(): bool
    {
        return !empty($this->googleConfig['client_id'])
            && !empty($this->googleConfig['client_secret'])
            && !empty($this->googleConfig['redirect_uri']);
    }

    public function buildAuthorizationUrl(): string
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('Google Sign-In is not configured.');
        }

        $state = Security::randomToken(32);
        $nonce = Security::randomToken(32);
        $codeVerifier = $this->base64UrlEncode(random_bytes(32));
        $codeChallenge = $this->base64UrlEncode(hash('sha256', $codeVerifier, true));

        $_SESSION['google_oauth'] = [
            'state' => $state,
            'nonce' => $nonce,
            'code_verifier' => $codeVerifier,
            'created_at' => time(),
        ];

        $params = [
            'client_id' => $this->googleConfig['client_id'],
            'redirect_uri' => $this->googleConfig['redirect_uri'],
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ];

        return self::AUTH_ENDPOINT . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Validates OAuth state, exchanges code with PKCE, verifies ID token signature and claims.
     *
     * @return array{sub: string, email: string, email_verified: bool, given_name: string, family_name: string}
     */
    public function handleCallback(string $code, string $returnedState): array
    {
        if (!$this->isConfigured()) {
            throw new \RuntimeException('Google Sign-In is not configured.');
        }

        $oauthSession = $_SESSION['google_oauth'] ?? null;
        unset($_SESSION['google_oauth']);

        if (!is_array($oauthSession) || empty($oauthSession['state']) || empty($oauthSession['nonce']) || empty($oauthSession['code_verifier'])) {
            throw new \RuntimeException('Google authentication session expired. Please try again.');
        }

        if ((time() - (int) ($oauthSession['created_at'] ?? 0)) > 600) {
            throw new \RuntimeException('Google authentication request timed out. Please try again.');
        }

        if (!hash_equals((string) $oauthSession['state'], $returnedState)) {
            throw new \RuntimeException('Invalid OAuth state parameter.');
        }

        $tokenResponse = $this->postForm(self::TOKEN_ENDPOINT, [
            'code' => $code,
            'client_id' => $this->googleConfig['client_id'],
            'client_secret' => $this->googleConfig['client_secret'],
            'redirect_uri' => $this->googleConfig['redirect_uri'],
            'grant_type' => 'authorization_code',
            'code_verifier' => $oauthSession['code_verifier'],
        ]);

        $idToken = $tokenResponse['id_token'] ?? '';
        if (!is_string($idToken) || $idToken === '') {
            throw new \RuntimeException('Google did not return an ID token.');
        }

        $jwks = $this->fetchJson(self::JWKS_ENDPOINT);
        $keys = JWK::parseKeySet($jwks);

        JWT::$leeway = 60;
        $claims = (array) JWT::decode($idToken, $keys);

        $iss = (string) ($claims['iss'] ?? '');
        $aud = (string) ($claims['aud'] ?? '');
        $exp = (int) ($claims['exp'] ?? 0);
        $nonce = (string) ($claims['nonce'] ?? '');
        $sub = (string) ($claims['sub'] ?? '');
        $email = strtolower(trim((string) ($claims['email'] ?? '')));
        $emailVerified = filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (!in_array($iss, self::VALID_ISSUERS, true)) {
            throw new \RuntimeException('Invalid Google ID token issuer.');
        }
        if (!hash_equals((string) $this->googleConfig['client_id'], $aud)) {
            throw new \RuntimeException('Invalid Google ID token audience.');
        }
        if ($exp <= time()) {
            throw new \RuntimeException('Google ID token has expired.');
        }
        if (!hash_equals((string) $oauthSession['nonce'], $nonce)) {
            throw new \RuntimeException('Invalid Google ID token nonce.');
        }
        if ($sub === '' || $email === '' || !$emailVerified) {
            throw new \RuntimeException('A verified Google email address is required to sign in.');
        }

        return [
            'sub' => $sub,
            'email' => $email,
            'email_verified' => true,
            'given_name' => trim((string) ($claims['given_name'] ?? '')),
            'family_name' => trim((string) ($claims['family_name'] ?? '')),
        ];
    }

    private function postForm(string $url, array $fields): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($fields, '', '&', PHP_QUERY_RFC3986),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
        ]);

        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($raw === false || $httpCode < 200 || $httpCode >= 300) {
            Security::logError('Google token exchange failed: HTTP ' . $httpCode . ' ' . $err);
            throw new \RuntimeException('Could not complete Google authentication.');
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Malformed token response from Google.');
        }
        return $decoded;
    }

    private function fetchJson(string $url): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $httpCode !== 200) {
            throw new \RuntimeException('Could not fetch Google public signing keys.');
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException('Invalid JWKS payload from Google.');
        }
        return $decoded;
    }

    private function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }
}
