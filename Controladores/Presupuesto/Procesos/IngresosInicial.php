<?php
class IngresosInicial extends Controllers{
    public function __construct(){
        session_start();
        parent::__construct();
        if(!isset($_SESSION['login'])){
            header("location: ".URL);
            die();
        }
    }

    /* Vistas */
    public function buscar(){
        if(checkPermiso("w", "ccp-capturapresupuestoinicial")){
            $data['botones'] = [
                "ventana" => ["mostrar"=>true],
                "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/procesos/captura-presupuesto-inicial/buscar"],
                "excel" => ["mostrar"=>false,"funcion"=>"cuentasSeleccionadas()"],
                "atras" => ["mostrar"=>true, "url"=>URL."/ccp-capturapresupuestoinicial"]
            ];
            $data['titulo_pagina'] = "Captura inicial del presupuesto de ingresos";
            $data['nombre_tipo_pagina'] = "Buscar";
            $data['tipo_pagina'] = 3;
            $data['modulo'] = "presu";
            $data['vue'] = true;
            $data['js'] = "/Presupuesto/Procesos/ingresos_inicial.js";
            $this->view->getView($this,"Presupuesto/Procesos/IngresosInicial/ingresos-inicial",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function excelBuscar() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")){
            $data['titulo_pagina'] = "CATALOGO CUENTAS DE GASTOS";
            $data['modulo'] = "PRESUPUESTO";
            $data['nombre_archivo'] ="catalogo_cuentas_gastos_entidad";
            $data['data'] = [
                "data_cuentas" => $_POST['data_cuentas']
            ];
            
            $this->view->getView($this,"Presupuesto/Herramientas/SeleccionCuentasIngresos/seleccion-cuentas-gastos-excel-buscar",$data,true);
        }else{
            header("location: ".URL);
            die();
        }
    }

    public function getDatosIniciales() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $arrResponse = array(
                "dependencias" => getAllDependencias(),
                "vigencias_gasto" => getVigenciasDeGasto(),
                "vigencias" => getVigencias("N"),
                "tipo_normas" => getParametrosCuipoByTipo(2),
                "detalles_sectorial" => getParametrosCuipoByTipo(1),
                "politicas_publicas" => getAllPoliticasPublicas(),
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getCatalogoCuentas() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $codigoDependencia = $_POST['codigo_dependencia'];
            $cuentasAuxiliares = getCuentasAuxiliaresSeleccionadas('Ingresos', $codigoDependencia);
            $cuentasMayores = getCuentasMayores('Ingresos');
            $arrResponse = array(
                "cuentas_auxiliares" => $cuentasAuxiliares,
                "cuentas_mayores" => $cuentasMayores
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getPresupuestoInicialIngresos() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $codigoDependencia = $_POST['codigo_dependencia'];
            $situacionFondo = $_POST['situacion_fondo'];
            $codigoVigenciaGasto = $_POST['codigo_vigencia_gasto'];
            $vigencia = $_POST['vigencia'];
            $arrCuentas = json_decode($_POST['arr_cuentas'], true);
            
            $arrCuentasConValores = $this->model->getValoresCuentas($arrCuentas, $codigoDependencia, $situacionFondo, $codigoVigenciaGasto, $vigencia);
            $arrResponse = array(
                "arr_cuentas" => $arrCuentasConValores
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getValoresPorFuentes() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $cuenta = $_POST['cuenta'];
            $parametros = [
                "codigo_dependencia" => $_POST['codigo_dependencia'],
                "situacion_fondo" => $_POST['situacion_fondo'],
                "codigo_vigencia_gasto" => $_POST['codigo_vigencia_gasto'],
                "vigencia" => $_POST['vigencia']
            ];
            $arrFuentes = getAllFuentesPresupuestales();

            $arrFuentesConValores = $this->model->getValorFuenteByCuenta($arrFuentes, $cuenta, $parametros);
            $arrResponse = array(
                "arr_fuentes" => $arrFuentesConValores
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getAtributos() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $cuenta = $_POST['cuenta'];
            $fuente = $_POST['fuente'];
            $dependencia = $_POST['dependencia'];

            $request = $this->model->getAtributosByRubro($dependencia, $cuenta, $fuente);

            $arrResponse = array(
                "atributos" => $request
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function getTercerosOficial() {
        if(checkPermiso("r", "ccp-capturapresupuestoinicial")) {
            $search = strClean($_POST['search']);
            $limitePagina = $_POST['limite_pagina'];
            $paginaActual = $_POST['pagina_actual'];
            $request = getPaginacionTercerosCuin($search, $limitePagina, $paginaActual);
            $totalPaginas = $request['total'];
            $paginaInicial = max(1, $paginaActual - floor(CANT_BTNS / 2));
            if ($paginaInicial + CANT_BTNS - 1 > $totalPaginas) {
                $paginaInicial = max(1, $totalPaginas - CANT_BTNS + 1);
            }
            $limitePaginas = min($paginaInicial + CANT_BTNS, $totalPaginas+1);
            $arrResponse = array(
                "data" => $request["data"],
                "start_page"=>$paginaInicial,"limit_page"=>$limitePaginas,"total_pages"=>$totalPaginas
            );
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }

    public function guardar() {
        if(checkPermiso("w", "ccp-capturapresupuestoinicial")) {
            $dependencia = $_POST['dependencia'];
            $situacionFondo = $_POST['situacion_fondo'];
            $vigenciaGasto = $_POST['vigencia_gasto'];
            $vigencia = $_POST['vigencia'];
            $cuenta = $_POST['cuenta'];
            $fuente = $_POST['fuente'];
            $valorPresupuesto = $_POST['valor_presupuesto'];
            $detalleSectoria = $_POST['detalle_sectorial'];
            $destinacionEspecifica = $_POST['destinacion_especifica'];
            $tipoNorma = $_POST['tipo_norma'];
            $numeroNorma = $_POST['numero_norma'];
            $fechaNorma = $_POST['fecha_norma'];
            $politicaPublica = $_POST['politica_publica'];
            $idEntidad = $_POST['id_entidad'];

            $dataIngreso = [
                "cuenta" => $cuenta,
                "fuente" => $fuente,
                "dependencia" => $dependencia,
                "vigencia_gasto" => $vigenciaGasto,
                "situacion_fondo" => $situacionFondo,
                "vigencia" => $vigencia,
                "valor_presupuesto" => $valorPresupuesto
            ];

            $requestIngreso = $this->model->insertIngresoInicial($dataIngreso);
            if ($requestIngreso < 0) {
                error("Error al guardar presupuesto inicial");
            }

            $dataAtributos = [
                "cuenta" => $cuenta,
                "fuente" => $fuente,
                "dependencia" => $dependencia,
                "destinacion_especifica" => $destinacionEspecifica,
                "tipo_norma" => $tipoNorma,
                "numero_norma" => $numeroNorma,
                "fecha_norma" => $fechaNorma,
                "detalle_sectorial" => $detalleSectoria,
                "politica_publica" => $politicaPublica,
                "id_entidad" => $idEntidad
            ];

            $requestAtributos = $this->model->insertAtributos($dataAtributos);

            if ($requestAtributos < 0) {
                error("Error al guardar atributos");
            }

            $arrResponse = ["status" => true, "msg" => "Guardado con exito"];
            echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
        }
        die();
    }
}