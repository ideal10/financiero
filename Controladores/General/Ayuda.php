<?php
    use App\Help\ArticleLinks;
    use App\Help\HelpCenter;
    use App\Help\HelpCenterUnavailable;

    /**
     * Ayuda (/principal/ayuda/{slug}): the help articles written and
     * published in ideal-10.com's panel (Financiero › Ayuda), read through
     * App\Help\HelpCenter. Each user only gets the help of the modules they
     * can open, plus the general help.
     */
    class Ayuda extends Controllers{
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
            $slug = $params != "" ? strClean($params) : "";

            $data['botones'] = [
                "ventana" => ["mostrar"=>true,"url"=>URL."/inicio"],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/principal/ayuda".($slug != "" ? "/".$slug : "")],
                "buscar" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"isModalAyudaBuscar=true"],
            ];

            $data['titulo'] = "AYUDA";
            $data['slug'] = $slug;
            $data['js'] = "ayuda.js";
            $data['vue'] = true;
            $data['menu']= false;
            $this->view->getView($this,"ayuda",$data);
        }

        public function getDatosIniciales(){
            $this->respond(function (HelpCenter $help) {
                $modules = $help->modules($this->moduleIds());
                foreach ($modules as &$module) {
                    foreach ($module['articles'] as &$article) {
                        $article['enlace'] = URL."/principal/ayuda/".rawurlencode($article['slug']);
                    }
                }

                return ["status"=>true,"modulos"=>$modules];
            });
        }

        public function getBuscar(){
            $this->respond(fn (HelpCenter $help) => [
                "status"=>true,
                "data"=>$help->search((string) ($_POST['buscar'] ?? ''), $this->moduleIds()),
            ]);
        }

        public function getDatos($slug){
            $this->respond(function (HelpCenter $help) use ($slug) {
                $article = $help->article((string) $slug, $this->moduleIds());
                if ($article === null) {
                    return ["status"=>false,"msg"=>"El artículo no existe o no está disponible para sus módulos."];
                }
                $article['html'] = ArticleLinks::absolute($article['html'], URL);

                return ["status"=>true,"data"=>$article];
            });
        }

        /** @return list<int> the financiero modules this user can open */
        private function moduleIds(): array {
            return array_map('intval', array_column($_SESSION['navegacion'] ?? [], 'id'));
        }

        /** Answers with $read's result, or a message when the help center can't be read. */
        private function respond(callable $read): void {
            try {
                $response = $read(HelpCenter::fromEnv());
            } catch (HelpCenterUnavailable $e) {
                error_log($e->getMessage());
                $response = ["status"=>false,"msg"=>"La ayuda no está disponible en este momento. Intente de nuevo más tarde."];
            }
            $this->response($response);
        }
    }
?>
