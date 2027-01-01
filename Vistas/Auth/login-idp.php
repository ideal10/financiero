<?php
/**
 * Login page under IDENTITY_MODE=idp, shown only when a sign-in through
 * IDEAL.10 failed: the login page itself goes straight to the issuer
 * (LoginController::directSignInUrl()). It says what happened and offers
 * another try or another account; it has no form, no entity and its own
 * styles. From $data (LoginController::login()): sign_in_url,
 * other_account_url, account_url and forgot_password_url (both null without
 * IDENTITY_ISSUER) and identity_error.
 */
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$message = ($data['identity_error'] ?? '') ?: 'No se pudo ingresar con IDEAL.10. Intente de nuevo.';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>No pudo ingresar · IDEAL.10</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 40px 16px; background: #f3f4f6; color: #0f172a; font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; -webkit-font-smoothing: antialiased; }
        .idp-card { width: 100%; max-width: 448px; padding: 32px; display: flex; flex-direction: column; gap: 18px; background: #fff; border-radius: 24px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, .1), 0 2px 4px -2px rgba(0, 0, 0, .1); }
        .idp-title { margin: 0; font-size: 24px; line-height: 1.25; font-weight: 800; letter-spacing: -.3px; }
        .idp-error { margin: 0; padding: 12px 14px; border-radius: 12px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 15px; line-height: 1.5; }
        .idp-button { display: flex; justify-content: center; background: #059669; color: #fff; border-radius: 12px; padding: 14px 24px; font-weight: 600; font-size: 15px; text-decoration: none; transition: background .2s; }
        .idp-button:hover { background: #10b981; }
        .idp-button:focus-visible, .idp-link:focus-visible { outline: 4px solid #a7f3d0; outline-offset: 2px; }
        .idp-links { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px 20px; }
        .idp-link { font-size: 15px; font-weight: 600; color: #047857; text-decoration: underline; }
        .idp-link:hover { color: #059669; }
    </style>
</head>
<body>
<main class="idp-card">
    <h1 class="idp-title">No pudo ingresar</h1>
    <p class="idp-error" role="alert"><?= $e($message) ?></p>
    <a class="idp-button" href="<?= $e($data['sign_in_url'] ?? '') ?>">Intentar de nuevo</a>
    <div class="idp-links">
        <?php if (!empty($data['account_url'])): ?>
            <a class="idp-link" href="<?= $e($data['account_url']) ?>">Ir a Sus entidades</a>
        <?php endif; ?>
        <a class="idp-link" href="<?= $e($data['other_account_url'] ?? '') ?>">Usar otra cuenta</a>
        <?php if (!empty($data['forgot_password_url'])): ?>
            <a class="idp-link" href="<?= $e($data['forgot_password_url']) ?>">¿Olvidó su contraseña?</a>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
