<?php
    class Inicio extends Controllers{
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

        public function inicio(){
            if(isset($_SESSION['login'])){
                /* Rebuild the navigation when it is missing or its module links
                   do not start at the app root: before getPermisos() used the
                   app root, a controller in a subfolder could rebuild them under
                   its own folder and leave every module link broken. */
                $navegacion = $_SESSION['navegacion'] ?? [];
                /* Module covers under their retired .png names (a DB not synced
                   since the .webp icons, or a session started before it was):
                   sync the menus as the login does, once per session, and
                   rebuild the navigation from them. */
                if (\App\Navigation\ModuleImages::hasRetired($navegacion) && empty($_SESSION['module_images_synced'])) {
                    $_SESSION['module_images_synced'] = true;
                    require_once BASE_URL.'/Librerias/services/Navegacion/Navegacion.php';
                    (new Navegacion(new Mysql()))->update();
                    $navegacion = [];
                }
                $primerModulo = is_array($navegacion) ? (array_first($navegacion) ?? []) : [];
                if (empty($navegacion) || !str_starts_with((string) ($primerModulo['full_ruta'] ?? ''), URL."/principal/modulo/")) {
                    getPermisos();
                }
                unset($_SESSION['modulo']);
                unset($_SESSION['permisos']['modulo'], $_SESSION['permisos']['ruta_modulo']);
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                ];
                $data['modules'] = (new \App\Home\HomeModules(
                    static fn (string $file): string => \App\Storage::uploads()->urlIfExists("assets/img/".$file) ?? media()."/img/".$file
                ))->cards($_SESSION['navegacion'] ?? []);
                $connection = \App\Database::mysqli();
                $feed = new \App\Home\HomeFeedRepository($connection);
                $data['tasks'] = $feed->pendingTasks((string) ($_SESSION['cedulausu'] ?? ''), (int) date('Y'));
                $data['publications'] = $feed->publications();
                $data['publicationImageUrl'] = static fn (string $file): string => \App\Storage::uploads()->url("informacion/imagenes/".$file);
                $agendaCatalog = new \App\Planning\Agenda\AgendaCatalog($connection);
                $data['eventos'] = (new \App\Planning\Agenda\EventRepository($connection))->upcoming($_SESSION['cedulausu'] ?? '', date('Y-m-d'));
                $data['tiposEvento'] = $agendaCatalog->eventTypes();
                $data['prioridadesEvento'] = $agendaCatalog->priorities();
                $data['js'] = "inicio.js";
                $data['menu']= false;
                $data['nav'] = true;
                $data['cloak'] = false;
                $this->view->getView($this,"inicio",$data);
            }else{
                header("location: ".URL."/principal/inicio");
                die();
            }
        }

        public function modulo($params){
            $params = strClean($params);
            getPermisos();
            if(isset($_SESSION['login'])){
                $arrModulo = $this->model->selectModulo($params);
                if(!empty($arrModulo)){
                    $id = $arrModulo['id_modulo'];
                    $arrModulo = array_first(is_array($_SESSION['navegacion']) ? array_filter($_SESSION['navegacion'],fn($e) => $id == $e['id']) : []) ;

                    $_SESSION['permisos']['modulo'] = $id;
                    $_SESSION['permisos']['ruta_modulo'] = $arrModulo['full_ruta'] ?? URL."/principal/modulo/$params";
                    $_SESSION['modulo'] = $arrModulo;

                    $data['botones'] = [
                        "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                        "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/principal/modulo/$params"],
                    ];
                    $data['js'] = "modulo.js";
                    $this->view->getView($this,"modulo",$data);
                }else{
                    header("location: ".URL."/principal/inicio");
                    die();
                }
            }else{
                header("location: ".URL."/principal/inicio");
                die();
            }
        }

        public function atajo(){
            if(isset($_SESSION['login'])){
                if($_POST){
                    if(!empty($_POST['shortcut'])){
                        
                        $strComando = strtoupper(strClean($_POST['shortcut']));
                        $arrOpciones = $_SESSION['opciones'];
                        $arrOpcion = array_first(is_array($arrOpciones) ? array_filter($arrOpciones,fn($e) => $strComando == $e['comando']) : []);

                        if(!empty($arrOpcion) && $arrOpcion['r']){
                            $arrResponse = ["login"=>$_SESSION['login'],"status"=>true,"route"=>$arrOpcion['url']];
                        }else{
                            $arrResponse = ["login"=>$_SESSION['login'],"status"=>false,"msg"=>"Ruta no encontrada"];
                        }
                        echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                    }
                }
            }
            die();
        }

        public function opciones(){
            if(isset($_SESSION['login'])){
                $opciones = [];
                foreach($_SESSION["opciones"] ?? [] as $opcion){
                    $opciones[] = [
                        "nombre"=>$opcion["nom_opcion"],
                        "ruta"=>$opcion["url"]
                    ];
                }
                $arrResponse = array("status"=>true,"opciones"=>$opciones);
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function validarPermisos(){
            $url = $_SERVER['HTTP_REFERER'];
            $flag = $_SESSION['url_permisos'][$url]['r'];
            echo json_encode($flag,JSON_UNESCAPED_UNICODE);
        }

        public function getPublicacion(){
            if($_POST){
                $id = intval($_POST['id']);
                $request = $this->model->selectPublicacion($id);
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
