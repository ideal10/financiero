<?php

/**
 * Write guard for gen-1 property-tax (predial) screens that AMS replaces.
 *
 * AMS is the only authority for property-tax state. The gen-1 screens below
 * stay in place (menus are not moved) but must no longer write the gen-1
 * tables (tesoliquidapredial*, tesopredios*, tesoacuerdopredial*, tesoabono*,
 * write-off and rate tables). Each screen calls one of these functions at the
 * top of its save/annul branch.
 *
 * Plain functions with no dependencies so pages that do not load the composer
 * autoloader can require this file directly.
 */

if (! function_exists('predial_retired_message')) {
    /**
     * The user-facing message naming the AMS page that replaces the screen.
     */
    function predial_retired_message(string $amsPage): string
    {
        return 'Esta pantalla fue reemplazada por AMS y ya no guarda cambios. '
            . "Use {$amsPage}.";
    }
}

if (! function_exists('predial_retired_write_guard')) {
    /**
     * Stops an HTML page before it writes, showing which AMS page to use.
     */
    function predial_retired_write_guard(string $amsPage): void
    {
        $message = htmlspecialchars(predial_retired_message($amsPage), ENT_QUOTES, 'UTF-8');

        echo '<div style="margin:16px;padding:12px 16px;border:1px solid #a3321f;'
            . 'background:#f7e3de;color:#5a1a10;font:14px sans-serif">'
            . "<strong>Operación no permitida.</strong> {$message}</div>";
        exit;
    }
}

if (! function_exists('predial_retired_json_guard')) {
    /**
     * Stops a JSON/AJAX endpoint before it writes, answering 410 Gone.
     */
    function predial_retired_json_guard(string $amsPage): void
    {
        http_response_code(410);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => false,
            'error' => predial_retired_message($amsPage),
            'msg' => predial_retired_message($amsPage),
        ]);
        exit;
    }
}
