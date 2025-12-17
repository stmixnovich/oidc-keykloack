<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/oidc.php';

start_session();

$provider = oidc_provider();

// Auto-refresh access token if expired (or close to expiring)
$expiresAt = isset($_SESSION['access_token_expires_at']) && is_int($_SESSION['access_token_expires_at'])
    ? $_SESSION['access_token_expires_at']
    : null;
$refreshToken = isset($_SESSION['refresh_token']) && is_string($_SESSION['refresh_token'])
    ? $_SESSION['refresh_token']
    : null;

if ($expiresAt !== null && $refreshToken !== null && time() >= ($expiresAt - 15)) {
    try {
        $newToken = oidc_refresh($provider, $refreshToken);
        $_SESSION['access_token'] = $newToken->getToken();
        $_SESSION['refresh_token'] = $newToken->getRefreshToken() ?? $_SESSION['refresh_token'];
        $_SESSION['access_token_expires_at'] = $newToken->getExpires();

        $values = $newToken->getValues();
        $newIdToken = is_array($values) && isset($values['id_token']) && is_string($values['id_token']) ? $values['id_token'] : null;
        if ($newIdToken !== null) {
            $expectedNonce = isset($_SESSION['oidc_nonce']) && is_string($_SESSION['oidc_nonce']) ? $_SESSION['oidc_nonce'] : null;
            $_SESSION['id_claims'] = oidc_verify_id_token($newIdToken, $expectedNonce);
            $_SESSION['id_token'] = $newIdToken;
        }

        $_SESSION['user'] = oidc_userinfo($_SESSION['access_token']);
    } catch (\Throwable $e) {
        // If refresh fails (revoked/expired), require re-login.
        unset($_SESSION['user'], $_SESSION['access_token'], $_SESSION['refresh_token'], $_SESSION['access_token_expires_at'], $_SESSION['id_token'], $_SESSION['id_claims']);
    }
}

$user = $_SESSION['user'] ?? null;
$idClaims = $_SESSION['id_claims'] ?? null;
$clientId = \App\Config::oidcClientId();

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($clientId) ?> — OIDC SSO demo</title>
    <style>
        body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; margin: 40px; }
        .box { max-width: 860px; padding: 20px; border: 1px solid #ddd; border-radius: 12px; }
        .row { display: flex; gap: 12px; flex-wrap: wrap; align-items: center; }
        a.btn { display: inline-block; padding: 10px 14px; border-radius: 10px; border: 1px solid #222; text-decoration: none; color: #222; }
        a.btn.primary { background: #222; color: #fff; }
        pre { background: #f6f6f6; padding: 12px; border-radius: 10px; overflow: auto; }
        .muted { color: #666; }
    </style>
</head>
<body>
<div class="box">
    <h2><?= htmlspecialchars($clientId) ?></h2>
    <p class="muted">OIDC Authorization Code Flow (Keycloak realm: <code>sso</code>)</p>

    <?php if (!$user): ?>
        <p><strong>You are not authorized</strong></p>
        <form class="row" action="/login.php" method="get">
            <button class="btn primary" type="submit" style="cursor:pointer;">Login via Keycloak (SSO)</button>
            <a class="btn" href="http://localhost:8082/" target="_blank" rel="noreferrer">Open clientB</a>
        </form>
        <p class="muted" style="margin-top:10px;">Password is entered on the Keycloak (IdP) side — this is correct for OIDC SSO.</p>
    <?php else: ?>
        <p><strong>You are authorized</strong></p>
        <div class="row">
            <a class="btn" href="/logout.php">Logout</a>
            <a class="btn" href="http://localhost:8082/" target="_blank" rel="noreferrer">Open clientB (SSO)</a>
        </div>
        <h3>userinfo</h3>
        <pre><?= htmlspecialchars(json_encode($user, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
        <h3>id_token claims</h3>
        <pre><?= htmlspecialchars(json_encode($idClaims, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
    <?php endif; ?>
</div>
</body>
</html>


