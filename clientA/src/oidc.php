<?php

declare(strict_types=1);

require_once __DIR__ . '/Config.php';

use App\Config;
use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use GuzzleHttp\Client as HttpClient;
use League\OAuth2\Client\Provider\GenericProvider;

require_once __DIR__ . '/../vendor/autoload.php';

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => false,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function oidc_provider(): GenericProvider
{
    $authBase = Config::oidcAuthBaseUrl();
    $internalBase = Config::oidcInternalBaseUrl();

    return new GenericProvider([
        'clientId' => Config::oidcClientId(),
        'clientSecret' => Config::oidcClientSecret(),
        'redirectUri' => Config::callbackUrl(),
        'scopeSeparator' => ' ',

        // Browser redirect endpoints:
        'urlAuthorize' => $authBase . '/protocol/openid-connect/auth',

        // Server-to-server endpoints:
        'urlAccessToken' => $internalBase . '/protocol/openid-connect/token',
        'urlResourceOwnerDetails' => $internalBase . '/protocol/openid-connect/userinfo',

        // Default scopes (if not overridden in login.php)
        'scopes' => ['openid', 'profile', 'email'],
    ]);
}

function oidc_refresh(GenericProvider $provider, string $refreshToken): \League\OAuth2\Client\Token\AccessTokenInterface
{
    return $provider->getAccessToken('refresh_token', [
        'refresh_token' => $refreshToken,
    ]);
}

function oidc_userinfo(string $accessToken): array
{
    $internalBase = \App\Config::oidcInternalBaseUrl();
    $url = $internalBase . '/protocol/openid-connect/userinfo';

    $http = new HttpClient([
        'timeout' => 10,
    ]);

    $resp = $http->get($url, [
        'headers' => [
            'Authorization' => 'Bearer ' . $accessToken,
            'Accept' => 'application/json',
        ],
    ]);

    $json = (string)$resp->getBody();
    $data = json_decode($json, true);
    if (!is_array($data)) {
        throw new RuntimeException('Invalid userinfo JSON');
    }
    return $data;
}

function oidc_fetch_json(string $url): array
{
    $http = new HttpClient([
        'timeout' => 10,
    ]);

    $resp = $http->get($url, [
        'headers' => [
            'Accept' => 'application/json',
        ],
    ]);

    $json = (string)$resp->getBody();
    $data = json_decode($json, true);
    if (!is_array($data)) {
        throw new \RuntimeException("Invalid JSON from {$url}");
    }
    return $data;
}

function oidc_verify_id_token(string $idToken, ?string $expectedNonce): array
{
    $internalBase = \App\Config::oidcInternalBaseUrl();

    // JWKS (public keys) endpoint in Keycloak realm
    $jwks = oidc_fetch_json($internalBase . '/protocol/openid-connect/certs');
    $keys = JWK::parseKeySet($jwks);

    $decoded = (array) JWT::decode($idToken, $keys);

    $allowedIssuers = [
        \App\Config::oidcAuthBaseUrl(),
        \App\Config::oidcInternalBaseUrl(),
    ];
    $iss = isset($decoded['iss']) && is_string($decoded['iss']) ? $decoded['iss'] : null;
    if ($iss === null || !in_array($iss, $allowedIssuers, true)) {
        throw new \RuntimeException('Invalid id_token issuer');
    }

    $aud = $decoded['aud'] ?? null;
    $clientId = \App\Config::oidcClientId();
    $audOk = false;
    if (is_string($aud)) {
        $audOk = ($aud === $clientId);
    } elseif (is_array($aud)) {
        $audOk = in_array($clientId, $aud, true);
    }
    if (!$audOk) {
        throw new \RuntimeException('Invalid id_token audience');
    }

    if ($expectedNonce !== null) {
        $nonce = isset($decoded['nonce']) && is_string($decoded['nonce']) ? $decoded['nonce'] : null;
        if ($nonce === null || hash_equals($expectedNonce, $nonce) === false) {
            throw new \RuntimeException('Invalid id_token nonce');
        }
    }

    return $decoded;
}

function oidc_logout_url(?string $idTokenHint = null): string
{
    $authBase = \App\Config::oidcAuthBaseUrl();
    $params = [
        'post_logout_redirect_uri' => \App\Config::appBaseUrl() . '/',
    ];
    if ($idTokenHint) {
        $params['id_token_hint'] = $idTokenHint;
    }

    return $authBase . '/protocol/openid-connect/logout?' . http_build_query($params);
}


