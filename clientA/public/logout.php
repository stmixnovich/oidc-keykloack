<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/oidc.php';

start_session();

$idToken = isset($_SESSION['id_token']) && is_string($_SESSION['id_token']) ? $_SESSION['id_token'] : null;

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', (bool)$params['secure'], (bool)$params['httponly']);
}
session_destroy();

header('Location: ' . oidc_logout_url($idToken), true, 302);
exit;


