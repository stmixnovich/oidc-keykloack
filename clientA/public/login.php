<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/oidc.php';

start_session();

$provider = oidc_provider();

// CSRF protection
$options = [
    'scope' => 'openid profile email',
];

$loginHint = isset($_GET['login_hint']) && is_string($_GET['login_hint']) ? trim($_GET['login_hint']) : '';
if ($loginHint !== '') {
    $options['login_hint'] = $loginHint;
}

$nonce = bin2hex(random_bytes(16));
$_SESSION['oidc_nonce'] = $nonce;
$options['nonce'] = $nonce;

$codeVerifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
$_SESSION['pkce_code_verifier'] = $codeVerifier;
$codeChallenge = rtrim(strtr(base64_encode(hash('sha256', $codeVerifier, true)), '+/', '-_'), '=');
$options['code_challenge'] = $codeChallenge;
$options['code_challenge_method'] = 'S256';

$authorizationUrl = $provider->getAuthorizationUrl($options);
$_SESSION['oauth2state'] = $provider->getState();

header('Location: ' . $authorizationUrl, true, 302);
exit;


