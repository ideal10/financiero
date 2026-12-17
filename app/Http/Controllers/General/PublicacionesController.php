<?php
namespace App\Http\Controllers\General;

use App\Http\Controllers\Controller;

    use App\Home\Publications\HomePublications;
    use App\Home\Publications\PublicationSource;
    use App\Ideal10\Ideal10ApiUnavailable;

    /**
     * Publicaciones (/principal/publicaciones and
     * /principal/publicaciones/{general|entidad}/{id}): every active
     * publication, the general ones from ideal-10.com and the entity's own,
     * and the reader page of one. The view renders them without Vue.
     */
    class PublicacionesController extends Controller{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function index($params){
            $segments = explode(",", (string) $params);
            $source = PublicationSource::tryFrom($segments[0] ?? '');
            $id = isset($segments[1]) && ctype_digit($segments[1]) ? (int) $segments[1] : 0;
            $publications = HomePublications::forCurrentTenant();
            $listUrl = URL."/principal/publicaciones";

            $data['publication'] = null;
            $data['publications'] = [];
            $data['notice'] = null;
            if ($params == "") {
                $data['publications'] = $publications->active($_SESSION, date('Y-m-d'), time());
            } else {
                try {
                    $data['publication'] = $source === null || $id === 0 ? null : $publications->find($source, $id, date('Y-m-d'));
                    $data['notice'] = $data['publication'] === null ? "La publicación no existe o ya no está vigente." : null;
                } catch (Ideal10ApiUnavailable $e) {
                    error_log($e->getMessage());
                    $data['notice'] = "Las publicaciones generales no están disponibles en este momento. Intente de nuevo más tarde.";
                }
            }

            $data['botones'] = [
                "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>$data['publication'] === null ? $listUrl : $data['publication']->url(URL)],
            ];
            $data['titulo'] = "Publicaciones";
            $data['titulo_pagina'] = "Publicaciones";
            $data['listUrl'] = $listUrl;
            $data['appUrl'] = URL;
            $data['menu'] = false;
            /* Nothing on the page is rendered by Vue: it paints with the header. */
            $data['cloak'] = false;
            /* The list opens each publication in a modal. */
            if ($data['publication'] === null) {
                $data['js'] = "publicaciones.js";
            }
            $this->view->getView($this,"publicaciones",$data);
        }
    }
?>
