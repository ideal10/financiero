<?php
namespace App\Http\Controllers\Mipg\Procesos;

use App\Http\Controllers\Controller;

    use App\Home\Publications\EntityPublication;
    use App\Home\Publications\EntityPublicationManager;
    use App\Home\Publications\EntityPublicationRepository;
    use App\Home\Publications\InvalidPublication;
    use App\Home\Publications\PublicationImages;
    use App\Home\Publications\PublicationNotFound;

    /**
     * Herramientas MIPG › Procesos › Publicaciones
     * (/mipg/procesos/publicaciones/{buscar,crear,ver}): the entity's own
     * publications for the home page, written with the same Markdown editor
     * as ideal-10.com's panel. The work is done by
     * App\Home\Publications\EntityPublicationManager; this reads the request
     * and answers.
     */
    class PublicacionesController extends Controller{
        private const PERMISSION_ROUTE = 'mipg/procesos/publicaciones/buscar';

        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:mipg/procesos/publicaciones/buscar');
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function buscar(){
            $this->requirePermission("r");
            $today = date('Y-m-d');
            $data['botones'] = [
                "nuevo" => ["mostrar"=>checkPermiso("w",self::PERMISSION_ROUTE),"url"=>URL."/mipg/procesos/publicaciones/crear"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/mipg/procesos/publicaciones/buscar"],
                "atras" => ["mostrar"=>true,"url"=>URL."/principal/modulo/herramientas-mipg"],
            ];
            $data['titulo_pagina'] = "Publicaciones";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['publications'] = array_map(static fn (EntityPublication $publication): array => [
                'publication' => $publication,
                'status' => $publication->status($today),
            ], $this->repository()->all());
            $data['viewUrl'] = URL."/mipg/procesos/publicaciones/ver/";
            /* Nothing on the page is rendered by Vue: it paints with the header. */
            $data['cloak'] = false;
            $this->view->getView($this,"Mipg/Procesos/publicaciones-buscar",$data,true);
        }

        public function crear(){
            $this->requirePermission("w");
            $this->form(null);
        }

        public function ver(string $id = ''){
            $this->requirePermission("r");
            $publication = $this->repository()->find(intval($id));
            if($publication === null){
                header("location: ".URL."/mipg/procesos/publicaciones/buscar");
                die();
            }
            $this->form($publication);
        }

        /** Saves the form (POST id, the fields and the cover `image`), answering in JSON. */
        public function guardar(){
            $id = intval($_POST['id'] ?? 0);
            if($_SERVER['REQUEST_METHOD'] !== 'POST' || !checkPermiso($id === 0 ? "w" : "u",self::PERMISSION_ROUTE)){
                $this->response(["status"=>false,"msg"=>"No tiene permiso para guardar publicaciones."]);
            }
            try {
                $savedId = $this->manager()->save($id, $_POST, $_FILES['image'] ?? null, (string) ($_SESSION['cedulausu'] ?? ''));
                $this->response(["status"=>true,"msg"=>$id === 0 ? "Publicación creada." : "Publicación actualizada.","id"=>$savedId]);
            } catch (InvalidPublication $e) {
                $this->response(["status"=>false,"msg"=>"Revise los campos marcados.","errors"=>$e->errors]);
            } catch (PublicationNotFound $e) {
                $this->response(["status"=>false,"msg"=>$e->getMessage()]);
            }
        }

        /** "Insertar imagen" of the editor (POST `image`), answering {status, url, alt}. */
        public function imagen(){
            if($_SERVER['REQUEST_METHOD'] !== 'POST' || !(checkPermiso("w",self::PERMISSION_ROUTE) || checkPermiso("u",self::PERMISSION_ROUTE))){
                $this->response(["status"=>false,"msg"=>"No tiene permiso para subir imágenes."]);
            }
            try {
                $this->response(["status"=>true] + $this->images()->storeContentImage($_FILES['image'] ?? []));
            } catch (InvalidPublication $e) {
                $this->response(["status"=>false,"msg"=>implode(" ",$e->errors)]);
            }
        }

        public function eliminar(){
            if($_SERVER['REQUEST_METHOD'] !== 'POST' || !checkPermiso("d",self::PERMISSION_ROUTE)){
                $this->response(["status"=>false,"msg"=>"No tiene permiso para eliminar publicaciones."]);
            }
            try {
                $this->manager()->delete(intval($_POST['id'] ?? 0));
                $this->response(["status"=>true,"msg"=>"Publicación eliminada."]);
            } catch (PublicationNotFound $e) {
                $this->response(["status"=>false,"msg"=>$e->getMessage()]);
            }
        }

        private function form(?EntityPublication $publication){
            $id = $publication?->id ?? 0;
            $data['botones'] = [
                "nuevo" => ["mostrar"=>$id !== 0 && checkPermiso("w",self::PERMISSION_ROUTE),"url"=>URL."/mipg/procesos/publicaciones/crear"],
                "guardar" => ["mostrar"=>checkPermiso($id === 0 ? "w" : "u",self::PERMISSION_ROUTE),"funcion"=>"save()"],
                "buscar" => ["mostrar"=>true,"url"=>URL."/mipg/procesos/publicaciones/buscar"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/mipg/procesos/publicaciones/".($id === 0 ? "crear" : "ver/$id")],
                "atras" => ["mostrar"=>true,"url"=>URL."/mipg/procesos/publicaciones/buscar"],
            ];
            $data['titulo_pagina'] = "Publicaciones";
            $data['nombre_tipo_pagina'] = $id === 0 ? "Crear" : "Ver";
            $data['tipo_pagina'] = $id === 0 ? 1 : 2;
            $data['consecutivo'] = $id;
            $data['form'] = [
                'publication' => [
                    'id' => $id,
                    'title' => $publication?->title ?? '',
                    'content' => $publication?->content ?? '',
                    'link' => $publication?->link ?? '',
                    'startsOn' => $publication?->startsOn ?? date('Y-m-d'),
                    'endsOn' => $publication?->endsOn ?? '',
                    'importance' => $publication?->importance->value ?? 'normal',
                    'published' => $publication?->published ?? true,
                    'imageUrl' => $publication?->imagePath === null ? null : $this->images()->url($publication->imagePath),
                ],
                'urls' => [
                    'save' => URL."/mipg/procesos/publicaciones/guardar",
                    'image' => URL."/mipg/procesos/publicaciones/imagen",
                    'delete' => URL."/mipg/procesos/publicaciones/eliminar",
                    'view' => URL."/mipg/procesos/publicaciones/ver/",
                    'search' => URL."/mipg/procesos/publicaciones/buscar",
                    'editor' => URL."/assets/js/build/markdown-editor.js?v=".\App\Html::assetVersion(BASE_URL."/assets/js/build/markdown-editor.js"),
                ],
                'canDelete' => $id !== 0 && (bool) checkPermiso("d",self::PERMISSION_ROUTE),
            ];
            $data['vue'] = 1;
            $data['js'] = "Mipg/Procesos/publicaciones.js";
            $this->view->getView($this,"Mipg/Procesos/publicaciones-formulario",$data,true);
        }

        private function requirePermission(string $permission){
            if(!checkPermiso($permission,self::PERMISSION_ROUTE)){
                header("location: ".URL);
                die();
            }
        }

        private function repository(): EntityPublicationRepository {
            return new EntityPublicationRepository(\App\Database::mysqli());
        }

        private function images(): PublicationImages {
            return new PublicationImages(\App\Storage::uploads());
        }

        private function manager(): EntityPublicationManager {
            return new EntityPublicationManager($this->repository(), $this->images());
        }
    }
?>
