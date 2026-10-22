<?php
    class Router{
        private $arrRoutes;
        private $strUrl;
        public function __construct($url){
            $this->strUrl = $url;
            $this->loadRoutes();
        }
        public function setRoute($name,$route,$params=true,$redirect=""){
            $name = $this->normalizeRoute($name);
            $arrRoute = $this->validRoute($route);
            $arrParams = $params ? $this->getParams($name,$this->strUrl) : [];
            $this->arrRoutes[$name] = [
                "name"=>$name,
                "controller"=>$arrRoute['controller'],
                "method"=>$arrRoute['method'],
                "params"=>$arrParams,
                "file"=>$arrRoute['file'],
                "redirect"=>$redirect,
            ];

        }
        public function getRoutes(){
            return $this->arrRoutes;
        }
        public function dispatch(){
            //Se obtiene la ruta nombrada, en caso de no encontrarla, despacha la automática.
            $arrUrl = $this->getRoute();
            if(!empty($arrUrl)){
                if($arrUrl['redirect'] != ""){
                    header("location: ".URL."/{$arrUrl['redirect']}");
                    die();
                }

                $controllerFile = $arrUrl['file'];
                $controller = $arrUrl['controller'];
                $method=$arrUrl['method'];
                $params=$arrUrl['params'];
                $route = $arrUrl['route'];
                $arrControllerFile = explode(".php",$controllerFile);
                $controllerFile = count(is_array($arrControllerFile ?? null) ? $arrControllerFile : []) > 1 ? $controllerFile : $controllerFile.".php";
                if(file_exists($controllerFile)){
                    require_once $controllerFile;
                    $controller = str_replace(".php","",$controller);
                    $controller = new $controller();
                    $controller->load($controllerFile);
                    if(method_exists($controller, $method)){
                        if(isset($_SESSION['opciones_permisos'])){
                            $arrPermits = $_SESSION['opciones_permisos'];
                            $arrKeysOptions = array_keys($arrPermits);
                            $route = str_split($route);
                            $totalChars = count(is_array($route ?? null) ? $route : []);
                            $route[$totalChars-1] = str_replace("/","",$route[$totalChars-1]);
                            $route = implode("",$route);
                            
                            foreach ($arrKeysOptions as $option) {
                                $arrOption = str_split($option);
                                $arrOption[$totalChars-1] = str_replace("/","",$arrOption[$totalChars-1]);
                                $option = implode("",$arrOption);
                                if($this->validEqualRoute($route,$option,$arrPermits)){break;}
                            }
                        }
                        $controller->{$method}($params);
                    }else{
                        if(file_exists($method.".php")){
                            header("location: ".URL."/".$method);
                            die();
                        }else{
                            getError(3);
                        }
                    }
                }else{
                    if(file_exists($controller.".php")){
                        header("location: ".URL."/".$controller);
                        die();
                    }else{
                        getError(2);
                    }
                }
            }else{
                header("location: ".URL."/principal/inicio");
                die();
            }
        }

        private function loadRoutes(){
            $arrRoutes = glob(BASE_URL."/Rutas/*.php");
            foreach ($arrRoutes as $route) {
                $file = basename($route,'.php').".php";
                $router = $this;
                require_once BASE_URL."/Rutas/".$file;
            }
        }

        private function normalizeRoute($name){
            $arrName = explode("/",$name);
            foreach ($arrName as &$data) {
                $data = strtolower($data);
            }
            unset($data);
            return implode("/",$arrName);
        }

        private function getRoute(){
            $strUrlNormalized = $this->normalizeRoute($this->strUrl);
            $strUrlNormalized = str_replace(".php","",$strUrlNormalized)."/";
            //$arrUrl = array_filter(explode("/",$strUrlNormalized),function($e){return $e!="";});
            $arrUrl = explode("/",$strUrlNormalized);
            $totalUrl = count(is_array($arrUrl ?? null) ? $arrUrl : []);
            $strName = "";
            $arrRouteContent = [];
            
            foreach ($arrUrl as $name) {
                if($totalUrl == 1){
                    $strName ="$name/";
                }

                $content = $this->arrRoutes[$strName];
                $params = !empty($content['params']) ? implode("/",explode(",",$content['params']))."/" : "";
                $route = $content['name'].$params;

                if($route == $strUrlNormalized){
                    $arrRouteContent = $content;
                    break;
                }else{
                    $strName.=$name."/";
                    $strName = str_replace(".php","",$strName);
                }
            } 

            if(empty($arrRouteContent)){
                $arrUrl = explode("/",$this->strUrl);
                $controllerFile = "Controladores/";
                $controller = "";
                $method="";
                $params="";

                for ($i=0; $i < count(is_array($arrUrl ?? null) ? $arrUrl : []); $i++) {
                    $cont = str_replace(".php","",ucwords($arrUrl[$i])).".php";

                    if(file_exists($controllerFile.$cont)){
                        $controller = $cont;
                        $method = isset($arrUrl[$i+1]) ? $arrUrl[$i+1] : $cont;
                        $method = str_replace(".php","",$method);

                        if(isset($arrUrl[$i+2])){
                            $params = implode(",",array_slice($arrUrl,$i+2));
                            $params = str_replace(".php","",$params);
                        }
                        
                        $controllerFile = $controllerFile.$controller;
                        $routeName = strtolower(str_replace(".php","",$controller))."/".$method;
                        $routeName.= $params!= "" ? "/".str_replace(",","/",$params):"";
                        $url = BASE_URL."/".$routeName;
                        $arrRouteContent = array("controller"=>$controller,"method"=>$method,"params"=>$params,"file"=>$controllerFile,"route"=>$strName,"url"=>$url);
                        break;
                    }else{
                        $controllerFile.=str_replace(".php","",$cont)."/";
                    }
                }
            }else{
                $routeName = $arrRouteContent['name'];
                $routeName.= $arrRouteContent['params']!= "" ? $arrRouteContent['params']:"";
                $url = BASE_URL."/".$routeName;
                $arrRouteContent['route'] = $strName;
                $arrRouteContent['url'] = $url;
            }
            return $arrRouteContent;
        }

        private function getParams($name,$url){
            $url = str_replace(".php","",$url);
            $arrName = explode("/",$name);
            $arrName = array_filter(is_array($arrName ?? null) ? $arrName : [],function($e){return $e != "";});
            $arrUrl = explode("/",$url);
            $arrParams = array_slice($arrUrl,count(is_array($arrName ?? null) ? $arrName : []));
            $arrParams = implode(",",$arrParams);
            return $arrParams;
        }

        private function validEqualRoute($route,$option,$arrPermits){
            $flag = false;
            if($route == $option){
                $_SESSION['permisos'] = $arrPermits[$option];
                $flag = true;
            }else{
                $arrOption = explode("/",$option);
                unset($arrOption[count(is_array($arrOption ?? null) ? $arrOption : [])-1]);
                $strOption = implode("/",$arrOption);
    
                $arrRoute = explode("/",$route);
                unset($arrRoute[count(is_array($arrRoute ?? null) ? $arrRoute : [])-1]);
                $strRoute = implode("/",$arrRoute);

                if($strRoute == $strOption){
                    $arrPermit = array_values(array_filter(is_array($arrPermits ?? null) ? $arrPermits : [],function($e) use($strRoute){
                        return strpos($e['ruta'],$strRoute) !== false;
                    }))[0] ;
                    $_SESSION['permisos'] = $arrPermit;
                    $flag = true;
                }
            }
            return $flag;
        }

        private function validRoute($route){
            $arrUrl = explode("/",$route);
            $controllerFile = "Controladores/";
            $controller = "";
            $method="";
            $params="";
            for ($i=0; $i < count(is_array($arrUrl ?? null) ? $arrUrl : []); $i++) {
                $cont = str_replace(".php","",ucwords($arrUrl[$i])).".php";
                if(file_exists($controllerFile.$cont)){
                    $controller = $cont;
                    $method = isset($arrUrl[$i+1]) ? $arrUrl[$i+1] : $cont;
                    $method = str_replace(".php","",$method);
                    if(isset($arrUrl[$i+2])){
                        $params = implode(",",array_slice($arrUrl,$i+2));
                        $params = str_replace(".php","",$params);
                    }
                    $controllerFile = $controllerFile.$controller;
                    break;
                }else{
                    $controllerFile.=str_replace(".php","",$cont)."/";
                }
            }
            return array("controller"=>$controller,"method"=>$method,"params"=>$params,"file"=>$controllerFile);
        }
    }
    $router = new Router($url);
    $router->dispatch();
?>
