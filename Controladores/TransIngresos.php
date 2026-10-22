<?php
    class TransIngresos extends Controllers{
        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) { session_start(); }
            parent::__construct();
            if(empty($_SESSION)){
                header("location: ".URL);
                die();
            }
        }
        //Vistas
        public function menu(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransIngresos/menu"],
                ];
                $data['titulo_pagina'] = "ingresos";
                $data['nombre_tipo_pagina'] = "Menú";
                $data['modulo'] = "trans";
                $data['tipo_pagina'] = 3;
                $data['js'] = "trans_ingresos_recaudos.js";
                $this->view->getView($this,"trans-ingresos-menu",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscarRecaudo(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransIngresos/crearRecaudo"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransIngresos/buscarRecaudo"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransIngresos/menu"],
                ];
                $data['titulo_pagina'] = "recaudo de impuestos";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "trans";
                $data['js'] = "trans_ingresos_recaudos.js";
                $this->view->getView($this,"trans-ingresos-recaudo-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crearRecaudo(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransIngresos/buscarRecaudo"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransIngresos/crearRecaudo"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransIngresos/buscarRecaudo"],
                ];
                $data['titulo_pagina'] = "recaudo de impuestos";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "trans";
                $data['js'] = "trans_ingresos_recaudos.js";
                $this->view->getView($this,"trans-ingresos-recaudo-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function verRecaudo($params){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransIngresos/crearRecaudo"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransIngresos/buscarRecaudo"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransIngresos/verRecaudo/".$params],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransIngresos/buscarRecaudo"],
                ];
                $data['titulo_pagina'] = "recaudo de impuestos";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "trans";
                $data['consecutivo'] = $params;
                $data['js'] = "trans_ingresos_recaudos.js";
                $this->view->getView($this,"trans-ingresos-recaudo-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function buscarSanciones(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransIngresos/crearSancion"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransIngresos/buscarSanciones"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransIngresos/menu"],
                ];
                $data['titulo_pagina'] = "sanciones";
                $data['nombre_tipo_pagina'] = "Buscar";
                $data['tipo_pagina'] = 3;
                $data['modulo'] = "trans";
                $data['js'] = "trans_ingresos_sanciones.js";
                $this->view->getView($this,"trans-ingresos-sanciones-buscar",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function crearSancion(){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransIngresos/buscarSanciones"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransIngresos/crearSancion"],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransIngresos/buscarSanciones"],
                ];
                $data['titulo_pagina'] = "sanciones";
                $data['nombre_tipo_pagina'] = "Crear";
                $data['tipo_pagina'] = 1;
                $data['modulo'] = "trans";
                $data['js'] = "trans_ingresos_sanciones.js";
                $this->view->getView($this,"trans-ingresos-sanciones-crear",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }
        public function verSancion($params){
            if(!empty($_SESSION)){
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>true,"url"=>URL."/TransIngresos/crearSancion"],
                    "guardar" => ["mostrar"=>true,"funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"url"=>URL."/TransIngresos/buscarSanciones"],
                    "ventana" => ["mostrar"=>true,"url"=>URL."/trans-principal"],
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/TransIngresos/verSancion/".$params],
                    "atras" => ["mostrar"=>true,"url"=>URL."/TransIngresos/buscarSanciones"],
                ];
                $data['titulo_pagina'] = "sanciones";
                $data['nombre_tipo_pagina'] = "Ver";
                $data['tipo_pagina'] = 2;
                $data['modulo'] = "trans";
                $data['consecutivo'] = $params;
                $data['js'] = "trans_ingresos_sanciones.js";
                $this->view->getView($this,"trans-ingresos-sanciones-ver",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        //Métodos comunes
        public function search(){
            if(!empty($_SESSION)){
                if($_POST){
                    $request['modal_cuentas'] = $this->model->selectCuentas($_POST['search']);
                    $request['modal_servicios'] = $this->model->selectServicios($_POST['search']);
                    $request['modal_bienes'] = $this->model->selectBienes($_POST['search']);
                    $request['modal_cuin'] = $this->model->selectCuin($_POST['search']);
                    $request['modal_fuente'] = $this->model->selectFuentes($_POST['search']);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getData(){
            if(!empty($_SESSION)){
                $request['conceptos'] = $this->model->selectConceptos();
                $request['modal_cuentas'] = $this->model->selectCuentas($_POST['search']);
                $request['modal_servicios'] = $this->model->selectServicios($_POST['search']);
                $request['modal_bienes'] = $this->model->selectBienes($_POST['search']);
                $request['modal_cuin'] = $this->model->selectCuin($_POST['search']);
                $request['modal_fuente'] = $this->model->selectFuentes($_POST['search']);
                $request['secciones']=$this->model->selectSeccionesPresupuestales();
                echo json_encode($request,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getClasificador(){
            if(!empty($_SESSION)){
                if($_POST){
                    $arrResponse = $this->model->selectClasificador($_POST['cuenta']);
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        //Métodos de recaudo
        public function setRecaudo(){
            if(!empty($_SESSION)){
                if($_POST){
                    $arrData = json_decode($_POST['data'],true);
                    if(empty($arrData['cabecera']) || empty($arrData['detalle'])){
                        $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                    }else{
                        $arrCabecera = $arrData['cabecera'];
                        $arrDetalle = $arrData['detalle'];
                        $opcion = "";
                        if($arrCabecera['codigo'] == 0){
                            $opcion = 1;
                            $request = $this->model->insertDataRecaudo($arrCabecera);
                            $id = $request;
                        }else{
                            $opcion = 2;
                            $request = $this->model->updateDataRecaudo($arrCabecera);
                            $id = $arrCabecera['codigo'];
                        }
                        if(is_numeric($request) && $request > 0){
                            $this->model->insertPrecioRecaudo($id,$arrCabecera['precio']);
                            $request = $this->model->insertDetRecaudo($id,$arrCabecera,$arrDetalle);
                            if(is_numeric($request) && $request > 0){
                                if($opcion == 1){
                                    insertAuditoria("trans_auditoria","trans_funciones_id",16,"Crear",$id,"Tramites servicios tyt","trans_funciones");
                                    $arrResponse = array("status"=>true,"msg"=>"Datos guardados","consecutivo"=>$id);
                                }else{
                                    insertAuditoria("trans_auditoria","trans_funciones_id",16,"Editar",$id,"Tramites servicios tyt","trans_funciones");
                                    $arrResponse = array("status"=>true,"msg"=>"Datos actualizados");
                                }
                                if($arrCabecera['terceros'] == 2 && $arrCabecera['is_presupuesto'] == 2){
                                    $request = $this->model->insertFuentesRecaudo($id,$arrCabecera,$arrDetalle);
                                    if(is_numeric($request) && $request > 0){
                                        if($opcion == 1){
                                            insertAuditoria("trans_auditoria","trans_funciones_id",16,"Crear",$id,"Tramites servicios tyt","trans_funciones");
                                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados","consecutivo"=>$id);
                                        }else{
                                            insertAuditoria("trans_auditoria","trans_funciones_id",16,"Editar",$id,"Tramites servicios tyt","trans_funciones");
                                            $arrResponse = array("status"=>true,"msg"=>"Datos actualizados");
                                        }
                                    }else{
                                        if($opcion == 1){
                                            insertAuditoria("trans_auditoria","trans_funciones_id",16,"Crear",$id,"Tramites servicios tyt","trans_funciones");
                                            $arrResponse = array("status"=>true,"msg"=>"Datos guardados","consecutivo"=>$id);
                                        }else{
                                            insertAuditoria("trans_auditoria","trans_funciones_id",16,"Editar",$id,"Tramites servicios tyt","trans_funciones");
                                            $arrResponse = array("status"=>true,"msg"=>"Datos actualizados");
                                        }
                                    }
                                }
                            }else{
                                $arrResponse = array("status"=>false,"msg"=>"Error en ingreso detalle");
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"Error en ingreso cabecera");
                        }
                    }
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getRecaudo(){
            if(!empty($_SESSION)){
                if($_POST){
                    $codigo = strClean($_POST['codigo']);
                    $arrIngreso = $this->model->selectIngresoRecaudo($codigo);
                    if(!empty($arrIngreso)){
                        $arrIngreso['fuentes'] = $arrIngreso['is_tercero'] == 2 && $arrIngreso['is_cuenta'] == 2 ? $this->model->selectFuentesDetRecaudo($codigo) : [];
                        $arrSecciones = $this->model->selectSeccionesPresupuestales();
                        $arrFuentes = $this->model->selectFuentes("");
                        $fuenteData = $arrFuentes['data'];
                        if($arrIngreso['tipo'] == "S"){
                            $arrDetalles = $this->model->selectDetRecaudo($codigo);
                            if($arrIngreso['is_tercero'] == 2 && $arrIngreso['is_cuenta'] == 2){
                                $cuenta = $arrDetalles['cuentapres'];
                                $clasificador = $this->model->selectClasificador($cuenta,true);
                                if($clasificador != ""){
                                    $cuentaClasificadora = $arrDetalles['cuenta_clasificadora'];
                                    $nombreClasificador = $this->model->selectNombreClasificador($clasificador,$cuentaClasificadora);
                                    $arrDetalles['nombre_clasificadora'] =$nombreClasificador;
                                }
                                $arrIngreso['clasificador'] = $clasificador;
                            }
                            $arrDetalles['id_concepto']=$arrDetalles['concepto'];
                            $arrDetalles['concepto'] = $this->model->selectConcepto($arrDetalles['concepto'],'TI');
                        }

                        if($arrIngreso['tipo']=="C"){

                            $arrDetalles = $this->model->selectDetRecaudo($codigo,true);
                            $rows = count(is_array($arrDetalles ?? null) ? $arrDetalles : []);
                            for ($i=0; $i < $rows ; $i++) {
                                $det = $arrDetalles[$i];
                                if($arrIngreso['terceros'] == ""){
                                    $cuenta = $arrDetalles[$i]['cuentapres'];
                                    $clasificador = $this->model->selectClasificador($cuenta,true);
                                    if($clasificador != ""){
                                        $cuentaClasificadora = $arrDetalles[$i]['cuenta_clasificadora'];
                                        $nombreClasificador = $this->model->selectNombreClasificador($clasificador,$cuentaClasificadora);
                                        $arrDetalles[$i]['nombre_clasificadora'] =$nombreClasificador;
                                    }
                                }
                                $seccion = array_values(array_filter(is_array($arrSecciones ?? null) ? $arrSecciones : [],function($e) use($det){return $det['seccion'] ==$e['codigo'];}))[0];
                                $fuente = array_values(array_filter(is_array($fuenteData ?? null) ? $fuenteData : [],function($e) use($det){return $det['fuente'] ==$e['codigo'];}))[0];
                                $concepto = explode("-",$arrDetalles[$i]['concepto']);
                                $arrDetalles[$i]['seccion'] = $seccion['codigo'];
                                $arrDetalles[$i]['nombre_seccion'] = $seccion['nombre'];
                                $arrDetalles[$i]['fuente'] = $fuente['codigo'];
                                $arrDetalles[$i]['nombre_fuente'] = $fuente['nombre'];
                                $arrDetalles[$i]['cuenta'] = $arrDetalles[$i]['cuentapres'];
                                $arrDetalles[$i]['nombre_cuenta'] = $arrDetalles[$i]['nombre'];
                                $arrDetalles[$i]['id_concepto'] = $concepto[0];
                                $arrDetalles[$i]['tipo_concepto'] = $arrDetalles[$i]['tipoconce'];
                                $arrDetalles[$i]['concepto'] = $this->model->selectConcepto($concepto[0],'TI');
                            }
                        }

                        $arrIngreso['precio'] = $this->model->selectPrecioRecaudo($codigo);
                        $arrIngreso['detalles'] = $arrDetalles;

                        $request['ingreso'] = $arrIngreso;
                        $request['consecutivo'] = $arrIngreso['codigo'];
                        $request['conceptos'] = $this->model->selectConceptos();
                        $request['modal_cuentas'] = $this->model->selectCuentas($_POST['search']);
                        $request['modal_servicios'] = $this->model->selectServicios($_POST['search']);
                        $request['modal_bienes'] = $this->model->selectBienes($_POST['search']);
                        $request['modal_cuin'] = $this->model->selectCuin($_POST['search']);
                        $request['modal_fuente'] = $arrFuentes;
                        $request['consecutivos'] = getConsecutivos("trans_servicios","codigo");
                        $request['secciones']=$arrSecciones;
                        $request['status']=true;

                    }else{
                        $data = getConsecutivos("trans_servicios","codigo");
                        $request['status']=false;
                        $request['consecutivo'] = $data[count(is_array($data ?? null) ? $data : [])-1]['id'];
                    }
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getSearchRecaudo(){
            if(!empty($_SESSION)){
                if($_POST){
                    $intPaginas = intval($_POST['paginas']);
                    $intPaginaNow = intval($_POST['pagina']);
                    $strSearch = ucfirst(strtolower(replaceChar(strClean($_POST['buscar']))));
                    $request = $this->model->selectSearchRecaudo($intPaginas,$intPaginaNow,$strSearch);
                    $arrData = $request['data'];
                    $totalPaginas = $request['total'];
                    $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
                    if ($startPage + CANT_BTNS - 1 > $totalPaginas) {
                        $startPage = max(1, $totalPaginas - CANT_BTNS + 1);
                    }
                    $limitPages = min($startPage + CANT_BTNS, $totalPaginas+1);
                    $arrResponse = array("data"=>$arrData,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPaginas);
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        //Métodos de sanciones
        public function setSancion(){
            if(!empty($_SESSION)){
                $arrData = json_decode($_POST['data'],true);
                if(empty($arrData['cabecera']) || empty($arrData['detalle'])){
                    $arrResponse = array("status"=>false,"msg"=>"Error de datos");
                }else{
                    $arrCabecera = $arrData['cabecera'];
                    $arrDetalle = $arrData['detalle'];
                    $opcion = "";
                    if($arrCabecera['codigo'] == 0){
                        $opcion = 1;
                        $request = $this->model->insertDataSancion($arrCabecera);
                        $id = $request;
                    }else{
                        $opcion = 2;
                        $request = $this->model->updateDataSancion($arrCabecera);
                        $id = $arrCabecera['codigo'];
                    }
                    if(is_numeric($request) && $request > 0){
                        $this->model->insertPrecioSancion($id,$arrCabecera['precio']);
                        $request = $this->model->insertDetSancion($id,$arrCabecera,$arrDetalle);
                        if(is_numeric($request) && $request > 0){
                            if($opcion == 1){
                                insertAuditoria("trans_auditoria","trans_funciones_id",16,"Crear",$id,"Tramites servicios tyt","trans_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"Datos guardados","consecutivo"=>$id);
                            }else{
                                insertAuditoria("trans_auditoria","trans_funciones_id",16,"Editar",$id,"Tramites servicios tyt","trans_funciones");
                                $arrResponse = array("status"=>true,"msg"=>"Datos actualizados");
                            }
                            if($arrCabecera['terceros'] == 2 && $arrCabecera['is_presupuesto'] == 2){
                                $request = $this->model->insertFuentesSancion($id,$arrCabecera,$arrDetalle);
                                if(is_numeric($request) && $request > 0){
                                    if($opcion == 1){
                                        insertAuditoria("trans_auditoria","trans_funciones_id",16,"Crear",$id,"Tramites servicios tyt","trans_funciones");
                                        $arrResponse = array("status"=>true,"msg"=>"Datos guardados","consecutivo"=>$id);
                                    }else{
                                        insertAuditoria("trans_auditoria","trans_funciones_id",16,"Editar",$id,"Tramites servicios tyt","trans_funciones");
                                        $arrResponse = array("status"=>true,"msg"=>"Datos actualizados");
                                    }
                                }else{
                                    if($opcion == 1){
                                        insertAuditoria("trans_auditoria","trans_funciones_id",16,"Crear",$id,"Tramites servicios tyt","trans_funciones");
                                        $arrResponse = array("status"=>true,"msg"=>"Datos guardados","consecutivo"=>$id);
                                    }else{
                                        insertAuditoria("trans_auditoria","trans_funciones_id",16,"Editar",$id,"Tramites servicios tyt","trans_funciones");
                                        $arrResponse = array("status"=>true,"msg"=>"Datos actualizados");
                                    }
                                }
                            }
                        }else{
                            $arrResponse = array("status"=>false,"msg"=>"Error en ingreso detalle");
                        }
                    }else{
                        $arrResponse = array("status"=>false,"msg"=>"Error en ingreso cabecera");
                    }
                }
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }
        public function getSancion(){
            if(!empty($_SESSION)){
                if($_POST){
                    $codigo = strClean($_POST['codigo']);
                    $arrIngreso = $this->model->selectIngresoSancion($codigo);
                    if(!empty($arrIngreso)){
                        $arrIngreso['fuentes'] = $arrIngreso['is_tercero'] == 2 && $arrIngreso['is_cuenta'] == 2 ? $this->model->selectFuentesDetSancion($codigo) : [];
                        $arrSecciones = $this->model->selectSeccionesPresupuestales();
                        $arrFuentes = $this->model->selectFuentes("");
                        $fuenteData = $arrFuentes['data'];
                        if($arrIngreso['tipo'] == "S"){
                            $arrDetalles = $this->model->selectDetSancion($codigo);
                            if($arrIngreso['is_tercero'] == 2 && $arrIngreso['is_cuenta'] == 2){
                                $cuenta = $arrDetalles['cuentapres'];
                                $clasificador = $this->model->selectClasificador($cuenta,true);
                                if($clasificador != ""){
                                    $cuentaClasificadora = $arrDetalles['cuenta_clasificadora'];
                                    $nombreClasificador = $this->model->selectNombreClasificador($clasificador,$cuentaClasificadora);
                                    $arrDetalles['nombre_clasificadora'] =$nombreClasificador;
                                }
                                $arrIngreso['clasificador'] = $clasificador;
                            }
                            $arrDetalles['id_concepto']=$arrDetalles['concepto'];
                            $arrDetalles['concepto'] = $this->model->selectConcepto($arrDetalles['concepto'],'TS');
                        }

                        if($arrIngreso['tipo']=="C"){

                            $arrDetalles = $this->model->selectDetSancion($codigo,true);
                            $rows = count(is_array($arrDetalles ?? null) ? $arrDetalles : []);
                            for ($i=0; $i < $rows ; $i++) {
                                $det = $arrDetalles[$i];
                                if($arrIngreso['terceros'] == ""){
                                    $cuenta = $arrDetalles[$i]['cuentapres'];
                                    $clasificador = $this->model->selectClasificador($cuenta,true);
                                    if($clasificador != ""){
                                        $cuentaClasificadora = $arrDetalles[$i]['cuenta_clasificadora'];
                                        $nombreClasificador = $this->model->selectNombreClasificador($clasificador,$cuentaClasificadora);
                                        $arrDetalles[$i]['nombre_clasificadora'] =$nombreClasificador;
                                    }
                                }
                                $seccion = array_values(array_filter(is_array($arrSecciones ?? null) ? $arrSecciones : [],function($e) use($det){return $det['seccion'] ==$e['codigo'];}))[0];
                                $fuente = array_values(array_filter(is_array($fuenteData ?? null) ? $fuenteData : [],function($e) use($det){return $det['fuente'] ==$e['codigo'];}))[0];
                                $concepto = explode("-",$arrDetalles[$i]['concepto']);
                                $arrDetalles[$i]['seccion'] = $seccion['codigo'];
                                $arrDetalles[$i]['nombre_seccion'] = $seccion['nombre'];
                                $arrDetalles[$i]['fuente'] = $fuente['codigo'];
                                $arrDetalles[$i]['nombre_fuente'] = $fuente['nombre'];
                                $arrDetalles[$i]['cuenta'] = $arrDetalles[$i]['cuentapres'];
                                $arrDetalles[$i]['nombre_cuenta'] = $arrDetalles[$i]['nombre'];
                                $arrDetalles[$i]['id_concepto'] = $concepto[0];
                                $arrDetalles[$i]['tipo_concepto'] = $arrDetalles[$i]['tipoconce'];
                                $arrDetalles[$i]['concepto'] = $this->model->selectConcepto($concepto[0],'TS');
                            }
                        }

                        $arrIngreso['precio'] = $this->model->selectPrecioSancion($codigo);
                        $arrIngreso['detalles'] = $arrDetalles;

                        $request['ingreso'] = $arrIngreso;
                        $request['consecutivo'] = $arrIngreso['codigo'];
                        $request['conceptos'] = $this->model->selectConceptos();
                        $request['modal_cuentas'] = $this->model->selectCuentas($_POST['search']);
                        $request['modal_servicios'] = $this->model->selectServicios($_POST['search']);
                        $request['modal_bienes'] = $this->model->selectBienes($_POST['search']);
                        $request['modal_cuin'] = $this->model->selectCuin($_POST['search']);
                        $request['modal_fuente'] = $arrFuentes;
                        $request['consecutivos'] = getConsecutivos("trans_servicios","codigo");
                        $request['secciones']=$arrSecciones;
                        $request['status']=true;

                    }else{
                        $data = getConsecutivos("trans_servicios","codigo");
                        $request['status']=false;
                        $request['consecutivo'] = $data[count(is_array($data ?? null) ? $data : [])-1]['id'];
                    }
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }
        public function getSearchSanciones(){
            if(!empty($_SESSION)){
                $intPaginas = intval($_POST['paginas']);
                $intPaginaNow = intval($_POST['pagina']);
                $strSearch = ucfirst(strtolower(replaceChar(strClean($_POST['buscar']))));
                $request = $this->model->selectSearchSanciones($intPaginas,$intPaginaNow,$strSearch);
                $arrData = $request['data'];
                $totalPaginas = $request['total'];
                $startPage = max(1, $intPaginaNow - floor(CANT_BTNS / 2));
                if ($startPage + CANT_BTNS - 1 > $totalPaginas) {
                    $startPage = max(1, $totalPaginas - CANT_BTNS + 1);
                }
                $limitPages = min($startPage + CANT_BTNS, $totalPaginas+1);
                $arrResponse = array("data"=>$arrData,"start_page"=>$startPage,"limit_page"=>$limitPages,"total_pages"=>$totalPaginas);
                echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

    }

?>
