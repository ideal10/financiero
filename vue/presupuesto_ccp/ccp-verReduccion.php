<?php
require_once __DIR__.'/../../vendor/autoload.php';
App\Http\LoginRequired::check();
	require '../../comun.inc';
    require '../../validaciones.inc';
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$out = ['error' => false];

	$action="show";

	if(isset($_GET['buscar']))
	{
		$buscar=$_GET['buscar'];
		switch ($buscar)
		{			
            case 'llenado':
            {
                //Llenado de ingresos
                //var_dump($_GET);
                $acuerdo =$_GET['acuerdo'];

                $ingresosCodigos = [];
                $nombreRubro = [];
                $nombreFuente = [];
                $nombreVigenciaGasto = [];
                $nombrePoliticaPublica = [];
                $nombreClasificador = [];

                $sqlReduccionIngresos = "SELECT acuerdo,rubro,fuente,vigencia_gasto,politica_publica,id_metas,indicador_producto,medio_pago,clasificacion,clasificador,cod_proyecto,bpin,vigencia,valor FROM ccpetreduccion WHERE acuerdo = $acuerdo AND rubro LIKE '1%' ORDER BY id ";
                $resReduccionIngresos = mysqli_query($linkbd,$sqlReduccionIngresos);

                while($rowReduccionIngresos = $resReduccionIngresos instanceof \mysqli_result ? mysqli_fetch_row($resReduccionIngresos) : null)
                {
                    $sqlRubroIngresos = "SELECT nombre FROM cuentasingresosccpet WHERE codigo = '$rowReduccionIngresos[1]' GROUP BY nombre ";
                    $resRubroIngresos = mysqli_query($linkbd,$sqlRubroIngresos);
                    $rowRubroIngresos = $resRubroIngresos instanceof \mysqli_result ? mysqli_fetch_row($resRubroIngresos) : null;

                    array_push($nombreRubro, $rowRubroIngresos);

                    $sqlFuente = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = $rowReduccionIngresos[2] ";
                    $resFuente = mysqli_query($linkbd,$sqlFuente);
                    $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;

                    if($rowFuente[0] == null)
                    {
                        $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$rowReduccionIngresos[2]' ";
                        $resFuente = mysqli_query($linkbd,$sqlFuente);
                        $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;
                    }

                    array_push($nombreFuente,$rowFuente);

                    if($rowReduccionIngresos[3] != '')
                    {
                        $sqlVigenciaGasto = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = $rowReduccionIngresos[3] ";
                        $resVigenciaGasto = mysqli_query($linkbd,$sqlVigenciaGasto);
                        $rowVigenciaGasto = $resVigenciaGasto instanceof \mysqli_result ? mysqli_fetch_row($resVigenciaGasto) : null;
                    }
                    else
                    {
                        $rowVigenciaGasto = '';
                    }

                    array_push($nombreVigenciaGasto, $rowVigenciaGasto);

                    if($rowReduccionIngresos[4] != '')
                    {
                        $sqlPoliticaPublica = "SELECT nombre FROM ccpet_politicapublica WHERE codigo = $rowReduccionIngresos[4] ";
                        $resPoliticaPublica = mysqli_query($linkbd,$sqlPoliticaPublica);
                        $rowPoliticaPublica = $resPoliticaPublica instanceof \mysqli_result ? mysqli_fetch_row($resPoliticaPublica) : null;
                    }
                    else
                    {
                        $rowPoliticaPublica = '';
                    }

                    array_push($nombrePoliticaPublica,$rowPoliticaPublica);

                    switch($rowReduccionIngresos[8])
                    {
                        case 1:
                            $sqlClasificador = "SELECT nombre FROM ccpet_cuin WHERE codigo_cuin = $rowReduccionIngresos[9] ";
                            $resClasificador = mysqli_query($linkbd,$sqlClasificador);
                            $rowClasificador = $resClasificador instanceof \mysqli_result ? mysqli_fetch_row($resClasificador) : null;
                        break;

                        case 2:
                            $sqlClasificador = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = $rowReduccionIngresos[9] ";
                            $resClasificador = mysqli_query($linkbd,$sqlClasificador);
                            $rowClasificador = $resClasificador instanceof \mysqli_result ? mysqli_fetch_row($resClasificador) : null;
                        break;

                        case 3:
                            $sqlClasificador = "SELECT titulo FROM ccpetservicios WHERE grupo = $rowReduccionIngresos[9]";
                            $resClasificador = mysqli_query($linkbd,$sqlClasificador);
                            $rowClasificador = $resClasificador instanceof \mysqli_result ? mysqli_fetch_row($resClasificador) : null;
                        break;

                        case 0:
                            $rowClasificador = '';
                        break;
                    }
                    array_push($nombreClasificador,$rowClasificador);

                    array_push($ingresosCodigos,$rowReduccionIngresos);
                }
                $out['ingresosCodigosIngresos'] = $ingresosCodigos;
                $out['nombreRubroIngresos'] = $nombreRubro;
                $out['nombreFuenteIngresos'] = $nombreFuente;
                $out['nombrevigenciaIngresos'] = $nombreVigenciaGasto;
                $out['nombrePoliticaIngresos'] = $nombrePoliticaPublica;
                $out['nombreClasificadorIngresos'] = $nombreClasificador;


                //Llenado de Gastos

                $gastosCodigos = [];
                $nombreRubro = [];
                $nombreFuente = [];
                $nombreVigencia = [];
                $nombrePolitica = [];
                $nombreMeta = [];
                $nombreClasificador = [];
                
                $sqlReduccionGastos = "SELECT acuerdo,rubro,fuente,vigencia_gasto,politica_publica,id_metas,indicador_producto,medio_pago,clasificacion,clasificador,cod_proyecto,bpin,vigencia,valor FROM ccpetreduccion WHERE acuerdo = $acuerdo AND rubro LIKE '2%' ORDER BY id ";
                $resReduccionGastos = mysqli_query($linkbd, $sqlReduccionGastos);
                while($rowReduccionGastos = $resReduccionGastos instanceof \mysqli_result ? mysqli_fetch_row($resReduccionGastos) : null)
                {
                    $sqlRubroGastos = "SELECT nombre FROM cuentasccpet WHERE codigo = '$rowReduccionGastos[1]' GROUP BY nombre ";
                    $resRubroGastos = mysqli_query($linkbd,$sqlRubroGastos);
                    $rowRubroGastos = $resRubroGastos instanceof \mysqli_result ? mysqli_fetch_row($resRubroGastos) : null;

                    array_push($nombreRubro,$rowRubroGastos);

                    $sqlFuente = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = $rowReduccionGastos[2] ";
                    $resFuente = mysqli_query($linkbd,$sqlFuente);
                    $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;

                    if($rowFuente[0] == null)
                    {
                        $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$rowReduccionGastos[2]' ";
                        $resFuente = mysqli_query($linkbd,$sqlFuente);
                        $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;
                    }

                    array_push($nombreFuente,$rowFuente);

                    if($rowReduccionGastos[3] != '')
                    {
                        $sqlVigenciaGastos = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = $rowReduccionGastos[3] ";
                        $resVigenciaGastos = mysqli_query($linkbd,$sqlVigenciaGastos);
                        $rowVigenciaGastos = $resVigenciaGastos instanceof \mysqli_result ? mysqli_fetch_row($resVigenciaGastos) : null;
                    }
                    else
                    {
                        $rowVigenciaGastos = '';
                    }

                    array_push($nombreVigencia,$rowVigenciaGastos);

                    if($rowReduccionGastos[4] != '')
                    {
                        $sqlPoliticaPublica = "SELECT nombre FROM ccpet_politicapublica WHERE codigo = $rowReduccionGastos[4] ";
                        $resPoliticaPublica = mysqli_query($linkbd,$sqlPoliticaPublica);
                        $rowPoliticaPublica = $resPoliticaPublica instanceof \mysqli_result ? mysqli_fetch_row($resPoliticaPublica) : null;
                    }
                    elseif($rowReduccionGastos[4] == '')
                    {
                        $rowPoliticaPublica = '';
                    }
                    
                    array_push($nombrePolitica,$rowPoliticaPublica);

                    if($rowReduccionGastos[5] != 0)
                    {
                        $sqlMetas = "SELECT meta_pdm FROM ccpet_metapdm WHERE id = $rowReduccionGastos[5] ";
                        $resMetas = mysqli_query($linkbd,$sqlMetas);
                        $rowMetas = $resMetas instanceof \mysqli_result ? mysqli_fetch_row($resMetas) : null;
                    }
                    elseif($rowReduccionGastos[5] == 0)
                    {
                        $rowMetas = '';
                    }

                    array_push($nombreMeta,$rowMetas);

                    switch($rowReduccionGastos[8])
                    {
                        case 1:
                            $sqlClasificador = "SELECT nombre FROM ccpet_cuin WHERE codigo_cuin = $rowReduccionGastos[9] ";
                            $resClasificador = mysqli_query($linkbd,$sqlClasificador);
                            $rowClasificador = $resClasificador instanceof \mysqli_result ? mysqli_fetch_row($resClasificador) : null;
                        break;

                        case 2:
                            $sqlClasificador = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = $rowReduccionGastos[9] ";
                            $resClasificador = mysqli_query($linkbd,$sqlClasificador);
                            $rowClasificador = $resClasificador instanceof \mysqli_result ? mysqli_fetch_row($resClasificador) : null;
                        break;

                        case 3:
                            $sqlClasificador = "SELECT titulo FROM ccpetservicios WHERE grupo = $rowReduccionGastos[9]";
                            $resClasificador = mysqli_query($linkbd,$sqlClasificador);
                            $rowClasificador = $resClasificador instanceof \mysqli_result ? mysqli_fetch_row($resClasificador) : null;
                        break;

                        case 0:
                            $rowClasificador = '';
                        break;
                    }

                    array_push($nombreClasificador,$rowClasificador);

                    array_push($gastosCodigos,$rowReduccionGastos);
                }

                $out['gastosCodigosGastos'] = $gastosCodigos;
                $out['nombreRubroGastos'] = $nombreRubro;
                $out['nombreFuenteGastos'] = $nombreFuente;
                $out['nombrevigenciaGastos'] = $nombreVigencia;
                $out['nombrePoliticaGastos'] = $nombrePolitica;
                $out['nombreMetasGastos'] = $nombreMeta;
                $out['nombreClasificadorGastos'] = $nombreClasificador;

            }break;
        }
    }

	header("Content-type: application/json");
	echo json_encode($out);
	die();
?>