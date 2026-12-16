<?php
/**
 * Stateless Signed-Cookie Authentication for RJB CMS
 * Works on both Vercel Serverless PHP and local XAMPP.
 */

function cmsGetCredentials() {
    $user = getenv('ADMIN_USERNAME') ?: 'admin';
    $pass = getenv('ADMIN_PASSWORD') ?: 'rhonadmin2026';
    return [$user, $pass];
}

function cmsGetSigningSecret() {
    [, $pass] = cmsGetCredentials();
    return getenv('ADMIN_SECRET') ?: hash('sha256', 'rjb_cms_salt_' . $pass);
}

function cmsIsAuthenticated() {
    if (empty($_COOKIE['rjb_cms_auth'])) {
        return false;
    }

    $parts = explode('|', (string)$_COOKIE['rjb_cms_auth']);
    if (count($parts) !== 3) {
        return false;
    }

    [$user, $expires, $sig] = $parts;
    [$expectedUser] = cmsGetCredentials();

    if ($user !== $expectedUser || (int)$expires < time()) {
        return false;
    }

    $expectedSig = hash_hmac('sha256', $user . '|' . $expires, cmsGetSigningSecret());
    return hash_equals($expectedSig, $sig);
}

function cmsSetAuthCookie($username) {
    $expires = time() + 86400 * 7; // 7 days
    $payload = $username . '|' . $expires;
    $sig = hash_hmac('sha256', $payload, cmsGetSigningSecret());
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    setcookie('rjb_cms_auth', $payload . '|' . $sig, [
        'expires' => $expires,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

function cmsClearAuthCookie() {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    setcookie('rjb_cms_auth', '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

function cmsHandleAuthRequest() {
    if (isset($_GET['logout'])) {
        cmsClearAuthCookie();
        header('Location: index.php');
        exit;
    }

    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cms_login'])) {
        $inputUser = trim((string)($_POST['cms_username'] ?? ''));
        $inputPass = (string)($_POST['cms_password'] ?? '');
        [$expectedUser, $expectedPass] = cmsGetCredentials();

        if (hash_equals($expectedUser, $inputUser) && hash_equals($expectedPass, $inputPass)) {
            cmsSetAuthCookie($expectedUser);
            header('Location: index.php');
            exit;
        }
        $error = 'Invalid username or password.';
    }

    return $error;
}
