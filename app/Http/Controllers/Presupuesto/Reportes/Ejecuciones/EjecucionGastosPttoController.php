<?php
namespace App\Http\Controllers\Presupuesto\Reportes\Ejecuciones;

use App\Http\Controllers\Controller;
use DateTime;
use HelperVarios;

    class EjecucionGastosPttoController extends Controller{
        private $cuentas;

        public function __construct(){
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            parent::__construct();
            $this->middleware('menu:presupuesto/reportes/ejecuciones/ingresos');
            
            if(!isset($_SESSION['login'])){
                header("location: ".URL);
                die();
            }

            $this->cuentas = new EjecucionCuentasReporte("gastos");
        }

        public function reporte(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/gastos")){
                $data['botones'] = [
                    "duplicar_ventana" => ["mostrar"=>true,"url"=>URL."/presupuesto/reportes/ejecuciones/gastos"],
                    "excel" => ["mostrar"=>true,"funcion"=>"isModalExcel = true"],
                ];
                $data['titulo_pagina'] = "Ejecución presupuestal de gastos";
                $data['modulo'] = "ccpet";
                $data['vue'] =true;
                $data['js'] = "Presupuesto/Reportes/Ejecuciones/ejecucion_gastos_ptto.js";
                $this->view->getView($this,"ejecucion-gastos-ptto",$data);
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function excel(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/gastos")){
                if($_POST){
                    $data = [
                        "secciones"=> json_decode($_POST['secciones'],true),
                        "sectores"=> json_decode($_POST['sectores'],true),
                        "programas"=> json_decode($_POST['programas'],true),
                        "productos" => json_decode($_POST['productos'],true),
                        "indicadores" => json_decode($_POST['indicadores'],true),
                        "metas" => json_decode($_POST['metas'],true),
                        "fuentes" => json_decode($_POST['fuentes'],true),
                        "dependencias" => json_decode($_POST['dependencias'],true),
                        "clasificadores" => json_decode($_POST['clasificadores'],true),
                        "tipos"=> json_decode($_POST['tipos'],true),
                        "vigencias" => json_decode($_POST['vigencias'],true),
                        "areas" => json_decode($_POST['areas'],true),   
                        "medio_pago" => strClean($_POST['situacion']),
                        "fecha_inicial" => strClean($_POST['fecha_inicial']),
                        "fecha_final" => strClean($_POST['fecha_final']),
                        "cuenta_inicial" => strClean($_POST['cuenta_inicial']),
                        "cuenta_final" => strClean($_POST['cuenta_final']),
                    ];
                    $request = $this->getReporte($data);
                    $entidad = configBasica();
                    $intTipo = intval($_POST['tipo']);
                    $data['titulo_pagina'] = "REPORTE EJECUCIÓN PRESUPUESTAL DE GASTOS";
                    $data['modulo'] = "PRESUPUESTO - $entidad[razonsocial]";
                    $data['objeto'] = $this;
                    $data['data'] = $request;
                    if($intTipo == 1){
                        $data['nombre_archivo'] ="reporte_ejecucion_gastos_general_$entidad[razonsocial]_$entidad[nit]_".random_int(0, mt_getrandmax())*1000;
                        $this->view->getView($this,"ejecucion-gastos-ptto-excel-general",$data);
                    }else{
                        $data['nombre_archivo'] ="reporte_ejecucion_gastos_detallado_$entidad[razonsocial]_$entidad[nit]_".random_int(0, mt_getrandmax())*1000;
                        $this->view->getView($this,"ejecucion-gastos-ptto-excel-detallado",$data);
                    }
                }
            }else{
                header("location: ".URL);
                die();
            }
        }

        public function getDatos(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/gastos")){
                $arrData = $this->cuentas->getDatosIniciales();
                echo json_encode($arrData,JSON_UNESCAPED_UNICODE);
            }
            die();
        }

        public function getCuentasCcpet(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/gastos")){
                if($_POST){
                    $tipo = strClean($_POST['tipo']);
                    $request = getArbolCuentasGastos($tipo);
                    echo json_encode($request,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        public function generar(){
            if(checkPermiso("r","presupuesto/reportes/ejecuciones/gastos")){
                if($_POST){
                    $data = [
                        "secciones"=> json_decode($_POST['secciones'],true),
                        "sectores"=> json_decode($_POST['sectores'],true),
                        "programas"=> json_decode($_POST['programas'],true),
                        "productos" => json_decode($_POST['productos'],true),
                        "indicadores" => json_decode($_POST['indicadores'],true),
                        "metas" => json_decode($_POST['metas'],true),
                        "fuentes" => json_decode($_POST['fuentes'],true),
                        "dependencias" => json_decode($_POST['dependencias'],true),
                        "clasificadores" => json_decode($_POST['clasificadores'],true),
                        "tipos"=> json_decode($_POST['tipos'],true),
                        "vigencias" => json_decode($_POST['vigencias'],true),
                        "areas" => json_decode($_POST['areas'],true),   
                        "medio_pago" => strClean($_POST['situacion']),
                        "fecha_inicial" => strClean($_POST['fecha_inicial']),
                        "fecha_final" => strClean($_POST['fecha_final']),
                        "cuenta_inicial" => strClean($_POST['cuenta_inicial']),
                        "cuenta_final" => strClean($_POST['cuenta_final']),
                    ];

                    $request = $this->getReporte($data);
                    
                    $html = $this->cuentas->getHtml($request);
                    $arrResponse = ["datos"=>$request,"html"=>$html];
                    echo json_encode($arrResponse,JSON_UNESCAPED_UNICODE);
                }
            }
            die();
        }

        private function generarGraficas( $con, $arrFiltros){
            return $this->cuentas->getDatosVistaGastos($con, $arrFiltros);
        }

        private function getUltimoMesCompletoParaVigencia($vigencia){
            $anioObjetivo = intval($vigencia);
            $anioActual = (int) date('Y');
            if ($anioObjetivo < $anioActual) {
                return 12;
            }
            if ($anioObjetivo > $anioActual) {
                return 0;
            }
            return (int) date('n') - 1;
        }

        public function generarGraficasPredictivas($arrRegistros, $arrRiesgoFuentes, $vigencia = null){

            $anio = (string)($vigencia ?: date('Y'));
            $ultimoMesCompleto = $this->getUltimoMesCompletoParaVigencia($anio);

            $arrResultado = [];
            $arrMensual = [];

            foreach($arrRegistros as $registro){

                if(!in_array($registro['movimiento'], [
                    'COMPROMISO',
                    'COMPROMISO_LIBERADO'
                ])){
                    continue;
                }

                $codigo = trim($registro['fuente']);

                if($codigo == '' || empty($registro['fecha'])){
                    continue;
                }

                $fecha = new DateTime($registro['fecha']);

                if($fecha->format('Y') != $anio){
                    continue;
                }

                $mes = (int)$fecha->format('n');

                if($mes > $ultimoMesCompleto){
                    continue;
                }

                if(!isset($arrMensual[$codigo])){
                    $arrMensual[$codigo] = [];
                }

                if(!isset($arrMensual[$codigo][$mes])){
                    $arrMensual[$codigo][$mes] = 0;
                }

                $valor = (float)$registro['valor'];

                if($registro['movimiento'] == 'COMPROMISO'){
                    $arrMensual[$codigo][$mes] += $valor;
                }else{
                    $arrMensual[$codigo][$mes] -= $valor;
                }
            }

            foreach($arrRiesgoFuentes as $fuente){

                $codigo = $fuente['codigo'];

                $definitivo = (float)$fuente['definitivo'];
                $compromisosActuales = (float)$fuente['compromisos_actual'];

                $arrResultadoFuente = [
                    "codigo" => $codigo,
                    "nombre" => $fuente['nombre'],
                    "definitivo" => $definitivo,
                    "compromisos_actuales" => $compromisosActuales,
                    "compromiso_proyectado" => null,
                    "saldo_proyectado" => null,
                    "porcentaje_proyectado" => null,
                    "disponible" => false,
                    "riesgo" => "No disponible"
                ];

                if(
                    !isset($arrMensual[$codigo]) ||
                    $ultimoMesCompleto < 4
                ){
                    $arrResultado[] = $arrResultadoFuente;
                    continue;
                }

                $muestras = [];
                $objetivos = [];
                $acumulado = 0;
                $mesesConMovimiento = 0;

                for($mes = 1; $mes <= $ultimoMesCompleto; $mes++){

                    $valorMes = isset($arrMensual[$codigo][$mes])
                        ? $arrMensual[$codigo][$mes]
                        : 0;

                    if(abs($valorMes) > 0.01){
                        $mesesConMovimiento++;
                    }

                    $acumulado += $valorMes;

                    $muestras[] = [$mes];
                    $objetivos[] = $acumulado;
                }

                if($mesesConMovimiento < 4 || $definitivo <= 0){

                    $arrResultado[] = $arrResultadoFuente;
                    continue;
                }

                try {

                    $modelo = new \Phpml\Regression\LeastSquares();

                    $modelo->train($muestras, $objetivos);

                    $proyeccion = (float)$modelo->predict([[12]])[0];

                    $proyeccion = max($proyeccion, $compromisosActuales);

                    $saldo = $definitivo - $proyeccion;

                    $porcentaje = ($proyeccion / $definitivo) * 100;

                    $porcentajeSaldo = ($saldo / $definitivo) * 100;

                    if($porcentajeSaldo > 20){
                        $riesgo = "Alto";
                    }elseif($porcentajeSaldo > 10){
                        $riesgo = "Medio";
                    }else{
                        $riesgo = "Bajo";
                    }

                    $arrResultadoFuente['compromiso_proyectado'] =
                        round($proyeccion, 2);

                    $arrResultadoFuente['saldo_proyectado'] =
                        round($saldo, 2);

                    $arrResultadoFuente['porcentaje_proyectado'] =
                        round($porcentaje, 2);

                    $arrResultadoFuente['disponible'] = true;
                    $arrResultadoFuente['riesgo'] = $riesgo;

                } catch(\Exception $e){

                    $arrResultadoFuente['riesgo'] = "No disponible";
                }

                $arrResultado[] = $arrResultadoFuente;
            }

            return $arrResultado;
        }

        public function generarFechaAgotamiento($arrRegistros, $arrDatosFuente, $vigencia = null){

            $anio = (string)($vigencia ?: date('Y'));
            $ultimoMesCompleto = $this->getUltimoMesCompletoParaVigencia($anio);

            $arrResultado = [];

            foreach($arrDatosFuente as $fuente){

                $codigo = $fuente['codigo'];

                $definitivo = (float)$fuente['definitivo'];
                $comprometido = (float)$fuente['compromisos_actual'];
                $saldo = $definitivo - $comprometido;

                $resultado = [
                    "codigo" => $codigo,
                    "nombre" => $fuente['nombre'],
                    "definitivo" => round($definitivo, 2),
                    "compromisos_actuales" => round($comprometido, 2),
                    "saldo_disponible" => round($saldo, 2),
                    "promedio_mensual" => null,
                    "meses_estimados" => null,
                    "fecha_agotamiento" => null,
                    "disponible" => false
                ];

                if($definitivo <= 0 || $saldo <= 0 || $ultimoMesCompleto < 4){
                    $arrResultado[] = $resultado;
                    continue;
                }

                $compromisosMensuales = [];
                $mesesConMovimiento = [];

                foreach($arrRegistros as $registro){

                    if(
                        !in_array($registro['movimiento'], [
                            'COMPROMISO',
                            'COMPROMISO_LIBERADO'
                        ])
                        || trim($registro['fuente']) != $codigo
                        || empty($registro['fecha'])
                    ){
                        continue;
                    }

                    $fecha = new DateTime($registro['fecha']);

                    if($fecha->format('Y') != $anio){
                        continue;
                    }

                    $mes = (int)$fecha->format('n');

                    if($mes > $ultimoMesCompleto){
                        continue;
                    }

                    if(!isset($compromisosMensuales[$mes])){
                        $compromisosMensuales[$mes] = 0;
                    }

                    $valor = (float)$registro['valor'];

                    if($registro['movimiento'] == 'COMPROMISO'){
                        $compromisosMensuales[$mes] += $valor;
                    }else{
                        $compromisosMensuales[$mes] -= $valor;
                    }

                    $mesesConMovimiento[$mes] = true;
                }

                if(count($mesesConMovimiento) < 4){
                    $arrResultado[] = $resultado;
                    continue;
                }

            
                $totalCompromisos = array_sum($compromisosMensuales);

                $promedioMensual = $totalCompromisos / $ultimoMesCompleto;

                if($promedioMensual <= 0){
                    $arrResultado[] = $resultado;
                    continue;
                }

                
                $mesesEstimados = (int)ceil($saldo / $promedioMensual);

                $fechaAgotamiento = new DateTime(
                    $anio . '-' . str_pad($ultimoMesCompleto, 2, '0', STR_PAD_LEFT) . '-01'
                );

                $fechaAgotamiento->modify('last day of this month');
                $fechaAgotamiento->modify('+' . $mesesEstimados . ' months');

                $resultado['promedio_mensual'] = round($promedioMensual, 2);
                $resultado['meses_estimados'] = $mesesEstimados;
                $resultado['fecha_agotamiento'] = $fechaAgotamiento->format('Y-m-d');
                $resultado['disponible'] = true;

                $arrResultado[] = $resultado;
            }

            return $arrResultado;
        }

        private function generarDatosPredictivos($arrRecaudosFuentes, $arrCompromisosFuentes, $vigencia = null){

            $anio = (string)($vigencia ?: date('Y'));
            $arrRecaudos = [];

            foreach ($arrRecaudosFuentes as $registro) {

                $codigo = trim($registro['fuente']);
                $mes = $registro['mes'];

                if (!isset($arrRecaudos[$codigo])) {
                    $arrRecaudos[$codigo] = [];
                }

                if (!isset($arrRecaudos[$codigo][$mes])) {
                    $arrRecaudos[$codigo][$mes] = 0;
                }

                $arrRecaudos[$codigo][$mes] += (float)$registro['recaudo'];
            }

            $ultimoMesCompleto = $this->getUltimoMesCompletoParaVigencia($anio);
            if ($ultimoMesCompleto < 4) {
                return [];
            }

            $arrCodigos = array_unique(array_merge(
                array_keys($arrRecaudos),
                array_keys($arrCompromisosFuentes)
            ));

            $arrResultado = [];

            foreach ($arrCodigos as $codigo) {

                $muestrasRecaudo = [];
                $objetivosRecaudo = [];

                $muestrasCompromiso = [];
                $objetivosCompromiso = [];

                $recaudoAcumulado = 0;
                $compromisoAcumulado = 0;

                $recaudoHistorico = 0;
                $compromisoHistorico = 0;

                $mesesRecaudo = 0;
                $mesesCompromiso = 0;

                for ($mes = 1; $mes <= $ultimoMesCompleto; $mes++) {

                    $numeroMes = str_pad($mes, 2, '0', STR_PAD_LEFT);
                    $fechaMes = $anio . "-" . $numeroMes;

                    $recaudo = isset($arrRecaudos[$codigo][$fechaMes])
                        ? $arrRecaudos[$codigo][$fechaMes]
                        : 0;

                    $compromiso = isset($arrCompromisosFuentes[$codigo][$fechaMes])
                        ? $arrCompromisosFuentes[$codigo][$fechaMes]
                        : 0;

                    $recaudoHistorico += $recaudo;
                    $compromisoHistorico += $compromiso;

                    if (abs($recaudo) > 0.01) {
                        $mesesRecaudo++;
                    }

                    if (abs($compromiso) > 0.01) {
                        $mesesCompromiso++;
                    }

                    $esTrimestral = in_array($mes, [3, 6, 9, 12]) ? 1 : 0;

                    $muestrasRecaudo[] = [$mes, $esTrimestral];
                    $objetivosRecaudo[] = $recaudo;

                    $muestrasCompromiso[] = [$mes];
                    $objetivosCompromiso[] = $compromiso;
                }

                if ($mesesRecaudo < 4 || $mesesCompromiso < 4) {
                    continue;
                }

                $modeloRecaudo = new \Phpml\Regression\LeastSquares();
                $modeloRecaudo->train($muestrasRecaudo, $objetivosRecaudo);

                $modeloCompromiso = new \Phpml\Regression\LeastSquares();
                $modeloCompromiso->train($muestrasCompromiso, $objetivosCompromiso);

                $recaudoProyectado = 0;
                $compromisoProyectado = 0;

                for ($mes = $ultimoMesCompleto + 1; $mes <= 12; $mes++) {

                    $esTrimestral = in_array($mes, [3, 6, 9, 12]) ? 1 : 0;

                    $recaudoProyectado += max(
                        0,
                        (float)$modeloRecaudo->predict([[$mes, $esTrimestral]])[0]
                    );

                    $compromisoProyectado += max(
                        0,
                        (float)$modeloCompromiso->predict([[$mes]])[0]
                    );
                }

                $totalRecaudo = $recaudoHistorico + $recaudoProyectado;
                $totalCompromisos = $compromisoHistorico + $compromisoProyectado;

                $brecha = $totalRecaudo - $totalCompromisos;

                $arrResultado[] = [
                    "codigo" => $codigo,
                    "recaudo_historico" => round($recaudoHistorico, 2),
                    "compromiso_historico" => round($compromisoHistorico, 2),
                    "recaudo_proyectado" => round($recaudoProyectado, 2),
                    "compromiso_proyectado" => round($compromisoProyectado, 2),
                    "recaudo_estimado" => round($totalRecaudo, 2),
                    "compromiso_estimado" => round($totalCompromisos, 2),
                    "brecha" => round($brecha, 2),
                    "riesgo" => $brecha < 0 ? "Alto" : "Sin alerta"
                ];
            }

            return $arrResultado;
        }

        private function generarIndicadorTraslado($arrRegistrosGraficas, $vigencia = null){

            $anioInt = intval($vigencia ?: date('Y'));
            $anioStr = (string)$anioInt;
            $ultimoMesCompleto = $this->getUltimoMesCompletoParaVigencia($anioInt);

            if($ultimoMesCompleto < 1){
                return [];
            }

            $arrCuentas = [];

            foreach($arrRegistrosGraficas as $registro){

                $cuenta = trim($registro['cuenta'] ?? '');
                $movimiento = strtoupper(trim($registro['movimiento'] ?? ''));
                $vigenciaRegistro = (int)($registro['vigencia'] ?? 0);

                if($cuenta == '' || strpos($cuenta, '2.1') !== 0 || $vigenciaRegistro != $anioInt){
                    continue;
                }

                if(!isset($arrCuentas[$cuenta])){
                    $arrCuentas[$cuenta] = [
                        'nombre' => $registro['nombre_cuenta'],
                        'definitivo' => 0,
                        'compromisos' => []
                    ];
                }

                $valor = (float)$registro['valor'];

                switch($movimiento){

                    case 'INICIAL':
                        $arrCuentas[$cuenta]['definitivo'] += $valor;
                        break;

                    case 'ADICION':
                        $arrCuentas[$cuenta]['definitivo'] += $valor;
                        break;

                    case 'REDUCCION':
                        $arrCuentas[$cuenta]['definitivo'] -= $valor;
                        break;

                    case 'CREDITO':
                        $arrCuentas[$cuenta]['definitivo'] += $valor;
                        break;

                    case 'CONTRACREDITO':
                        $arrCuentas[$cuenta]['definitivo'] -= $valor;
                        break;

                    case 'COMPROMISO':
                    case 'COMPROMISO_LIBERADO':

                    $fecha = $registro['fecha'] ?? '';

                    if(empty($fecha)){
                        break;
                    }

                    $fechaMovimiento = new DateTime($fecha);

                    if($fechaMovimiento->format('Y') != $anioStr){
                        break;
                    }

                    $mes = (int)$fechaMovimiento->format('n');

                    if($mes > $ultimoMesCompleto){
                        break;
                    }

                    if(!isset($arrCuentas[$cuenta]['compromisos'][$mes])){
                        $arrCuentas[$cuenta]['compromisos'][$mes] = 0;
                    }

                    if($movimiento == 'COMPROMISO'){
                        $arrCuentas[$cuenta]['compromisos'][$mes] += $valor;
                    }else{
                        $arrCuentas[$cuenta]['compromisos'][$mes] -= $valor;
                    }

                    break;
                }
            }

            $arrResultado = [];

            foreach($arrCuentas as $codigo => $datos){

                $definitivo = (float)$datos['definitivo'];

                $meses = [];
                $datosMensuales = [];
                $compromisosActuales = 0;
                $mesesConMovimiento = 0;

                for($mes = 1; $mes <= $ultimoMesCompleto; $mes++){

                    $compromiso = $datos['compromisos'][$mes] ?? 0;

                    $meses[] = [$mes];
                    $datosMensuales[] = $compromiso;

                    $compromisosActuales += $compromiso;

                    if(abs($compromiso) > 0.01){
                        $mesesConMovimiento++;
                    }
                }

                $compromisosProyectados = 0;

                if($ultimoMesCompleto < 12){

                    if($mesesConMovimiento < 4){
                        continue;
                    }

                    $modelo = new \Phpml\Regression\LeastSquares();
                    $modelo->train($meses, $datosMensuales);

                    for($mes = $ultimoMesCompleto + 1; $mes <= 12; $mes++){

                        $compromisosProyectados += max(
                            0,
                            (float)$modelo->predict([$mes])
                        );
                    }
                }

                $compromisoEstimado = $compromisosActuales + $compromisosProyectados;

                $saldoProyectado =  $definitivo - $compromisoEstimado;

                if($saldoProyectado >= 0){
                    continue;
                }

                $arrResultado[] = [
                    'codigo' => $codigo,
                    'nombre' => $datos['nombre'],
                    'definitivo' => round($definitivo, 2),
                    'compromisos_actuales' => round($compromisosActuales, 2),
                    'compromisos_proyectados' => round($compromisosProyectados, 2),
                    'compromiso_proyectado' => round($compromisoEstimado, 2),
                    'saldo_proyectado' => round($saldoProyectado, 2),
                    'necesidad' => 'Necesita traslado'
                ];
            }

            return $arrResultado;
        }

        public function generarPrediccionRetrasosPagos($arrRegistrosGraficas, $arrDatosFuente, $vigencia = null){

            $anio = (string)($vigencia ?: date('Y'));
            $datosFuentes = [];
            $nombresFuentes = [];
            $ultimoMesCompleto = $this->getUltimoMesCompletoParaVigencia($anio);
            if ($ultimoMesCompleto < 4) {
                return [];
            }

            foreach ($arrDatosFuente as $clave => $fuente) {
                $codigoFuente = $fuente['codigo'] ?? $fuente['fuente'] ?? $clave;
                $nombresFuentes[trim($codigoFuente)] = $fuente['nombre'] ?? '';
            }

            foreach ($arrRegistrosGraficas as $registro) {
                if (
                    !isset($registro['fuente'], $registro['fecha'], $registro['movimiento'], $registro['valor']) ||
                    date('Y', strtotime($registro['fecha'])) != $anio
                ) {
                    continue;
                }

                $movimiento = strtoupper(trim($registro['movimiento']));

                if (!in_array($movimiento, ['OBLIGACION', 'EGRESO', 'EGRESO_NOMINA'])) {
                    continue;
                }

                $fuente = trim($registro['fuente']);
                $mes = (int) date('n', strtotime($registro['fecha']));

                if ($mes > $ultimoMesCompleto) {
                    continue;
                }

                if (!isset($datosFuentes[$fuente])) {
                    $datosFuentes[$fuente] = [
                        'obligaciones' => array_fill(1, $ultimoMesCompleto, 0),
                        'pagos' => array_fill(1, $ultimoMesCompleto, 0)
                    ];
                }

                if ($movimiento === 'OBLIGACION') {
                    $datosFuentes[$fuente]['obligaciones'][$mes] += (float) $registro['valor'];
                } else {
                    $datosFuentes[$fuente]['pagos'][$mes] += (float) $registro['valor'];
                }
            }

            $resultados = [];

            foreach ($datosFuentes as $codigo => $datos) {
                $mesesObligaciones = count(array_filter($datos['obligaciones'], function ($valor) {
                    return $valor > 0;
                }));

                $mesesPagos = count(array_filter($datos['pagos'], function ($valor) {
                    return $valor > 0;
                }));

                if ($mesesObligaciones < 4 || $mesesPagos < 4) {
                    continue;
                }

                $muestrasObligaciones = [];
                $valoresObligaciones = [];
                $muestrasPagos = [];
                $valoresPagos = [];

                for ($mes = 1; $mes <= $ultimoMesCompleto; $mes++) {
                    $muestrasObligaciones[] = [$mes];
                    $valoresObligaciones[] = $datos['obligaciones'][$mes];

                    $muestrasPagos[] = [$mes];
                    $valoresPagos[] = $datos['pagos'][$mes];
                }

                $modeloObligaciones = new \Phpml\Regression\LeastSquares();
                $modeloObligaciones->train($muestrasObligaciones, $valoresObligaciones);

                $modeloPagos = new \Phpml\Regression\LeastSquares();
                $modeloPagos->train($muestrasPagos, $valoresPagos);

                $obligacionesProyectadas = 0;
                $pagosProyectados = 0;

                for ($mes = $ultimoMesCompleto + 1; $mes <= 12; $mes++) {
                    $obligacionesProyectadas += max(
                        0,
                        $modeloObligaciones->predict([$mes])
                    );

                    $pagosProyectados += max(
                        0,
                        $modeloPagos->predict([$mes])
                    );
                }

                $obligacionesActuales = array_sum($datos['obligaciones']);
                $pagosActuales = array_sum($datos['pagos']);

                $brechaActual = $obligacionesActuales - $pagosActuales;

                $brechaProyectada = $brechaActual +
                    ($obligacionesProyectadas - $pagosProyectados);

                $resultados[] = [
                    'codigo' => $codigo,
                    'nombre' => $nombresFuentes[$codigo],
                    'obligaciones_actuales' => $obligacionesActuales,
                    'pagos_actuales' => $pagosActuales,
                    'brecha_actual' => $brechaActual,
                    'obligaciones_proyectadas' => $obligacionesProyectadas,
                    'pagos_proyectados' => $pagosProyectados,
                    'brecha_proyectada' => $brechaProyectada,
                    'necesidad' => $brechaProyectada > 0
                        ? 'Posible retraso'
                        : 'Sin alerta'
                ];
            }

            return $resultados;
        }

        public function generarEscenariosReduccionRecaudo($arrRecaudosFuentes, $arrCompromisosFuentes){
            $recaudosPorFuente = [];

            foreach ($arrRecaudosFuentes as $recaudo) {
                $codigo = trim($recaudo['fuente']);

                if (
                    strpos($codigo, '1.2.4') !== 0 &&
                    $codigo != '1.2.1.0.00'
                ) {
                    continue;
                }

                if (!isset($recaudosPorFuente[$codigo])) {
                    $recaudosPorFuente[$codigo] = 0;
                }

                $recaudosPorFuente[$codigo] += (float) $recaudo['recaudo'];
            }

            $compromisosPorFuente = [];

            foreach ($arrCompromisosFuentes as $codigo => $meses) {
                $codigo = trim($codigo);

                if (strpos($codigo, '1.2.4') !== 0) {
                    continue;
                }

                $compromisosPorFuente[$codigo] = array_sum($meses);
            }

            $codigosFuentes = array_unique(array_merge(
                array_keys($recaudosPorFuente),
                array_keys($compromisosPorFuente)
            ));

            $arrEscenarios = [];

            foreach ($codigosFuentes as $codigo) {
                $recaudoActual = $recaudosPorFuente[$codigo] ?? 0;
                $compromisosActuales = $compromisosPorFuente[$codigo] ?? 0;

                $arrEscenarios[] = [
                    'codigo' => $codigo,
                    'recaudo_actual' => $recaudoActual,
                    'compromisos_actuales' => $compromisosActuales,
                    'balance_actual' => $recaudoActual - $compromisosActuales,
                    'reduccion_5' => ($recaudoActual * 0.95) - $compromisosActuales,
                    'reduccion_10' => ($recaudoActual * 0.90) - $compromisosActuales,
                    'reduccion_15' => ($recaudoActual * 0.85) - $compromisosActuales
                ];
            }

            return $arrEscenarios;
        }

        public function generarEscenariosAumentoRecaudo($arrRecaudosFuentes, $arrCompromisosFuentes){
            $recaudosPorFuente = [];

            foreach ($arrRecaudosFuentes as $recaudo) {
                $codigo = trim($recaudo['fuente']);

                if (
                    strpos($codigo, '1.2.4') !== 0 &&
                    $codigo != '1.2.1.0.00'
                ) {
                    continue;
                }

                if (!isset($recaudosPorFuente[$codigo])) {
                    $recaudosPorFuente[$codigo] = 0;
                }

                $recaudosPorFuente[$codigo] += (float) $recaudo['recaudo'];
            }

            $compromisosPorFuente = [];

            foreach ($arrCompromisosFuentes as $codigo => $meses) {
                $codigo = trim($codigo);

                if (strpos($codigo, '1.2.4') !== 0) {
                    continue;
                }

                $compromisosPorFuente[$codigo] = array_sum($meses);
            }

            $codigosFuentes = array_unique(array_merge(
                array_keys($recaudosPorFuente),
                array_keys($compromisosPorFuente)
            ));

            $arrEscenarios = [];

            foreach ($codigosFuentes as $codigo) {
                $recaudoActual = $recaudosPorFuente[$codigo] ?? 0;
                $compromisosActuales = $compromisosPorFuente[$codigo] ?? 0;

                $arrEscenarios[] = [
                    'codigo' => $codigo,
                    'recaudo_actual' => $recaudoActual,
                    'compromisos_actuales' => $compromisosActuales,
                    'balance_actual' => $recaudoActual - $compromisosActuales,
                    'aumento_5' => ($recaudoActual * 1.05) - $compromisosActuales,
                    'aumento_10' => ($recaudoActual * 1.10) - $compromisosActuales,
                    'aumento_15' => ($recaudoActual * 1.15) - $compromisosActuales
                ];
            }

            return $arrEscenarios;
        }

        public function generarIndicadorAnomalias($arrRegistrosGraficas, $vigencia = null){

            $anio = (string)($vigencia ?: date('Y'));
            $ultimoMesCompleto = $this->getUltimoMesCompletoParaVigencia($anio);

            if ($ultimoMesCompleto < 1) {
                return [];
            }

            $mesInicial = $anio . '-01';
            $mesFinal = sprintf('%s-%02d', $anio, $ultimoMesCompleto);

            if ($mesFinal < $mesInicial) {
                return [];
            }

            $tiposMovimientos = [
                'COMPROMISO' => 'Compromisos',
                'OBLIGACION' => 'Obligaciones',
                'EGRESO' => 'Pagos',
                'EGRESO_NOMINA' => 'Pagos'
            ];

            $datosAgrupados = [];

            foreach ($arrRegistrosGraficas as $registro) {

                $movimiento = strtoupper(trim($registro['movimiento']));

                if (!isset($tiposMovimientos[$movimiento])) {
                    continue;
                }

                $codigo = trim($registro['fuente']);
                $nombre = $registro['nombre_fuente'] ?? '';

                if (empty($codigo) || empty($registro['fecha'])) {
                    continue;
                }

                $mes = substr($registro['fecha'], 0, 7);

                if ($mes < $mesInicial || $mes > $mesFinal) {
                    continue;
                }

                $tipo = $tiposMovimientos[$movimiento];
                $clave = $codigo . '|' . $tipo;

                if (!isset($datosAgrupados[$clave])) {
                    $datosAgrupados[$clave] = [
                        'codigo' => $codigo,
                        'nombre' => $nombre,
                        'tipo' => $tipo,
                        'meses' => []
                    ];
                }

                if (!isset($datosAgrupados[$clave]['meses'][$mes])) {
                    $datosAgrupados[$clave]['meses'][$mes] = 0;
                }

                $datosAgrupados[$clave]['meses'][$mes] += (float) $registro['valor'];
            }

            $arrAnomalias = [];

            $fechaMes = new DateTime($anio . '-01-01');
            $fechaMesFinal = new DateTime($mesFinal . '-01');

            $listaMeses = [];

            while ($fechaMes <= $fechaMesFinal) {
                $listaMeses[] = $fechaMes->format('Y-m');
                $fechaMes->modify('first day of next month');
            }

            foreach ($datosAgrupados as $fuente) {

                $mesesConMovimiento = $fuente['meses'];

                if (count($mesesConMovimiento) < 5) {
                    continue;
                }

                $mesesCompletos = [];

                foreach ($listaMeses as $mes) {
                    $mesesCompletos[$mes] = $mesesConMovimiento[$mes] ?? 0;
                }

                foreach ($mesesConMovimiento as $mesEvaluado => $valorEvaluado) {

                    $valoresHistoricos = [];

                    foreach ($mesesCompletos as $mes => $valor) {

                        if ($mes !== $mesEvaluado) {
                            $valoresHistoricos[] = $valor;
                        }
                    }

                    $cantidad = count($valoresHistoricos);

                    if ($cantidad < 2) {
                        continue;
                    }

                    $promedio = array_sum($valoresHistoricos) / $cantidad;

                    $sumaCuadrados = 0;

                    foreach ($valoresHistoricos as $valor) {
                        $sumaCuadrados += pow($valor - $promedio, 2);
                    }

                    $desviacion = sqrt($sumaCuadrados / $cantidad);

                    if ($desviacion == 0) {
                        continue;
                    }

                    $zScore = ($valorEvaluado - $promedio) / $desviacion;
                    $zAbsoluto = abs($zScore);

                    if ($zAbsoluto >= 2.5) {

                        $fechaNombreMes = $mesEvaluado . '-01';

                        $arrMes = $this->cuentas->getMeses(
                            $fechaNombreMes,
                            date('Y-m-t', strtotime($fechaNombreMes))
                        );

                        if ($zAbsoluto >= 4) {
                            $clasificacion = 'Anomalía alta';
                        } elseif ($zAbsoluto >= 3) {
                            $clasificacion = 'Anomalía media';
                        } else {
                            $clasificacion = 'Anomalía baja';
                        }

                        $arrAnomalias[] = [
                            'codigo' => $fuente['codigo'],
                            'nombre' => $fuente['nombre'],
                            'tipo' => $fuente['tipo'],
                            'mes' => $mesEvaluado,
                            'nombre_mes' => $arrMes[0]['nombre'] . ' ' . substr($mesEvaluado, 0, 4),
                            'valor' => $valorEvaluado,
                            'promedio_historico' => $promedio,
                            'desviacion' => $desviacion,
                            'z_score' => round($zScore, 2),
                            'clasificacion' => $clasificacion
                        ];
                    }
                }
            }

            usort($arrAnomalias, function($a, $b) {
                return abs($b['z_score']) <=> abs($a['z_score']);
            });

            return $arrAnomalias;
        }

        public function generarPagosPendientes($arrRegistrosGraficas, $vigencia = null) {

            $anio = (string)($vigencia ?: date('Y'));
            $ultimoMesCompleto = $this->getUltimoMesCompletoParaVigencia($anio);

            if ($ultimoMesCompleto < 4) {
                return [];
            }

            $mesInicial = $anio . '-01';
            $mesFinal = sprintf('%s-%02d', $anio, $ultimoMesCompleto);

            if ($mesFinal < $mesInicial) {
                return [];
            }

            $obligaciones = [];
            $pagos = [];

            foreach ($arrRegistrosGraficas as $registro) {
                $movimiento = strtoupper(trim($registro['movimiento']));
                $fecha = $registro['fecha'] ?? '';

                if (empty($fecha)) continue;

                $mes = substr($fecha, 0, 7);

                if ($mes < $mesInicial || $mes > $mesFinal) continue;

                $valor = (float) $registro['valor'];

                if ($movimiento === 'OBLIGACION') {
                    $obligaciones[$mes] = ($obligaciones[$mes] ?? 0) + $valor;
                }

                if (in_array($movimiento, ['EGRESO', 'EGRESO_NOMINA'])) {
                    $pagos[$mes] = ($pagos[$mes] ?? 0) + $valor;
                }
            }

            $fechaMes = new DateTime($mesInicial . '-01');
            $fechaMesFinal = new DateTime($mesFinal . '-01');

            $meses = [];

            while ($fechaMes <= $fechaMesFinal) {
                $meses[] = $fechaMes->format('Y-m');
                $fechaMes->modify('first day of next month');
            }

            $datosObligaciones = [];
            $datosPagos = [];

            $totalObligaciones = 0;
            $totalPagos = 0;

            foreach ($meses as $indice => $mes) {
                $valorObligacion = $obligaciones[$mes] ?? 0;
                $valorPago = $pagos[$mes] ?? 0;

                $datosObligaciones[] = [
                    $indice + 1
                ];

                $datosPagos[] = [
                    $indice + 1
                ];

                $totalObligaciones += $valorObligacion;
                $totalPagos += $valorPago;
            }

            if (count(array_filter($obligaciones)) < 4 ||
                count(array_filter($pagos)) < 4) {
                return [];
            }

            $valoresObligaciones = [];
            $valoresPagos = [];

            foreach ($meses as $mes) {
                $valoresObligaciones[] = $obligaciones[$mes] ?? 0;
                $valoresPagos[] = $pagos[$mes] ?? 0;
            }

            $modeloObligaciones = new \Phpml\Regression\LeastSquares();
            $modeloObligaciones->train($datosObligaciones, $valoresObligaciones);

            $modeloPagos = new \Phpml\Regression\LeastSquares();
            $modeloPagos->train($datosPagos, $valoresPagos);

            $ultimoMes = (int) substr($mesFinal, 5, 2);

            $obligacionesProyectadas = 0;
            $pagosProyectados = 0;

            for ($mes = $ultimoMes + 1; $mes <= 12; $mes++) {
                $obligacionesProyectadas += max(
                    0,
                    $modeloObligaciones->predict([$mes])
                );

                $pagosProyectados += max(
                    0,
                    $modeloPagos->predict([$mes])
                );
            }

            $totalObligacionesProyectadas =
                $totalObligaciones + $obligacionesProyectadas;

            $totalPagosProyectados =
                $totalPagos + $pagosProyectados;

            $pendientePago =
                $totalObligacionesProyectadas - $totalPagosProyectados;

            return [
                'vigencia' => intval($anio),
                'obligaciones_actuales' => $totalObligaciones,
                'pagos_actuales' => $totalPagos,
                'obligaciones_proyectadas' => $obligacionesProyectadas,
                'pagos_proyectados' => $pagosProyectados,
                'total_obligaciones_proyectadas' => $totalObligacionesProyectadas,
                'total_pagos_proyectados' => $totalPagosProyectados,
                'pagos_pendientes' => $pendientePago
            ];
        }
       
        public function generarDisponibilidadProyectada($arrRegistrosGraficas, $vigencia = null){

            $anio = (string)($vigencia ?: date('Y'));
            $fuentes = [
                '1.2.1.0.00',
                '1.2.4.3.03'
            ];

            $ultimoMesCompleto = $this->getUltimoMesCompletoParaVigencia($anio);

            if ($ultimoMesCompleto < 1) {
                return [];
            }

            $mesFinal = sprintf('%s-%02d', $anio, $ultimoMesCompleto);

            $resumen = [
                'inicial' => 0,
                'adicion' => 0,
                'reduccion' => 0,
                'credito' => 0,
                'contracredito' => 0
            ];

            $disponibilidades = [];
            $liberadas = [];

            foreach ($arrRegistrosGraficas as $registro) {

                $fuente = trim($registro['fuente']);
                $movimiento = strtoupper(trim($registro['movimiento']));
                $fecha = $registro['fecha'] ?? '';

                if (!in_array($fuente, $fuentes)) continue;
                if (empty($fecha)) continue;

                $mes = substr($fecha, 0, 7);

                if ($mes > $mesFinal) continue;

                $valor = (float) $registro['valor'];

                if (isset($resumen[strtolower($movimiento)])) {
                    $resumen[strtolower($movimiento)] += $valor;
                }

                if ($movimiento === 'DISPONIBILIDAD') {
                    $disponibilidades[$mes] =
                        ($disponibilidades[$mes] ?? 0) + $valor;
                }

                if ($movimiento === 'DISPONIBILIDAD_LIBERADA') {
                    $liberadas[$mes] =
                        ($liberadas[$mes] ?? 0) + $valor;
                }
            }

            $definitivo =
                $resumen['inicial']
                + $resumen['adicion']
                - $resumen['reduccion']
                + $resumen['credito']
                - $resumen['contracredito'];

            $meses = [];
            $datosDisponibilidad = [];

            for ($mes = 1; $mes <= $ultimoMesCompleto; $mes++) {

                $fechaMes = sprintf('%s-%02d', $anio, $mes);

                $disponibilidad =
                    ($disponibilidades[$fechaMes] ?? 0)
                    - ($liberadas[$fechaMes] ?? 0);

                $meses[] = [$mes];
                $datosDisponibilidad[] = $disponibilidad;
            }

            $disponibilidadActual = array_sum($datosDisponibilidad);

            $disponibilidadProyectada = 0;
            $mesesPendientes = 12 - $ultimoMesCompleto;

            if ($mesesPendientes > 0 && count($datosDisponibilidad) >= 4) {

                $modelo = new \Phpml\Regression\LeastSquares();
                $modelo->train($meses, $datosDisponibilidad);

                for ($mes = $ultimoMesCompleto + 1; $mes <= 12; $mes++) {
                    $disponibilidadProyectada += max(
                        0,
                        $modelo->predict([$mes])
                    );
                }
            }

            $totalDisponibilidadProyectada =
                $disponibilidadActual + $disponibilidadProyectada;

            $saldoPorApropiarActual =
                $definitivo - $disponibilidadActual;

            $saldoPorApropiarProyectado =
                $definitivo - $totalDisponibilidadProyectada;

            return [
                'vigencia' => intval($anio),
                'definitivo' => $definitivo,
                'disponibilidad_actual' => $disponibilidadActual,
                'disponibilidad_proyectada' => $disponibilidadProyectada,
                'total_disponibilidad_proyectada' => $totalDisponibilidadProyectada,
                'saldo_por_apropiar_actual' => $saldoPorApropiarActual,
                'saldo_por_apropiar_proyectado' => $saldoPorApropiarProyectado
            ];
        }
        
        private function generarMesesCriticos($arrRegistrosGraficas, $vigencia = null){

            $anio = (string)($vigencia ?: date('Y'));
            $ultimoMesHistorico = $this->getUltimoMesCompletoParaVigencia($anio);

            if ($ultimoMesHistorico < 1) {
                return [];
            }

            $tiposMovimientos = [
                'COMPROMISO' => 'compromisos',
                'OBLIGACION' => 'obligaciones',
                'EGRESO' => 'pagos',
                'EGRESO_NOMINA' => 'pagos'
            ];

            $datosMensuales = [];

            foreach ($arrRegistrosGraficas as $registro) {

                $movimiento = strtoupper(trim($registro['movimiento']));

                if (!isset($tiposMovimientos[$movimiento])) {
                    continue;
                }

                if (empty($registro['fecha'])) {
                    continue;
                }

                $mes = substr($registro['fecha'], 0, 7);

                if ($mes < ($anio . '-01') || $mes > sprintf('%s-%02d', $anio, $ultimoMesHistorico)) {
                    continue;
                }

                $numeroMes = (int) substr($mes, 5, 2);
                $campo = $tiposMovimientos[$movimiento];

                $datosMensuales[$numeroMes][$campo] =
                    ($datosMensuales[$numeroMes][$campo] ?? 0)
                    + (float) $registro['valor'];
            }

            $campos = ['compromisos', 'obligaciones', 'pagos'];

            $datosHistoricos = [];

            foreach ($campos as $campo) {

                for ($mes = 1; $mes <= $ultimoMesHistorico; $mes++) {
                    $datosHistoricos[$campo][$mes] =
                        $datosMensuales[$mes][$campo] ?? 0;
                }
            }

            $proyecciones = [];

            if ($ultimoMesHistorico >= 4 && $ultimoMesHistorico < 12) {

                foreach ($campos as $campo) {

                    $muestras = [];
                    $valores = [];

                    for ($mes = 1; $mes <= $ultimoMesHistorico; $mes++) {
                        $muestras[] = [$mes];
                        $valores[] = $datosHistoricos[$campo][$mes];
                    }

                    $modelo = new \Phpml\Regression\LeastSquares();
                    $modelo->train($muestras, $valores);

                    for ($mes = $ultimoMesHistorico + 1; $mes <= 12; $mes++) {

                        $proyecciones[$campo][$mes] = max(
                            0,
                            $modelo->predict([$mes])
                        );
                    }
                }
            }

            $arrMesesCriticos = [];

            for ($mes = 1; $mes <= 12; $mes++) {

                $fechaNombreMes = sprintf('%s-%02d-01', $anio, $mes);

                $arrMes = $this->cuentas->getMeses(
                    $fechaNombreMes,
                    date('Y-m-t', strtotime($fechaNombreMes))
                );

                $esHistorico = $mes <= $ultimoMesHistorico;

                $arrMesesCriticos[] = [
                    'mes' => sprintf('%s-%02d', $anio, $mes),
                    'nombre_mes' => $arrMes[0]['nombre'] . ' ' . $anio,
                    'tipo' => $esHistorico ? 'Historico' : 'Proyectado',
                    'compromisos' => $esHistorico
                        ? $datosHistoricos['compromisos'][$mes]
                        : ($proyecciones['compromisos'][$mes] ?? 0),
                    'obligaciones' => $esHistorico
                        ? $datosHistoricos['obligaciones'][$mes]
                        : ($proyecciones['obligaciones'][$mes] ?? 0),
                    'pagos' => $esHistorico
                        ? $datosHistoricos['pagos'][$mes]
                        : ($proyecciones['pagos'][$mes] ?? 0)
                ];
            }

            return $arrMesesCriticos;
        }




        public function getReporte($arrFiltros){
            $this->cuentas->setArbolGastos();
            $this->cuentas->setArbolInversion();

            $arrFiltros['clasificadores'] = $this->cuentas->getClasificadores("det",$arrFiltros['clasificadores']);
            $basesPreparadas = $this->cuentas->basesPreparadas($arrFiltros);
            $arrMeses = $this->cuentas->getMeses($arrFiltros["fecha_inicial"],$arrFiltros["fecha_final"]);
            
            
            /*
             * Condiciones de búsqueda
             */
            $intVigenciaInicial = explode("-",$arrFiltros['fecha_inicial'])[0];
            $intVigenciaFinal = explode("-",$arrFiltros['fecha_final'])[0];
            $arrFiltros["fecha_inicial_formato"]=!empty($arrFiltros['fecha_inicial']) && ($legacyDate = date_create($arrFiltros['fecha_inicial'])) instanceof \DateTimeInterface ? date_format($legacyDate,"d/m/Y") : "";
            $arrFiltros["fecha_final_formato"]=!empty($arrFiltros['fecha_final']) && ($legacyDate = date_create($arrFiltros['fecha_final'])) instanceof \DateTimeInterface ? date_format($legacyDate,"d/m/Y") : "";
            $arrFiltros["vigencia_inicial"]=$intVigenciaInicial;
            $arrFiltros["vigencia_final"]=$intVigenciaFinal;

            /*
             * Consultas presupuestales
             */
            $arrGeneralBaseFuncionamiento = [];
            $arrGeneralBaseInversion = [];
            $arrGeneralBaseGastos = [];
            $arrBases = $basesPreparadas["bases"];
            $arrDependenciasLoop = $basesPreparadas["dependencias"];

            $arrDatosMensuales = [];
            $arrRegistrosGraficas=[];
            $arrRecaudosFuentes = [];
            foreach ($arrBases as &$base) {
                $con = $base['conexion'];
                $registrosBase = $this->generarGraficas($con, $arrFiltros);
                $arrRegistrosGraficas= array_merge ($arrRegistrosGraficas,$registrosBase);
                $recaudosBase = $this-> cuentas->getRecaudosPorFuente($con, $arrFiltros);
                $arrRecaudosFuentes = array_merge ($arrRecaudosFuentes,$recaudosBase);
                $arrGeneralDependenciaFuncionamiento = [];
                $arrGeneralDependenciaInversion = [];
                $arrGeneralDependenciaGastos = [];
                $arrSectores=[];
                $arrDependenciasBase = is_array($arrDependenciasLoop) ? array_filter($arrDependenciasLoop,fn($e) => $base['codigo'] == $e['unidad']) : [];
                foreach ($arrDependenciasBase as &$dependencia) {
                    $arrFiltros['dependencia'] = "'$dependencia[codigo]'";
                    $arrDetalle = $this->cuentas->filtrarCuentas($con,$arrFiltros);
                    $dependencia['funcionamiento'] = $this->cuentas->setCuentaGeneralDatos($arrDetalle,"funcionamiento");
                    $dependencia['inversion'] = $this->cuentas->setCuentaGeneralDatos($arrDetalle,"inversion");
                    $dependencia['gastos'] = $this->cuentas->setCuentaGeneralDatos([$dependencia['funcionamiento'],$dependencia['inversion']],"general");

                    foreach($arrDetalle as $item){

                        if (($item['tipo_inversion'] ?? '') == "sector" && ($item['longitud'] ?? 0) == 2) {

                            $codigo = $item['codigo'];
                            $arrSectores[$codigo] ??= [
                                "codigo" => $codigo,
                                "nombre" => $item['nombre'],
                                "definitivo" => 0,
                                "compromisos" => 0,
                                "obligacion" => 0,
                                "pagos" => 0
                            ];

                            $arrSectores[$codigo]['definitivo'] += $item['definitivo'];
                            $arrSectores[$codigo]['compromisos']+=$item['compromisos'];
                            $arrSectores[$codigo]['obligacion']+=$item['obligacion'];
                            $arrSectores[$codigo]['pagos']+=$item['pagos'];
                        }    

                    }
                    
                    $dependencia['detalle'] = $arrDetalle;
                    $arrGeneralDependenciaFuncionamiento[] = $dependencia['funcionamiento'];
                    $arrGeneralDependenciaInversion[] = $dependencia['inversion'];
                    $arrGeneralDependenciaGastos[] = $dependencia['gastos'];

                    foreach ($arrMeses as $meses) {
                        $filtrosMeses = $arrFiltros;
                        $filtrosMeses['fecha_inicial'] = $meses['fecha_inicial'];
                        $filtrosMeses['fecha_final'] = $meses['fecha_final'];

                        $arrDetalle = $this->cuentas->filtrarCuentas($con,$filtrosMeses);
                        $funcionamiento = $this->cuentas->setCuentaGeneralDatos($arrDetalle,"funcionamiento");
                        $inversion = $this->cuentas->setCuentaGeneralDatos($arrDetalle,"inversion");

                        $meses['gastos'] = $this->cuentas->setCuentaGeneralDatos([$funcionamiento, $inversion],"general");
                        $arrDatosMensuales[] = $meses;        
                    }

                }

                unset($base['usuario']);
                unset($base['base']);
                unset($base['conexion']);

                $base['funcionamiento'] = $this->cuentas->setCuentaGeneralDatos($arrGeneralDependenciaFuncionamiento,"general");
                $base['inversion'] = $this->cuentas->setCuentaGeneralDatos($arrGeneralDependenciaInversion,"general");
                $base['gastos'] = $this->cuentas->setCuentaGeneralDatos($arrGeneralDependenciaGastos,"general");
                $base['dependencias'] = $arrDependenciasBase;
                $base['sectores'] = array_values($arrSectores);

                $arrGeneralBaseFuncionamiento[] = $base['funcionamiento'];
                $arrGeneralBaseInversion[] = $base['inversion'];
                $arrGeneralBaseGastos[] = $base['gastos'];
            }

            $arrCompromisosFuentes = [];

            foreach ($arrRegistrosGraficas as $registro) {

                if (!in_array($registro['movimiento'], [
                    'COMPROMISO',
                    'COMPROMISO_LIBERADO'
                ])) {
                    continue;
                }

                if (empty($registro['fecha']) || empty($registro['fuente'])) {
                    continue;
                }

                $mes = date('Y-m', strtotime($registro['fecha']));
                $codigo = trim($registro['fuente']);

                if (!isset($arrCompromisosFuentes[$codigo])) {
                    $arrCompromisosFuentes[$codigo] = [];
                }

                if (!isset($arrCompromisosFuentes[$codigo][$mes])) {
                    $arrCompromisosFuentes[$codigo][$mes] = 0;
                }

                $valor = (float)$registro['valor'];

                if ($registro['movimiento'] == 'COMPROMISO') {
                    $arrCompromisosFuentes[$codigo][$mes] += $valor;
                } else {
                    $arrCompromisosFuentes[$codigo][$mes] -= $valor;
                }
            }
            

            $vigenciaReporte = $intVigenciaFinal;
            $datosGraficas = $this->cuentas->generarResumenGraficasGastos($arrRegistrosGraficas,$arrFiltros['fecha_inicial'], $arrFiltros['fecha_final']);
            $datosGraficas['predictivas'] = $this->generarGraficasPredictivas($arrRegistrosGraficas, $datosGraficas['datosFuente'], $vigenciaReporte);
            $datosGraficas['agotamiento'] = $this->generarFechaAgotamiento($arrRegistrosGraficas, $datosGraficas['datosFuente'], $vigenciaReporte);
            $arrDatosPredictivos = $this->generarDatosPredictivos($arrRecaudosFuentes, $arrCompromisosFuentes, $vigenciaReporte);
            $datosGraficas['indicador_traslado'] = $this->generarIndicadorTraslado($arrRegistrosGraficas, $vigenciaReporte);
            $arrPrediccionRetrasos = $this->generarPrediccionRetrasosPagos($arrRegistrosGraficas,  $datosGraficas['datosFuente'], $vigenciaReporte);
            $arrEscenariosRecaudo = $this->generarEscenariosReduccionRecaudo($arrRecaudosFuentes, $arrCompromisosFuentes);
            $arrEscenariosAumento = $this->generarEscenariosAumentoRecaudo($arrRecaudosFuentes, $arrCompromisosFuentes);
            $arrIndicadorAnomalias = $this->generarIndicadorAnomalias($arrRegistrosGraficas, $vigenciaReporte);
            $arrPagosPendientes = $this->generarPagosPendientes($arrRegistrosGraficas, $vigenciaReporte);
            $arrDisponibilidadProyectada = $this->generarDisponibilidadProyectada($arrRegistrosGraficas, $vigenciaReporte);
            $arrMesesCriticos = $this->generarMesesCriticos($arrRegistrosGraficas, $vigenciaReporte);
            
            return [
                "datos"=>$arrBases,
                "gastos"=>$this->cuentas->setCuentaGeneralDatos($arrGeneralBaseGastos,"general"),
                "funcionamiento"=>$this->cuentas->setCuentaGeneralDatos($arrGeneralBaseFuncionamiento,"general"),
                "inversion"=>$this->cuentas->setCuentaGeneralDatos($arrGeneralBaseInversion,"general"),
                "graficas"=>$datosGraficas, 
                "datos_predictivos" => $arrDatosPredictivos,
                "prediccion_retrasos_pagos" => $arrPrediccionRetrasos,
                'escenarios_reduccion_recaudo' => $arrEscenariosRecaudo,
                'escenarios_aumento_recaudo' => $arrEscenariosAumento,
                'indicador_anomalias' => $arrIndicadorAnomalias,
                "pagos_pendientes" => $arrPagosPendientes,
                "disponibilidad_proyectada" => $arrDisponibilidadProyectada,
                'meses_criticos' => $arrMesesCriticos
            ];
        }

        
        public function validarPresupuesto($definitivo,$disponibilidad,$compromiso,$obligacion,$egreso,$saldo){
            return $this->cuentas->validarPresupuesto($definitivo,$disponibilidad,$compromiso,$obligacion,$egreso,$saldo);
        }
    }
?>
