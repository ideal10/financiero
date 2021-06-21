<?php
	require '../../comun.inc';
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$out = array('error' => false);

	$action="show";

	if(isset($_GET['buscar']))
	{
		$buscar=$_GET['buscar'];
		switch ($buscar)
		{			
			case 'actos':
			{
				$sqlActos = "SELECT consecutivo,numero_acuerdo FROM ccpetacuerdos WHERE estado = 'S' AND valorreduccion > 0 ";
				$resActos = mysqli_query($linkbd,$sqlActos);
				$codigos = array();
				while($row = mysqli_fetch_row($resActos))
				{
					array_push($codigos, $row);
				}
				$out['codigos'] = $codigos;
			}break;

            case 'proyectosProductos':
                {
                    $id = $_GET['id'];
                    $unidadEjercutora = $_GET['ejecutora'];
    
                    $sqlProyectosProductos = "SELECT sector,programa,subprograma,producto,indicador,valortotal FROM ccpproyectospresupuesto_productos WHERE codproyecto = $id AND estado = 'S'";
                    $resProyectosProductos = mysqli_query($linkbd,$sqlProyectosProductos);
                    $codigos = array();
                    $nombres = array();
                    while($rowProyectosProductos = mysqli_fetch_row($resProyectosProductos))
                    {
                        $sqlNombres = "SELECT S.nombre,P.nombre,P.nombre_subprograma,U.nombre,PR.producto,PR.indicador_producto FROM ccpetsectores S, ccpetprogramas P, pptouniejecu U, ccpetproductos PR WHERE S.codigo = $rowProyectosProductos[0] AND P.codigo = $rowProyectosProductos[1] AND P.codigo_subprograma = $rowProyectosProductos[2] AND U.id_cc = '$unidadEjercutora' AND PR.cod_producto = $rowProyectosProductos[3] AND PR.codigo_indicador = $rowProyectosProductos[4] ";
                        $resNombres = mysqli_query($linkbd,$sqlNombres);
                        while($rowNombres = mysqli_fetch_row($resNombres))
                        {
                            array_push($nombres,$rowNombres);
                        }
    
                        array_push($codigos,$rowProyectosProductos);
                    }
    
                    $sqlPresupuesto = "SELECT T1.id_fuente,T1.metas,T1.rubro,T1.indicador_producto,T1.politicas_publicas,T1.vigencia_gasto,T1.medio_pago,T1.clasificacion,T1.valorcsf,T1.valorssf,T3.meta_pdm,T4.nombre,T5.indicador_producto FROM ccpproyectospresupuesto_presupuesto AS T1 INNER JOIN ccpet_metapdm AS T3 ON T1.metas = T3.id INNER JOIN cuentasccpet AS T4 ON T1.rubro = T4.codigo INNER JOIN ccpetproductos AS T5 ON T1.indicador_producto = T5.codigo_indicador WHERE T1.codproyecto = $id ";
                    $presupuestoGasto = array();
                    $resPresupuesto = mysqli_query($linkbd,$sqlPresupuesto);
                    while($rowPresupuesto = mysqli_fetch_row($resPresupuesto))
                    {

                        $sql = "SELECT T1.nombre,T2.nombre FROM ccpet_politicapublica T1, ccpet_vigenciadelgasto T2 WHERE T1.politicas_publicas = $rowPresupuesto[4]  AND T1.vigencia_gasto = $rowPresupuesto  ";

                        //array_push($presupuestoGasto,$rowPresupuesto);
                    }

                    // if ($presupuestoGasto[0] == NULL) 
                    // {
                    //     $sqlAdicion = "SELECT T1.id_fuente,T1.metas,T1.rubro,T1.indicador_producto,T1.politicas_publicas,T1.vigencia_gasto,T1.medio_pago,T1.clasificacion,T1.valorcsf,T1.valorssf,T3.meta_pdm,T4.nombre,T5.indicador_producto,T6.nombre,T7.nombre FROM ccpetadicion_inversion_detalles AS T1 INNER JOIN ccpet_metapdm AS T3 ON T1.metas = T3.id INNER JOIN cuentasccpet AS T4 ON T1.rubro = T4.codigo INNER JOIN ccpetproductos AS T5 ON T1.indicador_producto = T5.codigo_indicador INNER JOIN ccpet_politicapublica AS T6 INNER JOIN ccpet_vigenciadelgasto AS T7 WHERE T1.codproyecto = $id ";
                    //     $resAdicion = mysqli_query($linkbd,$sqlAdicion);
                    //     while($rowAdicion = mysqli_fetch_row($resAdicion))
                    //     {
                    //         array_push($presupuestoGasto,$rowAdicion);        
                    //     }

                    //     $out['presupuesto'] = $presupuestoGasto;
                    // }
                    
                        $out['presupuesto'] = $presupuestoGasto;
                    

                    $out['codigos'] = $codigos;
                    $out['nombres'] = $nombres;
    
    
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
				$codigos = array();
				while($row=mysqli_fetch_row($res))
				{
					array_push($codigos, $row);
				}
				$out['codigos'] = $codigos;
			}break;

            case 'proyectosexistentes':
                {
                    $sqlProyectos = "SELECT id,nombre,descripcion,valortotal,idunidadej,codigo,vigencia FROM ccpproyectospresupuesto WHERE estado = 'S' ORDER BY id ";
                    $resProyectos = mysqli_query($linkbd,$sqlProyectos);
                    $codigos = array();
    
                    while($rowProyectos = mysqli_fetch_row($resProyectos))
                    {
                        array_push($codigos,$rowProyectos);
                    }
    
                    $sqlProyectos = "SELECT id,nombre,descripcion,valortotal,idunidadej,codigo,vigencia FROM ccpetadicion_inversion WHERE estado = 'S' ORDER BY id ";
                    $resProyectos = mysqli_query($linkbd,$sqlProyectos);
                    while($rowProyectos = mysqli_fetch_row($resProyectos))
                    {
                        array_push($codigos,$rowProyectos);
                    }
    
                    $out['codigos'] = $codigos;
                }break;
		}
	}

	header("Content-type: application/json");
	echo json_encode($out);
	die();
?>