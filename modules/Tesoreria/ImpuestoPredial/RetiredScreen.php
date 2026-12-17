<?php

namespace Modules\Tesoreria\ImpuestoPredial;

/**
 * Write guard for gen-1 property-tax (predial) screens that AMS replaces.
 *
 * AMS is the only authority for property-tax state. The gen-1 screens stay in
 * place (menus are not moved) but must no longer write the gen-1 tables
 * (tesoliquidapredial*, tesopredios*, tesoacuerdopredial*, tesoabono*,
 * write-off and rate tables). Each screen calls one of these methods at the
 * top of its save/annul branch.
 */
final class RetiredScreen
{
    /**
     * The user-facing message naming the AMS page that replaces the screen.
     */
    public static function message(string $amsPage): string
    {
        return 'Esta pantalla fue reemplazada por AMS y ya no guarda cambios. Use ' . $amsPage . '.';
    }

    /**
     * Stops an HTML page before it writes, showing which AMS page to use.
     */
    public static function blockPage(string $amsPage): void
    {
        $message = htmlspecialchars(self::message($amsPage), ENT_QUOTES, 'UTF-8');

        echo '<div style="margin:16px;padding:12px 16px;border:1px solid #a3321f;'
            . 'background:#f7e3de;color:#5a1a10;font:14px sans-serif">'
            . "<strong>Operación no permitida.</strong> {$message}</div>";
        exit;
    }

    /**
     * Stops a JSON/AJAX endpoint before it writes, answering 410 Gone with the
     * `status`/`msg` shape the legacy screens' scripts read.
     */
    public static function blockJson(string $amsPage): void
    {
        http_response_code(410);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status' => false,
            'error' => self::message($amsPage),
            'msg' => self::message($amsPage),
        ]);
        exit;
    }
}
