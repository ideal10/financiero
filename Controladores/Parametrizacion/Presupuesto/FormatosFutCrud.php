<?php
    class FormatosFutCrud extends Controllers{
        public function __construct(){
            session_start();
            parent::__construct();
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }
        }

        public function guardarCodigo(){
            if($_POST){
                $strCodigo = strtoupper(strClean($_POST['codigo']));
                $strNombre = strtoupper(strClean($_POST['nombre']));
                $intConsecutivo = intval($_POST['consecutivo']);
                $errores = validator()->validate([
                    "codigo"=>"required",
                    "nombre"=>"required",
                ])->getErrors();

                if(!empty($errores)){
                    $arrResponse = array("status"=>false,"msg"=>"Por favor, revise los campos.","errores"=>$errores);  
                }else{
                    try {
                        $this->model->beginTransaction();
                        
                        if($intConsecutivo == 0){
                            $request = $this->model->insertCodigo(["codigo"=>$strCodigo,"nombre"=>$strNombre]);
                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados.","id"=>$request);  
                        }else{
                            $this->model->updateCodigo(["codigo"=>$strCodigo,"nombre"=>$strNombre,"consecutivo"=>$intConsecutivo]);
                            $arrResponse = array("status"=>true,"msg"=>"Datos actualizados.");  
                        }

                        $this->model->commit();
                    } catch (Exception $e) {
                        $this->model->rollback();
                        $arrResponse = array("status"=>false,"msg"=>"No se ha podido guardar, intente de nuevo.","error"=>$e->getMessage());
                    }
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getCodigo(){
            if(true){
                if($_POST){
                    $intId = intval($_POST['codigo']);
                    $request = $this->model->selectCodigo($intId);
                    if(!empty($request)){
                        $arrResponse = array(
                            "status"=>true,
                            "data"=>$request,
                            "consecutivos"=>getConsecutivos("ptto_codigos_fut","id"),
                        );
                    }else{
                        $arrResponse = array("status"=>false,"consecutivo"=>searchConsec("ptto_codigos_fut ","id")-1);
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function getCodigos(){
            if(true){

                $request = $this->model->selectCodigos([
                    "buscar"=>strClean($_POST['buscar']),
                    "pagina"=>intval($_POST['pagina']),
                    "paginas"=>intval($_POST['paginas'])
                ]);

                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }
?>
