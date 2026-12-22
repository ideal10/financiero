<?php
/**
 * Login page under IDENTITY_MODE=idp: the IDEAL.10 look (Inter, emerald,
 * slate) with its own styles, no username and password form. Everything it
 * shows comes from $data (LoginController::login()): razon_social, logo_url,
 * sign_in_url, forgot_password_url (null without IDENTITY_ISSUER) and
 * identity_error.
 */
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Ingresar · Financiero</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 40px 16px; background: #f1f5f9; color: #0f172a; font-family: Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; -webkit-font-smoothing: antialiased; }
        .idp-card { width: 100%; max-width: 440px; background: #fff; border-radius: 24px; overflow: hidden; box-shadow: 0 20px 50px rgba(15, 23, 42, .08); }
        .idp-head { background: #0f172a; color: #fff; padding: 28px 32px; }
        .idp-kicker { margin: 0; font-size: 13px; font-weight: 700; letter-spacing: 1.4px; text-transform: uppercase; color: #6ee7b7; }
        .idp-title { margin: 6px 0 0; font-size: 24px; line-height: 1.25; font-weight: 800; letter-spacing: -.3px; }
        .idp-body { padding: 36px 32px 28px; display: flex; flex-direction: column; gap: 18px; align-items: flex-start; }
        .idp-logo { width: 180px; height: 72px; object-fit: contain; object-position: left center; }
        .idp-lead { margin: 0; color: #475569; font-size: 15px; line-height: 1.6; }
        .idp-error { margin: 0; width: 100%; padding: 12px 14px; border-radius: 12px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 14px; line-height: 1.5; font-weight: 600; }
        .idp-button { display: inline-flex; align-items: center; gap: 10px; background: #059669; color: #fff; border-radius: 12px; padding: 14px 22px; font-weight: 600; font-size: 15px; text-decoration: none; box-shadow: 0 10px 24px rgba(5, 150, 105, .25); transition: background .2s, transform .2s; }
        .idp-button:hover { background: #10b981; transform: translateY(-1px); }
        .idp-button:focus-visible { outline: 4px solid #a7f3d0; outline-offset: 2px; }
        .idp-button span { color: #a7f3d0; }
        .idp-link { font-size: 14px; font-weight: 600; color: #047857; text-decoration: none; }
        .idp-link:hover { color: #059669; text-decoration: underline; }
        .idp-foot { margin: 8px 0 0; padding-top: 14px; border-top: 1px solid #f1f5f9; width: 100%; font-size: 12px; color: #64748b; }
    </style>
</head>
<body>
<main class="idp-card">
    <header class="idp-head">
        <p class="idp-kicker">Financiero</p>
        <h1 class="idp-title">Bienvenido a <?= $e($data['razon_social'] ?? '') ?></h1>
    </header>
    <div class="idp-body">
        <?php if (!empty($data['logo_url'])): ?>
            <img class="idp-logo" src="<?= $e($data['logo_url']) ?>" alt="Logo de la entidad">
        <?php endif; ?>
        <p class="idp-lead">Ingrese con la misma cuenta que usa en AMS.</p>
        <?php if (!empty($data['identity_error'])): ?>
            <p class="idp-error" role="alert"><?= $e($data['identity_error']) ?></p>
        <?php endif; ?>
        <a class="idp-button" href="<?= $e($data['sign_in_url'] ?? '') ?>">Ingresar con IDEAL<span>.10</span></a>
        <?php if (!empty($data['forgot_password_url'])): ?>
            <a class="idp-link" href="<?= $e($data['forgot_password_url']) ?>">¿Olvidó su contraseña?</a>
        <?php endif; ?>
        <p class="idp-foot">Este software es propiedad de IDEAL 10 SAS, su uso debe ser autorizado.</p>
    </div>
</main>
</body>
</html>
