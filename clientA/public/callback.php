<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/oidc.php';

start_session();

if (isset($_GET['error']) && is_string($_GET['error'])) {
    $desc = isset($_GET['error_description']) && is_string($_GET['error_description']) ? $_GET['error_description'] : '';
    http_response_code(400);
    echo "OIDC error: " . htmlspecialchars($_GET['error']) . "\n" . htmlspecialchars($desc);
    exit;
}

if (!isset($_GET['state'], $_SESSION['oauth2state']) || !is_string($_GET['state'])) {
    http_response_code(400);
    echo "Missing state";
    exit;
}

if (hash_equals($_SESSION['oauth2state'], $_GET['state']) === false) {
    unset($_SESSION['oauth2state']);
    http_response_code(400);
    echo "Invalid state";
    exit;
}

if (!isset($_GET['code']) || !is_string($_GET['code'])) {
    http_response_code(400);
    echo "Missing code";
    exit;
}

$provider = oidc_provider();

try {
    $codeVerifier = isset($_SESSION['pkce_code_verifier']) && is_string($_SESSION['pkce_code_verifier'])
        ? $_SESSION['pkce_code_verifier']
        : null;
    if ($codeVerifier === null) {
        throw new \RuntimeException('Missing PKCE code_verifier in session');
    }

    $token = $provider->getAccessToken('authorization_code', [
        'code' => $_GET['code'],
        'code_verifier' => $codeVerifier,
    ]);
} catch (\Throwable $e) {
    http_response_code(500);
    echo "Token exchange failed: " . htmlspecialchars($e->getMessage());
    exit;
}

$accessToken = $token->getToken();
$refreshToken = $token->getRefreshToken();
$expiresAt = $token->getExpires();
$values = $token->getValues();
$idToken = is_array($values) && isset($values['id_token']) && is_string($values['id_token']) ? $values['id_token'] : null;

if ($idToken === null) {
    http_response_code(500);
    echo "Missing id_token in token response";
    exit;
}

try {
    $expectedNonce = isset($_SESSION['oidc_nonce']) && is_string($_SESSION['oidc_nonce']) ? $_SESSION['oidc_nonce'] : null;
    $idClaims = oidc_verify_id_token($idToken, $expectedNonce);
} catch (\Throwable $e) {
    http_response_code(500);
    echo "id_token validation failed: " . htmlspecialchars($e->getMessage());
    exit;
}

try {
    $userInfo = oidc_userinfo($accessToken);
} catch (\Throwable $e) {
    http_response_code(500);
    echo "Userinfo failed: " . htmlspecialchars($e->getMessage());
    exit;
}

$_SESSION['user'] = $userInfo;
$_SESSION['access_token'] = $accessToken;
$_SESSION['id_token'] = $idToken;
$_SESSION['id_claims'] = $idClaims;
$_SESSION['refresh_token'] = $refreshToken;
$_SESSION['access_token_expires_at'] = $expiresAt;

header('Location: /', true, 302);
exit;


