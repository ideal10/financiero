<?php
    require_once '../../../Librerias/core/Helpers.php';
    require_once '../models/registro_models.php';
    session_start();
    header('Content-Type: application/json');
    class registroController extends cdpModel {
        /* crear */
        public function get() {

            if (!empty($_SESSION)) {
                $arrResponse = array(
                    "areas" => $this->get_areas(),
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function dataSolicitud() {
            if (!empty($_SESSION)) {
                $cdp = $_POST["codCdp"];
                $arrResponse = array(
                    "dataSolicitud" => $this->get_data_solicitud($cdp)
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getAreaSupervisor() {
            if (!empty($_SESSION)) {
                $cedulaSupervisor = $_POST["cedulaSupervisor"];
                $arrResponse = array(
                    "areas" => $this->get_area_supervisor($cedulaSupervisor) == null ? '' : $this->get_area_supervisor($cedulaSupervisor)
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function bancosTercero() {
            if (!empty($_SESSION)) {
                $documento = $_POST["documento"];
                $arrResponse = array(
                    "bancos" => $this->get_bancos($documento)
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function save() {
            if (!empty($_SESSION)) {
                $intCodigo = intval($_POST['consecutivo']);
                $intId = intval($_POST['id']);
                $cab = [
                    "consecutivo"=>$intCodigo,
                    "fecha_inicio" => $_POST["fecha_inicio"],
                    "fecha_terminacion" => $_POST["fecha_terminacion"],
                    "fecha" => $_POST["fecha"],
                    "cdp" => $_POST["codCdp"],
                    "contrato" => $_POST["numContrato"],
                    "tercero" => $_POST["tercero"],
                    "objeto" => $_POST["objeto"],
                    "plazo" => $_POST["plazo"],
                    "plazo_dias" => $_POST["plazo_dias"],
                    "garantias" => $_POST["garantias"],
                    "valor" => $_POST["valor"],
                    "formaPago" => $_POST["formaPago"],
                    "cuentaBanco" => $_POST["cuentaBanco"],
                    "tipo_documento"=>$_POST['tipo_documento'],
                    "tipo_contrato"=>$_POST['tipo_contrato'],
                    "id_solicitud"=>$_POST['id_solicitud'],
                    "numero_acto"=>$_POST['numero_acto'],
                    "fecha_acto"=>$_POST['fecha_acto'],
                    "secop_url"=>$_POST['secop_url'],
                    "secop_codigo"=>$_POST['secop_codigo'],
                    "es_adicion"=>$_POST['es_adicion']=="false" ? 0 : 1,
                    "supervisor"=>$_POST['supervisor']
                ];
                $opcion = "";
                $items = json_decode($_POST["items"], true);
                $arrAdiciones = json_decode($_POST["adiciones"], true);
                if($intCodigo == 0){
                    $opcion=1;
                    $request = $this->insert_cab($cab, $items);
                    $intId = $request;
                } else{
                    $opcion=2;
                    $request = $this->update_cab($intCodigo,$cab, $items,$arrAdiciones);
                }

                if ($request > 0) {
                    $this->setDocumentos($intId);
                    if($opcion == 1){
                        $arrResponse = array("status" => true,"msg" => "Guardado exitoso!","id" => $intId);
                    }else{
                        $arrResponse = array("status" => true,"msg" => "Datos actualizados!");
                    }
                } else {
                    $arrResponse = array( "status" => false, "msg" => "Error en guardado!");
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function setDocumentos($intCodigo){
            if($_FILES){
                //Archivos precontractuales
                if($_FILES['precontractual_compras']){
                    $strExtension = ".".explode(".",$_FILES['precontractual_compras']['name'])[1];
                    $ruta = 'precontractual_certificado_plan_compras_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['precontractual_compras'],$ruta);
                    $this->insertDocumento($intCodigo,"precontractual","certificado_plan_compras",$ruta);
                }
                if($_FILES['precontractual_proyectos']){
                    $strExtension = ".".explode(".",$_FILES['precontractual_proyectos']['name'])[1];
                    $ruta = 'precontractual_certificado_banco_proyectos_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['precontractual_proyectos'],$ruta);
                    $this->insertDocumento($intCodigo,"precontractual","certificado_banco_proyectos",$ruta);
                }
                if($_FILES['precontractual_disponibilidad']){
                    $strExtension = ".".explode(".",$_FILES['precontractual_disponibilidad']['name'])[1];
                    $ruta = 'precontractual_certificado_disponibilidad_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['precontractual_disponibilidad'],$ruta);
                    $this->insertDocumento($intCodigo,"precontractual","certificado_disponibilidad",$ruta);
                }
                if($_FILES['precontractual_sector']){
                    $strExtension = ".".explode(".",$_FILES['precontractual_sector']['name'])[1];
                    $ruta = 'precontractual_estudio_sector_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['precontractual_sector'],$ruta);
                    $this->insertDocumento($intCodigo,"precontractual","estudio_sector",$ruta);
                }
                if($_FILES['precontractual_previo']){
                    $strExtension = ".".explode(".",$_FILES['precontractual_previo']['name'])[1];
                    $ruta = 'precontractual_estudio_previo_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['precontractual_previo'],$ruta);
                    $this->insertDocumento($intCodigo,"precontractual","estudio_previo",$ruta);
                }
                if($_FILES['precontractual_matriz']){
                    $strExtension = ".".explode(".",$_FILES['precontractual_matriz']['name'])[1];
                    $ruta = 'precontractual_matriz_riesgos_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['precontractual_matriz'],$ruta);
                    $this->insertDocumento($intCodigo,"precontractual","matriz_riesgos",$ruta);
                }
                if($_FILES['precontractual_otro']){
                    $strExtension = ".".explode(".",$_FILES['precontractual_otro']['name'])[1];
                    $ruta = 'precontractual_otro_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['precontractual_otro'],$ruta);
                    $this->insertDocumento($intCodigo,"precontractual","otro",$ruta);
                }
                //Archivos contractuales
                if($_FILES['contractual_pliego']){
                    $strExtension = ".".explode(".",$_FILES['contractual_pliego']['name'])[1];
                    $ruta = 'contractual_pliego_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['contractual_pliego'],$ruta);
                    $this->insertDocumento($intCodigo,"contractual","pliego_condiciones",$ruta);
                }
                if($_FILES['contractual_resolucion']){
                    $strExtension = ".".explode(".",$_FILES['contractual_resolucion']['name'])[1];
                    $ruta = 'contractual_resolucion_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['contractual_resolucion'],$ruta);
                    $this->insertDocumento($intCodigo,"contractual","resolucion_adjudicacion",$ruta);
                }
                if($_FILES['contractual_contrato']){
                    $strExtension = ".".explode(".",$_FILES['contractual_contrato']['name'])[1];
                    $ruta = 'contractual_contrato_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['contractual_contrato'],$ruta);
                    $this->insertDocumento($intCodigo,"contractual","contrato",$ruta);
                }
                if($_FILES['contractual_designacion']){
                    $strExtension = ".".explode(".",$_FILES['contractual_designacion']['name'])[1];
                    $ruta = 'contractual_designacion_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['contractual_designacion'],$ruta);
                    $this->insertDocumento($intCodigo,"contractual","designacion_interventoria",$ruta);
                }
                if($_FILES['contractual_otro']){
                    $strExtension = ".".explode(".",$_FILES['contractual_otro']['name'])[1];
                    $ruta = 'contractual_otro_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['contractual_otro'],$ruta);
                    $this->insertDocumento($intCodigo,"contractual","otro",$ruta);
                }
                //Archivos postcontractuales
                if($_FILES['postcontractual_aprobacion']){
                    $strExtension = ".".explode(".",$_FILES['postcontractual_aprobacion']['name'])[1];
                    $ruta = 'postcontractual_aprobacion_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['postcontractual_aprobacion'],$ruta);
                    $this->insertDocumento($intCodigo,"postcontractual","aprobacion",$ruta);
                }
                if($_FILES['postcontractual_acta_inicio']){
                    $strExtension = ".".explode(".",$_FILES['postcontractual_acta_inicio']['name'])[1];
                    $ruta = 'postcontractual_acta_inicio_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['postcontractual_acta_inicio'],$ruta);
                    $this->insertDocumento($intCodigo,"postcontractual","acta_inicio",$ruta);
                }
                if($_FILES['postcontractual_informes']){
                    $strExtension = ".".explode(".",$_FILES['postcontractual_informes']['name'])[1];
                    $ruta = 'postcontractual_informes_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['postcontractual_informes'],$ruta);
                    $this->insertDocumento($intCodigo,"postcontractual","informes",$ruta);
                }
                if($_FILES['postcontractual_modificaciones']){
                    $strExtension = ".".explode(".",$_FILES['postcontractual_modificaciones']['name'])[1];
                    $ruta = 'postcontractual_modificaciones_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['postcontractual_modificaciones'],$ruta);
                    $this->insertDocumento($intCodigo,"postcontractual","modificaciones",$ruta);
                }
                if($_FILES['postcontractual_acta_terminacion']){
                    $strExtension = ".".explode(".",$_FILES['postcontractual_acta_terminacion']['name'])[1];
                    $ruta = 'postcontractual_acta_terminacion_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['postcontractual_acta_terminacion'],$ruta);
                    $this->insertDocumento($intCodigo,"postcontractual","acta_terminacion",$ruta);
                }
                if($_FILES['postcontractual_acta_liquidacion']){
                    $strExtension = ".".explode(".",$_FILES['postcontractual_acta_liquidacion']['name'])[1];
                    $ruta = 'postcontractual_acta_liquidacion_'.$intCodigo.'_'.bin2hex(random_bytes(6)).$strExtension;
                    uploadFile($_FILES['postcontractual_acta_liquidacion'],$ruta);
                    $this->insertDocumento($intCodigo,"postcontractual","acta_liquidacion",$ruta);
                }
            }
        }

        /* buscar */
        public function search() {
            if (!empty($_SESSION)) {
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strBuscar = replaceChar(strClean($_POST['buscar']));
                $strCodigo = strClean($_POST['codigo']);
                $strCdp = strClean($_POST['cdp']);
                $strContrato = strClean($_POST['contrato']);
                $strTercero = strClean($_POST['tercero']);
                $intArea = intval($_POST['area']);
                $strFechaInicial = strClean($_POST['fecha_inicial']);
                $strFechaFinal = strClean($_POST['fecha_final']);
                $strTipoBusqueda = strClean($_POST['tipo_busqueda']);
                if($strTipoBusqueda == "buscar"){
                    $arrResponse = $this->get_data_search($intPaginas,$intPaginaNow,$strCdp,$strContrato,$strBuscar,$strTercero,$strCodigo);
                }else if($strTipoBusqueda =="terceros" || $strTipoBusqueda == "supervisor"){
                    $arrResponse = getPaginacionTerceros($intPaginas,$intPaginaNow, $strBuscar);
                }else if($strTipoBusqueda =="cdp"){
                    $arrResponse = getPaginacionCdpContratos($intPaginas,$intPaginaNow,$strFechaInicial,$strFechaFinal,$intArea,$strBuscar,$strCdp);
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function anula() {
            if (!empty($_SESSION)) {
                $id = $_POST["id"];
                $result = $this->anula_registro($id);
                if ($result) {
                    $arrResponse = array(
                        "status" => true,
                        "msg" => "Anulado exitoso!"
                    );
                } else {
                    $arrResponse = array(
                        "status" => false,
                        "msg" => "Error en anulado!"
                    );
                }

                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        /* editar */
        public function visualizar() {
            if (!empty($_SESSION)) {
                $id = intval($_POST["id"]);
                $dataCab = $this->get_data_edit($id);
                $dataDet = $this->get_data_edit_det($dataCab["consecutivo"]);
                $dataAdiciones = $this->selectDetAdiciones($dataCab['consecutivo']);
                $dataDocumentos = [
                    "precontractual"=>[
                        "certificado_plan_compras"=>$this->selectDocumento($id,"precontractual","certificado_plan_compras"),
                        "certificado_banco_proyectos"=>$this->selectDocumento($id,"precontractual","certificado_banco_proyectos"),
                        "certificado_disponibilidad"=>$this->selectDocumento($id,"precontractual","certificado_disponibilidad"),
                        "estudio_sector"=>$this->selectDocumento($id,"precontractual","estudio_sector"),
                        "estudio_previo"=>$this->selectDocumento($id,"precontractual","estudio_previo"),
                        "matriz_riesgos"=>$this->selectDocumento($id,"precontractual","matriz_riesgos"),
                        "otro"=>$this->selectDocumento($id,"precontractual","otro"),
                    ],
                    "contractual"=>[
                        "pliego_condiciones"=>$this->selectDocumento($id,"contractual","pliego_condiciones"),
                        "resolucion_adjudicacion"=>$this->selectDocumento($id,"contractual","resolucion_adjudicacion"),
                        "contrato"=>$this->selectDocumento($id,"contractual","contrato"),
                        "designacion_interventoria"=>$this->selectDocumento($id,"contractual","designacion_interventoria"),
                        "otro"=>$this->selectDocumento($id,"contractual","otro"),
                    ],
                    "postcontractual"=>[
                        "aprobacion"=>$this->selectDocumento($id,"postcontractual","aprobacion"),
                        "acta_inicio"=>$this->selectDocumento($id,"postcontractual","acta_inicio"),
                        "informes"=>$this->selectDocumento($id,"postcontractual","informes"),
                        "modificaciones"=>$this->selectDocumento($id,"postcontractual","modificaciones"),
                        "acta_terminacion"=>$this->selectDocumento($id,"postcontractual","acta_terminacion"),
                        "acta_liquidacion"=>$this->selectDocumento($id,"postcontractual","acta_liquidacion"),
                    ]
                ];

                $arrResponse = array(
                    "arrCab" => $dataCab,
                    "arrDet" => $dataDet,
                    "arrAdiciones"=>$dataAdiciones,
                    "arrDocumentos"=>$dataDocumentos,
                    "arrIds" => $this->get_consecutivos()
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getSearchTerceros() {
            if (!empty($_SESSION)) {
                $tercero = $_POST["tercero"];
                $terceros = $this->getSearchTercerosContratos($tercero);

                $arrResponse = array(
                    "terceros" => $terceros
                );
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
    }

    if($_POST){
        $obj = new registroController();
        $accion = $_POST["action"];
        if ($accion == "get") {
            $obj->get();
        } else if ($accion=="dataSolicitud") {
            $obj->dataSolicitud();
        } else if ($accion=="save") {
            $obj->save();
        } else if ($accion == "bancos") {
            $obj->bancosTercero();
        } else if ($accion == "getSearch") {
            $obj->search();
        } else if ($accion == "anula") {
            $obj->anula();
        } else if ($accion == "visualizar") {
            $obj->visualizar();
        }else if ($accion == "searchTerceros") {
            $obj->getSearchTerceros();
        }else if ($accion == "getAreaSupervisor") {
            $obj->getAreaSupervisor();
        }else {
            //code
        }
    }
?>
