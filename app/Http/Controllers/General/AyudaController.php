<?php

namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;
use App\Help\HelpCenter;
use App\Help\HelpPage;
use App\Ideal10\Ideal10ApiUnavailable;

/**
 * Ayuda (/principal/ayuda, /principal/ayuda/{slug}, ?modulo=, ?buscar=): the help
 * articles written and published in ideal-10.com's panel (Financiero ›
 * Ayuda), read from that site's API through App\Help\HelpCenter. Each user only gets the help
 * of the modules they can open, plus the general help. App\Help\HelpPage
 * decides what the page shows; the view renders it without Vue.
 */
class AyudaController extends Controller
{
    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        parent::__construct();
        if (!isset($_SESSION['login'])) {
            header("location: ".URL);
            die();
        }
    }

    public function index(string $slugUrl = '')
    {
        $slug = $slugUrl != "" ? strClean((string) $slugUrl) : "";
        $term = isset($_GET['buscar']) ? (string) $_GET['buscar'] : null;
        $helpModuleId = isset($_GET['modulo']) && ctype_digit((string) $_GET['modulo']) ? (int) $_GET['modulo'] : null;

        try {
            $page = (new HelpPage(HelpCenter::fromEnv(), URL))->build($this->moduleIds(), $slug, $term, $helpModuleId);
        } catch (Ideal10ApiUnavailable $e) {
            error_log($e->getMessage());
            $page = null;
        }

        $data['botones'] = [
            "ventana" => ["mostrar" => true,"url" => URL."/inicio"],
            "duplicar_ventana" => ["mostrar" => true,"url" => $page['selfUrl'] ?? URL."/principal/ayuda"],
        ];
        $data['titulo'] = "Ayuda";
        $data['titulo_pagina'] = "Ayuda";
        $data['help'] = $page;
        $data['homeUrl'] = URL."/principal/ayuda";
        $data['term'] = $term ?? "";
        $data['menu'] = false;
        /* Nothing on the page is rendered by Vue: it paints with the header. */
        $data['cloak'] = false;
        $this->view->getView($this, "ayuda", $data);
    }

    /**
     * The top bar's help panel (/principal/ayuda-rapida?modulo=, the
     * financiero module of the page): JSON with the panel's title, the
     * articles of that module (or the general help) and the link to Ayuda.
     * The bar asks for it when the "?" is clicked.
     */
    public function rapida()
    {
        header('Content-Type: application/json; charset=utf-8');
        $moduleId = isset($_GET['modulo']) && ctype_digit((string) $_GET['modulo']) ? (int) $_GET['modulo'] : null;

        try {
            $help = (new HelpPage(HelpCenter::fromEnv(), URL))->quickHelp($this->moduleIds(), $moduleId);
            echo json_encode(["status" => true] + $help, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (Ideal10ApiUnavailable $e) {
            error_log($e->getMessage());
            echo json_encode(["status" => false, "message" => HelpPage::UNAVAILABLE, "url" => URL."/principal/ayuda"], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        die();
    }

    /** @return list<int> the financiero modules this user can open */
    private function moduleIds(): array
    {
        return array_map('intval', array_column($_SESSION['navegacion'] ?? [], 'id'));
    }
}
