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
                    elseif($rowReduccionIngresos[3] == '')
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
                    elseif($rowReduccionGastos[3] == '')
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

			case 'actos':
			{
                $acuerdo = $_GET['acuerdo'];
                $codigos;
                $valores;

				$sqlActos = "SELECT numero_acuerdo,valorreduccion FROM ccpetacuerdos WHERE estado = 'S' AND valorreduccion > 0 AND id_acuerdo = $acuerdo ";
				$resActos = mysqli_query($linkbd,$sqlActos);
				$row = $resActos instanceof \mysqli_result ? mysqli_fetch_row($resActos) : null;

                $codigos = $row[0];
                $valores = $row[1];
				
				$out['codigos'] = $codigos;
                $out['valores'] = $valores;
			}break;

            case 'proyectosProductos':
            {
                $id = $_GET['id'];
                $unidadEjercutora = $_GET['ejecutora'];

                $sqlProyectosProductos = "SELECT sector,programa,subprograma,producto,indicador,valortotal FROM ccpproyectospresupuesto_productos WHERE codproyecto = $id AND estado = 'S'";
                $resProyectosProductos = mysqli_query($linkbd,$sqlProyectosProductos);
                $codigos = [];
                $nombres = [];
                while($rowProyectosProductos = $resProyectosProductos instanceof \mysqli_result ? mysqli_fetch_row($resProyectosProductos) : null)
                {
                    $sqlNombres = "SELECT S.nombre,P.nombre,P.nombre_subprograma,U.nombre,PR.producto,PR.indicador_producto FROM ccpetsectores S, ccpetprogramas P, pptouniejecu U, ccpetproductos PR WHERE S.codigo = $rowProyectosProductos[0] AND P.codigo = $rowProyectosProductos[1] AND P.codigo_subprograma = $rowProyectosProductos[2] AND U.id_cc = '$unidadEjercutora' AND PR.cod_producto = $rowProyectosProductos[3] AND PR.codigo_indicador = $rowProyectosProductos[4] ";
                    $resNombres = mysqli_query($linkbd,$sqlNombres);
                    while($rowNombres = $resNombres instanceof \mysqli_result ? mysqli_fetch_row($resNombres) : null)
                    {
                        array_push($nombres,$rowNombres);
                    }

                    array_push($codigos,$rowProyectosProductos);
                }

                $sqlPresupuesto = "SELECT rubro,medio_pago,valorcsf,valorssf,clasificacion,subclase,subproducto,id_fuente,indicador_producto FROM ccpproyectospresupuesto_presupuesto WHERE codproyecto = $id ";
                $presupuestoGasto = [];
                $nombresCCPET = [];
                $resPresupuesto = mysqli_query($linkbd,$sqlPresupuesto);
                while($rowPresupuesto = $resPresupuesto instanceof \mysqli_result ? mysqli_fetch_row($resPresupuesto) : null)
                {
                    $sqlCuentasCCPET = "SELECT nombre,tipo FROM cuentasccpet WHERE codigo = '$rowPresupuesto[0]' ";
                    $resCuentasCCPET = mysqli_query($linkbd,$sqlCuentasCCPET);
                    while($rowCuentasCCPET = $resCuentasCCPET instanceof \mysqli_result ? mysqli_fetch_row($resCuentasCCPET) : null)
                    {
                        array_push($rowPresupuesto, $rowCuentasCCPET[0]);
                        array_push($rowPresupuesto, $rowCuentasCCPET[1]);
                    }
                    
                    array_push($presupuestoGasto, $rowPresupuesto);
                }
                

                $out['presupuesto'] = $presupuestoGasto;
                $out['codigos'] = $codigos;
                $out['nombres'] = $nombres;


            }break;

            case 'cuentasGastos':
            {
                $id     = $_GET['id'];
                $codigo = $_GET['codigo'];
                $tipo   = $_GET['tipo'];
                $valor  = $_GET['valor'];
                $clasificacion = $_GET['clasificacion'];
                $vigencia = $_GET['vigencia'];

                switch($clasificacion)
                {
                    case '0':
                    {
                        //Sin clasificador CSF
                        if($tipo == 'CSF')
                        {
                            $sql = "SELECT id_fuente,indicador_producto,metas,politicas_publicas,vigencia_gasto FROM ccpproyectospresupuesto_presupuesto WHERE codproyecto = $id AND rubro = '$codigo' AND medio_pago = '$tipo' AND valorcsf = $valor ";
                            $res = mysqli_query($linkbd,$sql);
                            $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

                            $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$row[0]' ";
                            $resFuente = mysqli_query($linkbd,$sqlFuente);
                            $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;

                            if($rowFuente[0] == NULL)
                            {
                                $sqlFuente = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = '$row[0]' ";
                                $resFuente = mysqli_query($linkbd,$sqlFuente);
                                $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;
                            }

                            $out['codigoFuente'] = $row[0];
                            $out['nombreFuente'] = $rowFuente[0];

                            if($row[1] != '')
                            {
                                $sqlIndicador = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$row[1]' ";
                                $resIndicador = mysqli_query($linkbd,$sqlIndicador);
                                $rowIndicador = $resIndicador instanceof \mysqli_result ? mysqli_fetch_row($resIndicador) : null;    

                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = $rowIndicador[0];
                            }
                            else
                            {
                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = '';
                            }

                            if($row[2] != 0)
                            {
                                $sqlMeta = "SELECT meta_pdm FROM ccpet_metapdm WHERE id = $row[2] ";
                                $resMeta = mysqli_query($linkbd,$sqlMeta);
                                $rowMeta = $resMeta instanceof \mysqli_result ? mysqli_fetch_row($resMeta) : null;

                                $out['codigoMeta'] = $row[2];
                                $out['nombreMeta'] = $rowMeta[0];
                            }
                            else
                            {
                                $out['codigoMeta'] = '';
                                $out['nombreMeta'] = '';
                            }

                            if($row[3] != '')
                            {
                                $sqlPoliticaPublica = "SELECT nombre FROM ccpet_politicapublica WHERE codigo = '$row[3]' ";
                                $resPoliticaPublica = mysqli_query($linkbd,$sqlPoliticaPublica);
                                $rowPoliticaPublica = $resPoliticaPublica instanceof \mysqli_result ? mysqli_fetch_row($resPoliticaPublica) : null;

                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = $rowPoliticaPublica[0];
                            }
                            else
                            {
                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = '';
                            }

                            if($row[4] != '')
                            {
                                $sqlVigenciaGasto = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = '$row[4]' ";
                                $resVigenciaGasto = mysqli_query($linkbd,$sqlVigenciaGasto);
                                $rowVigenciaGasto = $resVigenciaGasto instanceof \mysqli_result ? mysqli_fetch_row($resVigenciaGasto) : null;

                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = $rowVigenciaGasto[0];
                            }
                            else
                            {
                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = '';
                            }
                            
                            $saldo = generaSaldoCcpet($codigo,$vigencia,$row[0],$tipo,'','',$row[1]);
                            $out['saldo'] = $saldo;
                            
                        }

                        //Sin clasificador SSF
                        
                        if($tipo == 'SSF')
                        {
                            $sql = "SELECT id_fuente,indicador_producto,metas,politicas_publicas,vigencia_gasto FROM ccpproyectospresupuesto_presupuesto WHERE codproyecto = $id AND rubro = '$codigo' AND medio_pago = '$tipo' AND valorssf = $valor ";
                            $res = mysqli_query($linkbd,$sql);
                            $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

                            $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$row[0]' ";
                            $resFuente = mysqli_query($linkbd,$sqlFuente);
                            $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;

                            if($rowFuente[0] == NULL)
                            {
                                $sqlFuente = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = '$row[0]' ";
                                $resFuente = mysqli_query($linkbd,$sqlFuente);
                                $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;
                            }

                            $out['codigoFuente'] = $row[0];
                            $out['nombreFuente'] = $rowFuente[0];

                            if($row[1] != '')
                            {
                                $sqlIndicador = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$row[1]' ";
                                $resIndicador = mysqli_query($linkbd,$sqlIndicador);
                                $rowIndicador = $resIndicador instanceof \mysqli_result ? mysqli_fetch_row($resIndicador) : null;    

                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = $rowIndicador[0];
                            }
                            else
                            {
                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = '';
                            }

                            if($row[2] != 0)
                            {
                                $sqlMeta = "SELECT meta_pdm FROM ccpet_metapdm WHERE id = $row[2] ";
                                $resMeta = mysqli_query($linkbd,$sqlMeta);
                                $rowMeta = $resMeta instanceof \mysqli_result ? mysqli_fetch_row($resMeta) : null;

                                $out['codigoMeta'] = $row[2];
                                $out['nombreMeta'] = $rowMeta[0];
                            }
                            else
                            {
                                $out['codigoMeta'] = '';
                                $out['nombreMeta'] = '';
                            }

                            if($row[3] != '')
                            {
                                $sqlPoliticaPublica = "SELECT nombre FROM ccpet_politicapublica WHERE codigo = '$row[3]' ";
                                $resPoliticaPublica = mysqli_query($linkbd,$sqlPoliticaPublica);
                                $rowPoliticaPublica = $resPoliticaPublica instanceof \mysqli_result ? mysqli_fetch_row($resPoliticaPublica) : null;

                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = $rowPoliticaPublica[0];
                            }
                            else
                            {
                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = '';
                            }

                            if($row[4] != '')
                            {
                                $sqlVigenciaGasto = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = '$row[4]' ";
                                $resVigenciaGasto = mysqli_query($linkbd,$sqlVigenciaGasto);
                                $rowVigenciaGasto = $resVigenciaGasto instanceof \mysqli_result ? mysqli_fetch_row($resVigenciaGasto) : null;

                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = $rowVigenciaGasto[0];
                            }
                            else
                            {
                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = '';
                            }

                            $saldo = generaSaldoCcpet($codigo,$vigencia,$row[0],$tipo,'','',$row[1]);
                            $out['saldo'] = $saldo;
                        }
                    }break;

                    case '1':
                    {
                        if($tipo == 'CSF')
                        {
                            $sql = "SELECT id_fuente,indicador_producto,metas,politicas_publicas,vigencia_gasto,identidad,nitentidad,codigocuin FROM ccpproyectospresupuesto_presupuesto WHERE codproyecto = $id AND rubro = '$codigo' AND medio_pago = '$tipo' AND valorcsf = $valor ";
                            $res = mysqli_query($linkbd,$sql);
                            $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

                            $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$row[0]' ";
                            $resFuente = mysqli_query($linkbd,$sqlFuente);
                            $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;

                            if($rowFuente[0] == NULL)
                            {
                                $sqlFuente = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = '$row[0]' ";
                                $resFuente = mysqli_query($linkbd,$sqlFuente);
                                $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;
                            }

                            $out['codigoFuente'] = $row[0];
                            $out['nombreFuente'] = $rowFuente[0];

                            if($row[1] != '')
                            {
                                $sqlIndicador = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$row[1]' ";
                                $resIndicador = mysqli_query($linkbd,$sqlIndicador);
                                $rowIndicador = $resIndicador instanceof \mysqli_result ? mysqli_fetch_row($resIndicador) : null;    

                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = $rowIndicador[0];
                            }
                            else
                            {
                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = '';
                            }

                            if($row[2] != 0)
                            {
                                $sqlMeta = "SELECT meta_pdm FROM ccpet_metapdm WHERE id = $row[2] ";
                                $resMeta = mysqli_query($linkbd,$sqlMeta);
                                $rowMeta = $resMeta instanceof \mysqli_result ? mysqli_fetch_row($resMeta) : null;

                                $out['codigoMeta'] = $row[2];
                                $out['nombreMeta'] = $rowMeta[0];
                            }
                            else
                            {
                                $out['codigoMeta'] = '';
                                $out['nombreMeta'] = '';
                            }

                            if($row[3] != '')
                            {
                                $sqlPoliticaPublica = "SELECT nombre FROM ccpet_politicapublica WHERE codigo = '$row[3]' ";
                                $resPoliticaPublica = mysqli_query($linkbd,$sqlPoliticaPublica);
                                $rowPoliticaPublica = $resPoliticaPublica instanceof \mysqli_result ? mysqli_fetch_row($resPoliticaPublica) : null;

                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = $rowPoliticaPublica[0];
                            }
                            else
                            {
                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = '';
                            }

                            if($row[4] != '')
                            {
                                $sqlVigenciaGasto = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = '$row[4]' ";
                                $resVigenciaGasto = mysqli_query($linkbd,$sqlVigenciaGasto);
                                $rowVigenciaGasto = $resVigenciaGasto instanceof \mysqli_result ? mysqli_fetch_row($resVigenciaGasto) : null;

                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = $rowVigenciaGasto[0];
                            }
                            else
                            {
                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = '';
                            }

                            $sqlCUIN = "SELECT nombre FROM ccpet_cuin WHERE codigo_cuin = '$row[7]' ";
                            $resCUIN = mysqli_query($linkbd,$sqlCUIN);
                            $rowCUIN = $resCUIN instanceof \mysqli_result ? mysqli_fetch_row($resCUIN) : null;

                            $out['idEntidad'] = $row[5];
                            $out['nit'] = $row[6];
                            $out['cuin'] = $row[7];
                            $out['nombreCuin'] = $rowCUIN[0];

                            $saldo = generaSaldoCcpet($codigo,$vigencia,$row[0],$tipo,'','',$row[1]);
                            $out['saldo'] = $saldo;
                        }

                        if($tipo == 'SSF')
                        {
                            $sql = "SELECT id_fuente,indicador_producto,metas,politicas_publicas,vigencia_gasto,identidad,nitentidad,codigocuin FROM ccpproyectospresupuesto_presupuesto WHERE codproyecto = $id AND rubro = '$codigo' AND medio_pago = '$tipo' AND valorssf = $valor ";
                            $res = mysqli_query($linkbd,$sql);
                            $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

                            $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$row[0]' ";
                            $resFuente = mysqli_query($linkbd,$sqlFuente);
                            $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;

                            if($rowFuente[0] == NULL)
                            {
                                $sqlFuente = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = '$row[0]' ";
                                $resFuente = mysqli_query($linkbd,$sqlFuente);
                                $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;
                            }

                            $out['codigoFuente'] = $row[0];
                            $out['nombreFuente'] = $rowFuente[0];

                            if($row[1] != '')
                            {
                                $sqlIndicador = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$row[1]' ";
                                $resIndicador = mysqli_query($linkbd,$sqlIndicador);
                                $rowIndicador = $resIndicador instanceof \mysqli_result ? mysqli_fetch_row($resIndicador) : null;    

                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = $rowIndicador[0];
                            }
                            else
                            {
                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = '';
                            }

                            if($row[2] != 0)
                            {
                                $sqlMeta = "SELECT meta_pdm FROM ccpet_metapdm WHERE id = $row[2] ";
                                $resMeta = mysqli_query($linkbd,$sqlMeta);
                                $rowMeta = $resMeta instanceof \mysqli_result ? mysqli_fetch_row($resMeta) : null;

                                $out['codigoMeta'] = $row[2];
                                $out['nombreMeta'] = $rowMeta[0];
                            }
                            else
                            {
                                $out['codigoMeta'] = '';
                                $out['nombreMeta'] = '';
                            }

                            if($row[3] != '')
                            {
                                $sqlPoliticaPublica = "SELECT nombre FROM ccpet_politicapublica WHERE codigo = '$row[3]' ";
                                $resPoliticaPublica = mysqli_query($linkbd,$sqlPoliticaPublica);
                                $rowPoliticaPublica = $resPoliticaPublica instanceof \mysqli_result ? mysqli_fetch_row($resPoliticaPublica) : null;

                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = $rowPoliticaPublica[0];
                            }
                            else
                            {
                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = '';
                            }

                            if($row[4] != '')
                            {
                                $sqlVigenciaGasto = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = '$row[4]' ";
                                $resVigenciaGasto = mysqli_query($linkbd,$sqlVigenciaGasto);
                                $rowVigenciaGasto = $resVigenciaGasto instanceof \mysqli_result ? mysqli_fetch_row($resVigenciaGasto) : null;

                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = $rowVigenciaGasto[0];
                            }
                            else
                            {
                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = '';
                            }

                            $sqlCUIN = "SELECT nombre FROM ccpet_cuin WHERE codigo_cuin = '$row[7]' ";
                            $resCUIN = mysqli_query($linkbd,$sqlCUIN);
                            $rowCUIN = $resCUIN instanceof \mysqli_result ? mysqli_fetch_row($resCUIN) : null;

                            $out['idEntidad'] = $row[5];
                            $out['nit'] = $row[6];
                            $out['cuin'] = $row[7];
                            $out['nombreCuin'] = $rowCUIN[0];

                            $saldo = generaSaldoCcpet($codigo,$vigencia,$row[0],$tipo,'','',$row[1]);
                            $out['saldo'] = $saldo;
                        }
                    }break;

                    case '2':
                    {
                        if($tipo == 'CSF')
                        {
                            $sql = "SELECT id_fuente,indicador_producto,metas,politicas_publicas,vigencia_gasto,seccion,divicion,grupo,clase,subclase,subproducto FROM ccpproyectospresupuesto_presupuesto WHERE codproyecto = $id AND rubro = '$codigo' AND medio_pago = '$tipo' AND valorcsf = $valor ";
                            $res = mysqli_query($linkbd,$sql);
                            $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

                            $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$row[0]' ";
                            $resFuente = mysqli_query($linkbd,$sqlFuente);
                            $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;

                            if($rowFuente[0] == NULL)
                            {
                                $sqlFuente = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = '$row[0]' ";
                                $resFuente = mysqli_query($linkbd,$sqlFuente);
                                $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;
                            }

                            $out['codigoFuente'] = $row[0];
                            $out['nombreFuente'] = $rowFuente[0];

                            if($row[1] != '')
                            {
                                $sqlIndicador = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$row[1]' ";
                                $resIndicador = mysqli_query($linkbd,$sqlIndicador);
                                $rowIndicador = $resIndicador instanceof \mysqli_result ? mysqli_fetch_row($resIndicador) : null;    

                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = $rowIndicador[0];
                            }
                            else
                            {
                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = '';
                            }

                            if($row[2] != 0)
                            {
                                $sqlMeta = "SELECT meta_pdm FROM ccpet_metapdm WHERE id = $row[2] ";
                                $resMeta = mysqli_query($linkbd,$sqlMeta);
                                $rowMeta = $resMeta instanceof \mysqli_result ? mysqli_fetch_row($resMeta) : null;

                                $out['codigoMeta'] = $row[2];
                                $out['nombreMeta'] = $rowMeta[0];
                            }
                            else
                            {
                                $out['codigoMeta'] = '';
                                $out['nombreMeta'] = '';
                            }

                            if($row[3] != '')
                            {
                                $sqlPoliticaPublica = "SELECT nombre FROM ccpet_politicapublica WHERE codigo = '$row[3]' ";
                                $resPoliticaPublica = mysqli_query($linkbd,$sqlPoliticaPublica);
                                $rowPoliticaPublica = $resPoliticaPublica instanceof \mysqli_result ? mysqli_fetch_row($resPoliticaPublica) : null;

                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = $rowPoliticaPublica[0];
                            }
                            else
                            {
                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = '';
                            }

                            if($row[4] != '')
                            {
                                $sqlVigenciaGasto = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = '$row[4]' ";
                                $resVigenciaGasto = mysqli_query($linkbd,$sqlVigenciaGasto);
                                $rowVigenciaGasto = $resVigenciaGasto instanceof \mysqli_result ? mysqli_fetch_row($resVigenciaGasto) : null;

                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = $rowVigenciaGasto[0];
                            }
                            else
                            {
                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = '';
                            }

                            $sqlSeccion = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[5]' ";
                            $resSeccion = mysqli_query($linkbd,$sqlSeccion);
                            $rowSeccion = $resSeccion instanceof \mysqli_result ? mysqli_fetch_row($resSeccion) : null;

                            $sqlDivision = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[6]' ";
                            $resDivision = mysqli_query($linkbd,$sqlDivision);
                            $rowDivision = $resDivision instanceof \mysqli_result ? mysqli_fetch_row($resDivision) : null;

                            $sqlGrupo = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[7]' ";
                            $resGrupo = mysqli_query($linkbd,$sqlGrupo);
                            $rowGrupo = $resGrupo instanceof \mysqli_result ? mysqli_fetch_row($resGrupo) : null;

                            $sqlClase = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[8]' ";
                            $resClase = mysqli_query($linkbd,$sqlClase);
                            $rowClase = $resClase instanceof \mysqli_result ? mysqli_fetch_row($resClase) : null;

                            $sqlSubclase = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[9]' ";
                            $resSubclase = mysqli_query($linkbd,$sqlSubclase);
                            $rowSubclase = $resSubclase instanceof \mysqli_result ? mysqli_fetch_row($resSubclase) : null;

                            $sqlSubproducto = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[10]' ";
                            $resSubproducto = mysqli_query($linkbd,$sqlSubproducto);
                            $rowSubproducto = $resSubproducto instanceof \mysqli_result ? mysqli_fetch_row($resSubproducto) : null;

                            $out['codigoSeccion'] = $row[5];
                            $out['nombreSeccion'] = $rowSeccion[0];
                            $out['codigoDivision'] = $row[6];
                            $out['nombreDivision'] = $rowDivision[0];
                            $out['codigoGrupo'] = $row[7];
                            $out['nombreGrupo'] = $rowGrupo[0];
                            $out['codigoClase'] = $row[8];
                            $out['nombreClase'] = $rowClase[0];
                            $out['codigoSubclase'] = $row[9];
                            $out['nombreSubclase'] = $rowSubclase[0];
                            $out['codigoSubproducto'] = $row[10];
                            $out['nombreSubproducto'] = $rowSubproducto[0];

                            $saldo = generaSaldoCcpet($codigo,$vigencia,$row[0],$tipo,'',$row[10],$row[1]);
                            $out['saldo'] = $saldo;
                        
                        }

                        if($tipo == 'SSF')
                        {
                            $sql = "SELECT id_fuente,indicador_producto,metas,politicas_publicas,vigencia_gasto,seccion,divicion,grupo,clase,subclase,subproducto FROM ccpproyectospresupuesto_presupuesto WHERE codproyecto = $id AND rubro = '$codigo' AND medio_pago = '$tipo' AND valorssf = $valor ";
                            $res = mysqli_query($linkbd,$sql);
                            $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

                            $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$row[0]' ";
                            $resFuente = mysqli_query($linkbd,$sqlFuente);
                            $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;

                            if($rowFuente[0] == NULL)
                            {
                                $sqlFuente = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = '$row[0]' ";
                                $resFuente = mysqli_query($linkbd,$sqlFuente);
                                $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;
                            }

                            $out['codigoFuente'] = $row[0];
                            $out['nombreFuente'] = $rowFuente[0];

                            if($row[1] != '')
                            {
                                $sqlIndicador = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$row[1]' ";
                                $resIndicador = mysqli_query($linkbd,$sqlIndicador);
                                $rowIndicador = $resIndicador instanceof \mysqli_result ? mysqli_fetch_row($resIndicador) : null;    

                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = $rowIndicador[0];
                            }
                            else
                            {
                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = '';
                            }

                            if($row[2] != 0)
                            {
                                $sqlMeta = "SELECT meta_pdm FROM ccpet_metapdm WHERE id = $row[2] ";
                                $resMeta = mysqli_query($linkbd,$sqlMeta);
                                $rowMeta = $resMeta instanceof \mysqli_result ? mysqli_fetch_row($resMeta) : null;

                                $out['codigoMeta'] = $row[2];
                                $out['nombreMeta'] = $rowMeta[0];
                            }
                            else
                            {
                                $out['codigoMeta'] = '';
                                $out['nombreMeta'] = '';
                            }

                            if($row[3] != '')
                            {
                                $sqlPoliticaPublica = "SELECT nombre FROM ccpet_politicapublica WHERE codigo = '$row[3]' ";
                                $resPoliticaPublica = mysqli_query($linkbd,$sqlPoliticaPublica);
                                $rowPoliticaPublica = $resPoliticaPublica instanceof \mysqli_result ? mysqli_fetch_row($resPoliticaPublica) : null;

                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = $rowPoliticaPublica[0];
                            }
                            else
                            {
                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = '';
                            }

                            if($row[4] != '')
                            {
                                $sqlVigenciaGasto = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = '$row[4]' ";
                                $resVigenciaGasto = mysqli_query($linkbd,$sqlVigenciaGasto);
                                $rowVigenciaGasto = $resVigenciaGasto instanceof \mysqli_result ? mysqli_fetch_row($resVigenciaGasto) : null;

                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = $rowVigenciaGasto[0];
                            }
                            else
                            {
                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = '';
                            }

                            $sqlSeccion = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[5]' ";
                            $resSeccion = mysqli_query($linkbd,$sqlSeccion);
                            $rowSeccion = $resSeccion instanceof \mysqli_result ? mysqli_fetch_row($resSeccion) : null;

                            $sqlDivision = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[6]' ";
                            $resDivision = mysqli_query($linkbd,$sqlDivision);
                            $rowDivision = $resDivision instanceof \mysqli_result ? mysqli_fetch_row($resDivision) : null;

                            $sqlGrupo = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[7]' ";
                            $resGrupo = mysqli_query($linkbd,$sqlGrupo);
                            $rowGrupo = $resGrupo instanceof \mysqli_result ? mysqli_fetch_row($resGrupo) : null;

                            $sqlClase = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[8]' ";
                            $resClase = mysqli_query($linkbd,$sqlClase);
                            $rowClase = $resClase instanceof \mysqli_result ? mysqli_fetch_row($resClase) : null;

                            $sqlSubclase = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[9]' ";
                            $resSubclase = mysqli_query($linkbd,$sqlSubclase);
                            $rowSubclase = $resSubclase instanceof \mysqli_result ? mysqli_fetch_row($resSubclase) : null;

                            $sqlSubproducto = "SELECT titulo FROM ccpetbienestransportables WHERE grupo = '$row[10]' ";
                            $resSubproducto = mysqli_query($linkbd,$sqlSubproducto);
                            $rowSubproducto = $resSubproducto instanceof \mysqli_result ? mysqli_fetch_row($resSubproducto) : null;

                            $out['codigoSeccion'] = $row[5];
                            $out['nombreSeccion'] = $rowSeccion[0];
                            $out['codigoDivision'] = $row[6];
                            $out['nombreDivision'] = $rowDivision[0];
                            $out['codigoGrupo'] = $row[7];
                            $out['nombreGrupo'] = $rowGrupo[0];
                            $out['codigoClase'] = $row[8];
                            $out['nombreClase'] = $rowClase[0];
                            $out['codigoSubclase'] = $row[9];
                            $out['nombreSubclase'] = $rowSubclase[0];
                            $out['codigoSubproducto'] = $row[10];
                            $out['nombreSubproducto'] = $rowSubproducto[0];

                            $saldo = generaSaldoCcpet($codigo,$vigencia,$row[0],$tipo,'',$row[10],$row[1]);
                            $out['saldo'] = $saldo;
                        }

                    }break;
                    
                    case '3':
                    {
                        if($tipo == 'CSF')
                        {
                            $sql = "SELECT id_fuente,indicador_producto,metas,politicas_publicas,vigencia_gasto,seccion,divicion,grupo,clase,subclase FROM ccpproyectospresupuesto_presupuesto WHERE codproyecto = $id AND rubro = '$codigo' AND medio_pago = '$tipo' AND valorcsf = $valor ";
                            $res = mysqli_query($linkbd,$sql);
                            $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

                            $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$row[0]' ";
                            $resFuente = mysqli_query($linkbd,$sqlFuente);
                            $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;

                            if($rowFuente[0] == NULL)
                            {
                                $sqlFuente = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = '$row[0]' ";
                                $resFuente = mysqli_query($linkbd,$sqlFuente);
                                $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;
                            }

                            $out['codigoFuente'] = $row[0];
                            $out['nombreFuente'] = $rowFuente[0];

                            if($row[1] != '')
                            {
                                $sqlIndicador = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$row[1]' ";
                                $resIndicador = mysqli_query($linkbd,$sqlIndicador);
                                $rowIndicador = $resIndicador instanceof \mysqli_result ? mysqli_fetch_row($resIndicador) : null;    

                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = $rowIndicador[0];
                            }
                            else
                            {
                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = '';
                            }

                            if($row[2] != 0)
                            {
                                $sqlMeta = "SELECT meta_pdm FROM ccpet_metapdm WHERE id = $row[2] ";
                                $resMeta = mysqli_query($linkbd,$sqlMeta);
                                $rowMeta = $resMeta instanceof \mysqli_result ? mysqli_fetch_row($resMeta) : null;

                                $out['codigoMeta'] = $row[2];
                                $out['nombreMeta'] = $rowMeta[0];
                            }
                            else
                            {
                                $out['codigoMeta'] = '';
                                $out['nombreMeta'] = '';
                            }

                            if($row[3] != '')
                            {
                                $sqlPoliticaPublica = "SELECT nombre FROM ccpet_politicapublica WHERE codigo = '$row[3]' ";
                                $resPoliticaPublica = mysqli_query($linkbd,$sqlPoliticaPublica);
                                $rowPoliticaPublica = $resPoliticaPublica instanceof \mysqli_result ? mysqli_fetch_row($resPoliticaPublica) : null;

                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = $rowPoliticaPublica[0];
                            }
                            else
                            {
                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = '';
                            }

                            if($row[4] != '')
                            {
                                $sqlVigenciaGasto = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = '$row[4]' ";
                                $resVigenciaGasto = mysqli_query($linkbd,$sqlVigenciaGasto);
                                $rowVigenciaGasto = $resVigenciaGasto instanceof \mysqli_result ? mysqli_fetch_row($resVigenciaGasto) : null;

                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = $rowVigenciaGasto[0];
                            }
                            else
                            {
                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = '';
                            }

                            $sqlSeccion = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[5]' ";
                            $resSeccion = mysqli_query($linkbd,$sqlSeccion);
                            $rowSeccion = $resSeccion instanceof \mysqli_result ? mysqli_fetch_row($resSeccion) : null;

                            $sqlDivision = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[6]' ";
                            $resDivision = mysqli_query($linkbd,$sqlDivision);
                            $rowDivision = $resDivision instanceof \mysqli_result ? mysqli_fetch_row($resDivision) : null;

                            $sqlGrupo = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[7]' ";
                            $resGrupo = mysqli_query($linkbd,$sqlGrupo);
                            $rowGrupo = $resGrupo instanceof \mysqli_result ? mysqli_fetch_row($resGrupo) : null;

                            $sqlClase = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[8]' ";
                            $resClase = mysqli_query($linkbd,$sqlClase);
                            $rowClase = $resClase instanceof \mysqli_result ? mysqli_fetch_row($resClase) : null;

                            $sqlSubclase = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[9]' ";
                            $resSubclase = mysqli_query($linkbd,$sqlSubclase);
                            $rowSubclase = $resSubclase instanceof \mysqli_result ? mysqli_fetch_row($resSubclase) : null;

                            $out['codigoSeccion'] = $row[5];
                            $out['nombreSeccion'] = $rowSeccion[0];
                            $out['codigoDivision'] = $row[6];
                            $out['nombreDivision'] = $rowDivision[0];
                            $out['codigoGrupo'] = $row[7];
                            $out['nombreGrupo'] = $rowGrupo[0];
                            $out['codigoClase'] = $row[8];
                            $out['nombreClase'] = $rowClase[0];
                            $out['codigoSubclase'] = $row[9];
                            $out['nombreSubclase'] = $rowSubclase[0];

                            $saldo = generaSaldoCcpet($codigo,$vigencia,$row[0],$tipo,$row[9],'',$row[1]);
                            $out['saldo'] = $saldo;
                            
                        }

                        if($tipo == 'SSF')
                        {
                            $sql = "SELECT id_fuente,indicador_producto,metas,politicas_publicas,vigencia_gasto,seccion,divicion,grupo,clase,subclase FROM ccpproyectospresupuesto_presupuesto WHERE codproyecto = $id AND rubro = '$codigo' AND medio_pago = '$tipo' AND valorssf = $valor ";
                            $res = mysqli_query($linkbd,$sql);
                            $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

                            $sqlFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$row[0]' ";
                            $resFuente = mysqli_query($linkbd,$sqlFuente);
                            $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;

                            if($rowFuente[0] == NULL)
                            {
                                $sqlFuente = "SELECT fuente_financiacion FROM ccpet_fuentes WHERE id_fuente = '$row[0]' ";
                                $resFuente = mysqli_query($linkbd,$sqlFuente);
                                $rowFuente = $resFuente instanceof \mysqli_result ? mysqli_fetch_row($resFuente) : null;
                            }

                            $out['codigoFuente'] = $row[0];
                            $out['nombreFuente'] = $rowFuente[0];

                            if($row[1] != '')
                            {
                                $sqlIndicador = "SELECT indicador_producto FROM ccpetproductos WHERE codigo_indicador = '$row[1]' ";
                                $resIndicador = mysqli_query($linkbd,$sqlIndicador);
                                $rowIndicador = $resIndicador instanceof \mysqli_result ? mysqli_fetch_row($resIndicador) : null;    

                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = $rowIndicador[0];
                            }
                            else
                            {
                                $out['codigoIndicador'] = $row[1];
                                $out['nombreIndicador'] = '';
                            }

                            if($row[2] != 0)
                            {
                                $sqlMeta = "SELECT meta_pdm FROM ccpet_metapdm WHERE id = $row[2] ";
                                $resMeta = mysqli_query($linkbd,$sqlMeta);
                                $rowMeta = $resMeta instanceof \mysqli_result ? mysqli_fetch_row($resMeta) : null;

                                $out['codigoMeta'] = $row[2];
                                $out['nombreMeta'] = $rowMeta[0];
                            }
                            else
                            {
                                $out['codigoMeta'] = '';
                                $out['nombreMeta'] = '';
                            }

                            if($row[3] != '')
                            {
                                $sqlPoliticaPublica = "SELECT nombre FROM ccpet_politicapublica WHERE codigo = '$row[3]' ";
                                $resPoliticaPublica = mysqli_query($linkbd,$sqlPoliticaPublica);
                                $rowPoliticaPublica = $resPoliticaPublica instanceof \mysqli_result ? mysqli_fetch_row($resPoliticaPublica) : null;

                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = $rowPoliticaPublica[0];
                            }
                            else
                            {
                                $out['codigoPoliticaPublica'] = $row[3];
                                $out['nombrePoliticaPublica'] = '';
                            }

                            if($row[4] != '')
                            {
                                $sqlVigenciaGasto = "SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = '$row[4]' ";
                                $resVigenciaGasto = mysqli_query($linkbd,$sqlVigenciaGasto);
                                $rowVigenciaGasto = $resVigenciaGasto instanceof \mysqli_result ? mysqli_fetch_row($resVigenciaGasto) : null;

                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = $rowVigenciaGasto[0];
                            }
                            else
                            {
                                $out['codigoVigenciaGasto'] = $row[4];
                                $out['nombreVigenciaGasto'] = '';
                            }

                            $sqlSeccion = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[5]' ";
                            $resSeccion = mysqli_query($linkbd,$sqlSeccion);
                            $rowSeccion = $resSeccion instanceof \mysqli_result ? mysqli_fetch_row($resSeccion) : null;

                            $sqlDivision = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[6]' ";
                            $resDivision = mysqli_query($linkbd,$sqlDivision);
                            $rowDivision = $resDivision instanceof \mysqli_result ? mysqli_fetch_row($resDivision) : null;

                            $sqlGrupo = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[7]' ";
                            $resGrupo = mysqli_query($linkbd,$sqlGrupo);
                            $rowGrupo = $resGrupo instanceof \mysqli_result ? mysqli_fetch_row($resGrupo) : null;

                            $sqlClase = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[8]' ";
                            $resClase = mysqli_query($linkbd,$sqlClase);
                            $rowClase = $resClase instanceof \mysqli_result ? mysqli_fetch_row($resClase) : null;

                            $sqlSubclase = "SELECT titulo FROM ccpetservicios WHERE grupo = '$row[9]' ";
                            $resSubclase = mysqli_query($linkbd,$sqlSubclase);
                            $rowSubclase = $resSubclase instanceof \mysqli_result ? mysqli_fetch_row($resSubclase) : null;

                            $out['codigoSeccion'] = $row[5];
                            $out['nombreSeccion'] = $rowSeccion[0];
                            $out['codigoDivision'] = $row[6];
                            $out['nombreDivision'] = $rowDivision[0];
                            $out['codigoGrupo'] = $row[7];
                            $out['nombreGrupo'] = $rowGrupo[0];
                            $out['codigoClase'] = $row[8];
                            $out['nombreClase'] = $rowClase[0];
                            $out['codigoSubclase'] = $row[9];
                            $out['nombreSubclase'] = $rowSubclase[0];

                            $saldo = generaSaldoCcpet($codigo,$vigencia,$row[0],$tipo,$row[9],'',$row[1]);
                            $out['saldo'] = $saldo;
                        }
                    }break;

                    
                }
                
            }

            case 'cuentasFuncionamiento':
            {
                $sql = "SELECT codigo,nombre,tipo FROM cuentasccpet WHERE codigo NOT LIKE '%2.3%' ";
                $res = mysqli_query($linkbd,$sql);
                $codigos = [];
                while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
                {
                    array_push($codigos, $row);
                }
                $out['codigos'] = $codigos;

            }break;

            case 'clasificadores':
            {
                $cuenta = $_GET['cuenta'];

                $sql="SELECT clasificadores FROM ccpetprogramarclasificadoresgastos WHERE cuenta like '$cuenta' ORDER BY clasificadores"; 
                $res=mysqli_query($linkbd,$sql);
                $row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
                $idclasificador = explode(",",$row[0]);
                $numidecla=count($idclasificador);
                if($numidecla > 0)
                {
                    $codigos = [];
                    for($x=0;$x < $numidecla;$x++)
                    {
                        if($idclasificador[$x]!='')
                        {
                            $sql2="SELECT id,nombre FROM ccpetclasificadores WHERE id='$idclasificador[$x]'";
                            $res2=mysqli_query($linkbd,$sql2);
                            $row2=$res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
                            array_push($codigos, $row2);
                        }
                    }
                    $out['cuentaclasifi'] = $codigos;
                }
            }break;

            case 'clasificadorbys':
            {
                $cuenta    = $_GET['cuenta'];
                $vigencia  = $_GET['vigencia'];
                $fuente    = $_GET['fuente'];
                $medioPago = $_GET['medioPago'];
                $servicio  = $_GET['subclase'];
                $producto  = $_GET['producto'];
                $saldo;

                //echo $cuenta.' '.$vigencia.' '.$fuente.' '.$medioPago.' '.$servicio.' '.$producto;

                if($producto != '')
                {
                    $saldo = generaSaldoCcpet($cuenta,$vigencia,$fuente,$medioPago,'',$producto,'');
                }
                if($producto == '')
                {
                    $saldo = generaSaldoCcpet($cuenta,$vigencia,$fuente,$medioPago,$servicio,'','');
                }
                if($producto == '' && $servicio == '')
                {
                    $saldo = generaSaldoCcpet($cuenta,$vigencia,$fuente,$medioPago,'','','');
                }

                $out['saldo'] = $saldo;
            }break;
		}
	}
	if(isset($_GET['tablas']))
	{
		$ntablas=$_GET['tablas'];
		switch ($ntablas)
		{
			case 'metas':
			{
				$sql="SELECT * FROM ccpet_metapdm ORDER BY id";
				$res=mysqli_query($linkbd,$sql);
				$codigos = [];
				while($row=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
				{
					array_push($codigos, $row);
				}
				$out['codigos'] = $codigos;
			}break;

            case 'proyectosexistentes':
                {
                    $sqlProyectos = "SELECT id,nombre,descripcion,valortotal,idunidadej,codigo,vigencia FROM ccpproyectospresupuesto WHERE estado = 'S' ORDER BY id ";
                    $resProyectos = mysqli_query($linkbd,$sqlProyectos);
                    $codigos = [];
    
                    while($rowProyectos = $resProyectos instanceof \mysqli_result ? mysqli_fetch_row($resProyectos) : null)
                    {
                        array_push($codigos,$rowProyectos);
                    }
    
                    $sqlProyectos = "SELECT id,nombre,descripcion,valortotal,idunidadej,codigo,vigencia FROM ccpetadicion_inversion WHERE estado = 'S' ORDER BY id ";
                    $resProyectos = mysqli_query($linkbd,$sqlProyectos);
                    while($rowProyectos = $resProyectos instanceof \mysqli_result ? mysqli_fetch_row($resProyectos) : null)
                    {
                        array_push($codigos,$rowProyectos);
                    }
    
                    $out['codigos'] = $codigos;
                }break;
            case 'guardar':
            {

                $acuerdo = $_POST['acuerdo'];
                $finalizar = $_POST['finalizarBandera'];

                $sql = "DELETE FROM ccpetreduccion WHERE acuerdo = $acuerdo";
				mysqli_query($linkbd,$sql);

                for($x = 0; $x < count((array) $_POST['gastos']); $x++){
        
                    $gastos = explode(",", $_POST['gastos'][$x]);
        
                    $sql = "INSERT INTO ccpetreduccion(acuerdo,rubro,fuente,vigencia_gasto,politica_publica,id_metas,indicador_producto,medio_pago,clasificacion,clasificador,cod_proyecto,bpin,vigencia,valor) VALUES ('$gastos[0]','$gastos[1]','$gastos[2]','$gastos[3]','$gastos[4]','$gastos[5]','$gastos[6]','$gastos[7]','$gastos[8]','$gastos[9]','$gastos[10]','$gastos[11]','$gastos[12]','$gastos[13]') ";
                    
                    mysqli_query($linkbd, $sql);
                    $out['insertaBien'] = true;
                }
                
                //Guarda Debito
                for($x = 0; $x < count((array) $_POST['ingresos']); $x++){
        
                    $ingresos = explode(",", $_POST['ingresos'][$x]);
        
                    $sql = "INSERT INTO ccpetreduccion(acuerdo,rubro,fuente,vigencia_gasto,politica_publica,id_metas,indicador_producto,medio_pago,clasificacion,clasificador,cod_proyecto,bpin,vigencia,valor) VALUES ('$ingresos[0]','$ingresos[1]','$ingresos[2]','$ingresos[3]','$ingresos[4]','$ingresos[5]','$ingresos[6]','$ingresos[7]','$ingresos[8]','$ingresos[9]','$ingresos[10]','$ingresos[11]','$ingresos[12]','$ingresos[13]')";
                    //echo $sql;
                    mysqli_query($linkbd, $sql);
        
                    $out['insertaBien'] = true;
        
                }

                if($finalizar == "true")
                {
                    $sql = "UPDATE ccpetacuerdos SET estado = 'F' WHERE id_acuerdo = $acuerdo ";
                    mysqli_query($linkbd,$sql);   
                }
            }
		}
	}

	header("Content-type: application/json");
	echo json_encode($out);
	die();
?>