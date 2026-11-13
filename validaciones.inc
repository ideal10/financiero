<?php
//**validacion signos cuentas ccontables chip
function cuenta_colocar_signo($cuenta){
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlr="Select naturaleza from cuentasnicsp where cuenta='$cuenta'";
	$res=mysqli_query($linkbd, $sqlr);
	while($r=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
		$inicial=substr($cuenta,0,1);	
		$nat=$r[0];
		//**** reglas de validaciones
		//cuentas 1 8 9
		if($inicial=='1' || $inicial=='5' || $inicial=='6' || $inicial=='7'){		
			if(0==strcmp($nat,"DEBITO")){$signo=1;}
			if(0==strcmp($nat,"CREDITO")){$signo=-1;}
		}
		//cuentas 2 3 4	 
		if($inicial=='2' || $inicial=='3' || $inicial=='4')	{
			if(0==strcmp($nat,"DEBITO")){$signo=-1;}
			if(0==strcmp($nat,"CREDITO")){$signo=1;}
		}	 
		//cuentas  5 6 7
		if($inicial=='8' || $inicial=='9'){
			if(0==strcmp($nat,"DEBITO")){$signo=1;}
			if(0==strcmp($nat,"CREDITO")){$signo=-1;}
		}
	}
	return $signo;
}
function saldoTabla($numCuenta,$vigenciai,$vigenciaf){
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$queryPresupuesto="SELECT saldos FROM pptocuentaspptoinicial WHERE cuenta='$numCuenta' AND (vigencia=$vigenciai OR vigenciaf=$vigenciaf)";
	$result=mysqli_query($linkbd,$queryPresupuesto);
	$row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;
	return $row[0];

}
function generaSaldoCDPxcuenta($id_compro,$cuenta,$vigencia){
	$fechaf=$vigencia."-01-01";
	$fechaf2=$vigencia."-12-31";
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	$query1="SELECT C.consvigencia,SUM(D.valor),(SELECT SUM(RD.valor) FROM pptorp R,pptorp_detalle RD where R.idcdp=$id_compro AND R.vigencia=$vigencia AND R.tipo_mov='201'  AND RD.consvigencia=R.consvigencia AND RD.tipo_mov='201' AND RD.cuenta='$cuenta' AND RD.vigencia=$vigencia AND R.fecha BETWEEN '$fechaf' AND '$fechaf2') FROM pptocdp C, pptocdp_detalle D WHERE C.consvigencia=$id_compro AND D.vigencia=$vigencia AND D.tipo_mov='201' AND D.consvigencia=C.consvigencia AND C.tipo_mov='201' AND C.vigencia=$vigencia AND NOT(D.estado='N') AND D.valor>0 AND D.cuenta='$cuenta' AND C.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY C.consvigencia";
	$result=mysqli_query($linkbd,$query1);			
	$row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

	$entact=$row[1];
	$entsig=$row[2];
	$query2="SELECT SUM(RD.valor) FROM pptorp R,pptorp_detalle RD where R.idcdp=$id_compro AND R.vigencia=$vigencia AND (R.tipo_mov='401' OR R.tipo_mov='402')  AND RD.consvigencia=R.consvigencia AND (RD.tipo_mov='401' OR RD.tipo_mov='402') AND RD.vigencia=$vigencia AND RD.cuenta='$cuenta' AND R.fecha BETWEEN '$fechaf' AND '$fechaf2'";
	$result=mysqli_query($linkbd,$query2);
	$valorReversado=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

	$querySaldo="SELECT SUM(D.valor) FROM pptocdp C, pptocdp_detalle D WHERE C.consvigencia=$id_compro AND D.vigencia=$vigencia AND ( D.tipo_mov='401' OR D.tipo_mov='402') AND D.consvigencia=C.consvigencia AND (C.tipo_mov='401' OR C.tipo_mov='402') AND C.vigencia=$vigencia AND NOT(D.estado='N') AND D.cuenta='$cuenta' AND D.valor>0 AND C.fecha BETWEEN '$fechaf' AND '$fechaf2'";
	$result=mysqli_query($linkbd,$querySaldo);
	$valorReversadoAct=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

	$saldo=$entact-$entsig+$valorReversado[0]-$valorReversadoAct[0];
	return $saldo;
}
function generaSaldoCDP($id_compro,$vigencia){
	$fechaf=$vigencia."-01-01";
	$fechaf2=$vigencia."-12-31";
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	$query1="SELECT C.consvigencia,SUM(D.valor),(SELECT SUM(RD.valor) FROM pptorp R,pptorp_detalle RD where R.idcdp=$id_compro AND R.vigencia=$vigencia AND R.tipo_mov='201'  AND RD.consvigencia=R.consvigencia AND RD.tipo_mov='201' AND RD.vigencia=$vigencia AND R.fecha BETWEEN '$fechaf' AND '$fechaf2') FROM pptocdp C, pptocdp_detalle D WHERE C.consvigencia=$id_compro AND D.vigencia=$vigencia AND D.tipo_mov='201' AND D.consvigencia=C.consvigencia AND C.tipo_mov='201' AND C.vigencia=$vigencia AND NOT(D.estado='N') AND D.valor>0 AND C.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY C.consvigencia";
	$result=mysqli_query($linkbd,$query1);			
	$row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;
	$entact=$row[1];
	$entsig=$row[2];
	$query2="SELECT SUM(RD.valor) FROM pptorp R,pptorp_detalle RD where R.idcdp=$id_compro AND R.vigencia=$vigencia AND (R.tipo_mov='401' OR R.tipo_mov='402')  AND RD.consvigencia=R.consvigencia AND (RD.tipo_mov='401' OR RD.tipo_mov='402') AND RD.vigencia=$vigencia AND R.fecha BETWEEN '$fechaf' AND '$fechaf2'";
	$result=mysqli_query($linkbd,$query2);
	$valorReversado=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

	$querySaldo="SELECT SUM(D.valor) FROM pptocdp C, pptocdp_detalle D WHERE C.consvigencia=$id_compro AND D.vigencia=$vigencia AND ( D.tipo_mov='401' OR D.tipo_mov='402') AND D.consvigencia=C.consvigencia AND (C.tipo_mov='401' OR C.tipo_mov='402') AND C.vigencia=$vigencia AND NOT(D.estado='N') AND D.valor>0 AND C.fecha BETWEEN '$fechaf' AND '$fechaf2'";
	$result=mysqli_query($linkbd,$querySaldo);
	$valorReversadoAct=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

	$saldo=$entact-$entsig+$valorReversado[0]-$valorReversadoAct[0];
	return $saldo;
}
function generaSaldoCDP1($id_compro,$vigencia,$fecha,$cuenta='%'){
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlr = "select fx_ppt_saldodisponibilidad('$id_compro','$vigencia','$cuenta','$fecha')";
	$result=mysqli_query($linkbd,$sqlr);			
	$row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;
	return $row[0];
}
function generaSaldoCDPccpet($id_compro,$vigencia,$fecha,$cuenta='%', $fuente='%', $productoservicio='%', $indicador_producto='%', $bpim='%')
{
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlr = "select fx_ccpet_saldodisponibilidad('$id_compro','$vigencia','$cuenta','$fecha','$fuente', '$productoservicio', '$indicador_producto', '$bpim')";
	$result=mysqli_query($linkbd,$sqlr);			
	$row=$result ? mysqli_fetch_array($result) : null;
	return $row[0];
}
function generaSaldoCDPccpetBasico($id_compro,$vigencia,$fecha,$cuenta='%', $fuente='%', $productoservicio='%', $indicador_producto='%', $bpim='%', $xseccion_presupuestal = '%', $xmedio_pago = '%', $xvig_gasto = '%', $xdetSectorial = '%')
{
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlr = "select fx_ccpet_saldodisponibilidad('$id_compro','$vigencia','$cuenta','$fecha','$fuente', '$productoservicio', '$indicador_producto', '$bpim', '$xseccion_presupuestal', '$xmedio_pago', '$xvig_gasto', '$xdetSectorial')";
	$result=mysqli_query($linkbd, $sqlr);			
	$row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;
	return $row[0];
    
}
function generaSaldoRP($id_compro,$vigencia){
	$fechaf=$vigencia."-01-01";
	$fechaf2=$vigencia."-12-31";
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	$query1="SELECT R.consvigencia,SUM(RD.valor),(SELECT SUM(TD.valor) FROM tesoordenpago T,tesoordenpago_det TD WHERE T.id_rp=R.consvigencia AND T.vigencia=$vigencia AND T.tipo_mov='201' AND T.id_orden=TD.id_orden AND TD.tipo_mov='201' AND T.fecha BETWEEN '$fechaf' AND '$fechaf2'),(SELECT SUM(HNP.valor) FROM hum_nom_cdp_rp HNR,humnom_presupuestal HNP WHERE HNR.rp=R.consvigencia AND HNR.nomina=HNP.id_nom AND HNR.vigencia=$vigencia AND NOT(HNR.estado='N' OR HNR.estado='R')) FROM pptorp R,pptorp_detalle RD where R.consvigencia=$id_compro AND R.vigencia=$vigencia AND R.tipo_mov='201' AND RD.consvigencia=R.consvigencia AND NOT(R.estado='N') AND RD.tipo_mov='201' AND RD.vigencia=$vigencia AND RD.valor>0 AND R.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY R.consvigencia";
	
	$result=mysqli_query($linkbd,$query1);
	$row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

	$entact=$row[1];
	$entsig=$row[2];
	$entsig1=$row[3];

	$query2="SELECT SUM(TD.valor) FROM tesoordenpago T,tesoordenpago_det TD WHERE T.id_rp=$id_compro AND T.vigencia=$vigencia AND (T.tipo_mov='401' OR T.tipo_mov='402') AND T.id_orden=TD.id_orden AND (TD.tipo_mov='401' OR TD.tipo_mov='402') AND T.fecha BETWEEN '$fechaf' AND '$fechaf2' ";
	$result=mysqli_query($linkbd,$query2);
	$valorReversado=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

	$querySaldo="SELECT SUM(RD.valor) FROM pptorp R,pptorp_detalle RD where  R.consvigencia=$id_compro AND R.vigencia=$vigencia AND (R.tipo_mov='401' OR R.tipo_mov='402') AND RD.consvigencia=R.consvigencia AND (RD.tipo_mov='401' OR RD.tipo_mov='402') AND RD.vigencia=$vigencia  AND NOT(R.estado='N') AND RD.valor>0 AND R.fecha BETWEEN '$fechaf' AND '$fechaf2'";
	$result=mysqli_query($linkbd,$querySaldo);
	$valorReversado3=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

	$saldo=$entact-($entsig+$entsig1)+$valorReversado[0]-$valorReversado3[0];
	return round($saldo,2);
}

function generaSaldoRPccpet($id_compro,$vigencia)
{
	$fechaf=$vigencia."-01-01";
	$fechaf2=$vigencia."-12-31";
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$query1="
	SELECT SUM(RD.valor) FROM ccpetrp AS R 
	INNER JOIN ccpetrp_detalle AS RD 
	ON RD.consvigencia = R.consvigencia AND RD.vigencia = R.vigencia AND RD.tipo_mov = R.tipo_mov
	WHERE R.consvigencia = '$id_compro' AND R.vigencia = '$vigencia' AND R.tipo_mov = '201' AND NOT(R.estado = 'N') AND RD.valor > 0 AND R.fecha BETWEEN '$fechaf' AND '$fechaf2'";
	$result = mysqli_query($linkbd,$query1);
	$row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;
	if($row[0]!= null){$entact = $row[0];}
	else {$entact = 0;}
	
	$query1 = "
	SELECT SUM(TD.valor) FROM tesoordenpago AS T
	INNER JOIN tesoordenpago_det AS TD 
	ON T.id_orden = TD.id_orden AND TD.tipo_mov = T.tipo_mov 
	WHERE T.id_rp = '$id_compro' AND T.vigencia = '$vigencia' AND T.estado != 'R' AND T.estado != 'N' AND T.tipo_mov = '201' AND T.fecha BETWEEN '$fechaf' AND '$fechaf2'";
	$result = mysqli_query($linkbd,$query1);
	$row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;
	if($row[0] != null){$entsig = $row[0];}
	else {$entsig = 0;}
	
	$query1 = "
	SELECT SUM(HNP.valor) FROM humnom_presupuestal AS HNP 
	INNER JOIN hum_nom_cdp_rp AS HNR
	ON  HNR.nomina = HNP.id_nom
	WHERE HNR.rp = '$id_compro' AND HNR.vigencia = '$vigencia' AND NOT(HNR.estado = 'N' OR HNR.estado = 'R')";
	$result = mysqli_query($linkbd,$query1);
	$row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;
	if($row[0] != null){$entsig1 = $row[0];}
	else {$entsig1 = 0;}
	
	$query2="
	SELECT SUM(TD.valor) FROM tesoordenpago AS T
	INNER JOIN tesoordenpago_det AS TD 
	ON TD.id_orden = T.id_orden AND TD.tipo_mov = T.tipo_mov
	WHERE T.id_rp = '$id_compro' AND T.vigencia = '$vigencia' AND (T.tipo_mov = '401' OR T.tipo_mov = '402') AND T.fecha BETWEEN '$fechaf' AND '$fechaf2'";
	$result = mysqli_query($linkbd,$query2);
	$row = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;
	if($row[0] != null){$valorReversado = $row[0];}
	else {$valorReversado = 0;}

	$querySaldo="
	SELECT SUM(RD.valor) FROM ccpetrp AS R
	INNER JOIN ccpetrp_detalle AS RD
	ON RD.consvigencia = R.consvigencia AND RD.vigencia = R.vigencia AND RD.tipo_mov = R.tipo_mov
	WHERE  R.consvigencia = '$id_compro' AND R.vigencia = '$vigencia' AND (R.tipo_mov = '401' OR R.tipo_mov = '402') AND NOT(R.estado = 'N') AND RD.valor>0 AND R.fecha BETWEEN '$fechaf' AND '$fechaf2'";
	$result = mysqli_query($linkbd,$querySaldo);
	$row  = $result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;
	if($row[0] != null){$valorReversado3 = $row[0];}
	else {$valorReversado3 = 0;}
	
	$saldo = $entact - ($entsig + $entsig1) + $valorReversado - $valorReversado3;
	return round($saldo,2);
}

function generaSaldoRPxcuenta($id_compro,$cuenta,$vigencia){
	$fechaf=$vigencia."-01-01";
	$fechaf2=$vigencia."-12-31";
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	$query1="SELECT R.consvigencia,SUM(RD.valor),(SELECT SUM(TD.valor) FROM tesoordenpago T,tesoordenpago_det TD WHERE T.id_rp=R.consvigencia AND T.vigencia=$vigencia AND T.tipo_mov='201' AND T.id_orden=TD.id_orden AND TD.tipo_mov='201' AND TD.cuentap='$cuenta' AND  T.fecha BETWEEN '$fechaf' AND '$fechaf2'),(SELECT SUM(HNP.valor) FROM hum_nom_cdp_rp HNR,humnom_presupuestal HNP WHERE HNR.rp=R.consvigencia AND HNR.nomina=HNP.id_nom AND HNR.vigencia=$vigencia  AND NOT(HNR.estado='N' OR HNR.estado='R')) FROM pptorp R,pptorp_detalle RD where R.consvigencia=$id_compro AND R.vigencia=$vigencia AND R.tipo_mov='201' AND RD.consvigencia=R.consvigencia AND NOT(R.estado='N') AND RD.cuenta='$cuenta' AND RD.tipo_mov='201' AND RD.vigencia=$vigencia AND RD.valor>0 AND R.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY R.consvigencia";
 	//echo $query1."<BR>";
	$result=mysqli_query($linkbd,$query1);			
	$row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

	$entact=$row[1];
	$entsig=$row[2];
	$entsig1=$row[3];

    $query2="SELECT SUM(TD.valor) FROM tesoordenpago T,tesoordenpago_det TD WHERE T.id_rp=$id_compro AND T.vigencia=$vigencia AND (T.tipo_mov='401' OR T.tipo_mov='402') AND T.id_orden=TD.id_orden AND (TD.tipo_mov='401' OR TD.tipo_mov='402') AND TD.cuentap='$cuenta' AND T.fecha BETWEEN '$fechaf' AND '$fechaf2' ";
	$result=mysqli_query($linkbd,$query2);
	$valorReversado=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

	$querySaldo="SELECT SUM(RD.valor) FROM pptorp R,pptorp_detalle RD where  R.consvigencia=$id_compro AND R.vigencia=$vigencia AND (R.tipo_mov='401' OR R.tipo_mov='402') AND RD.consvigencia=R.consvigencia AND (RD.tipo_mov='401' OR RD.tipo_mov='402') AND RD.vigencia=$vigencia  AND NOT(R.estado='N') AND RD.cuenta='$cuenta' AND RD.valor>0 AND R.fecha BETWEEN '$fechaf' AND '$fechaf2'";
	$result=mysqli_query($linkbd,$querySaldo);
	$valorReversado3=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

	$saldo=$entact-($entsig+$entsig1)+$valorReversado[0]-$valorReversado3[0];
	return $saldo;						
}

function generaSaldoRPxcuentaccpet($id_compro,$cuenta,$vigencia,$fuente,$producto='', $indicador_producto='', $bpim='', $codigo_vigenciag='', $seccion_presupuestal = null, $tipo_gasto = null, $detalle_sectorial='', $meta=''){
	$fechaf=$vigencia."-01-01";
	$fechaf2=$vigencia."-12-31";
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	$query1="SELECT 
				R.consvigencia,
				SUM(RD.valor),
				(SELECT 
					SUM(TD.valor) 
						FROM tesoordenpago T,tesoordenpago_det TD 
							WHERE T.id_rp=R.consvigencia 
								AND T.vigencia=$vigencia 
								AND TD.fuente = '$fuente' 
								AND TD.productoservicio='$producto' 
								AND TD.indicador_producto='$indicador_producto' 
								AND TD.bpim='$bpim' 
								AND TD.codigo_vigenciag='$codigo_vigenciag' 
								AND TD.seccion_presupuestal='$seccion_presupuestal' 
								AND TD.tipo_gasto='$tipo_gasto' 
                                AND NOT(T.estado='N')
								AND T.tipo_mov='201' 
								AND T.id_orden=TD.id_orden 
								AND TD.cuentap='$cuenta'
                                AND (TD.detalle_sectorial='$detalle_sectorial' OR TD.detalle_sectorial=0)
                                AND (TD.meta='$meta' OR TD.meta=0)
								AND  T.fecha BETWEEN '$fechaf' AND '$fechaf2'
				),
				(SELECT 
					SUM(HNP.valor) 
						FROM hum_nom_cdp_rp HNR,humnom_presupuestal HNP 
							WHERE HNR.rp=R.consvigencia 
								AND HNR.nomina=HNP.id_nom 
								AND HNR.vigencia=$vigencia  
								AND NOT(HNR.estado='N' OR HNR.estado='R')
				) FROM ccpetrp R,ccpetrp_detalle RD 
					where R.consvigencia=$id_compro 
						AND RD.fuente = '$fuente' 
						AND RD.productoservicio='$producto' 
						AND RD.indicador_producto='$indicador_producto' 
						AND RD.bpim='$bpim' 
						AND RD.codigo_vigenciag='$codigo_vigenciag' 
						AND RD.seccion_presupuestal='$seccion_presupuestal' 
						AND RD.tipo_gasto='$tipo_gasto'  
						AND R.vigencia=$vigencia 
						AND R.tipo_mov='201' 
						AND RD.consvigencia=R.consvigencia 
						AND NOT(R.estado='N') 
						AND RD.cuenta='$cuenta' 
						AND RD.tipo_mov='201' 
						AND RD.vigencia=$vigencia
                        AND (RD.detalle_sectorial='$detalle_sectorial' OR RD.detalle_sectorial=0) 
                        AND (RD.meta='$meta' OR RD.meta=0)
						AND RD.valor>0 AND R.fecha BETWEEN '$fechaf' AND '$fechaf2' 
						GROUP BY R.consvigencia";
 	//echo $query1."<BR> <br>";
	$result=mysqli_query($linkbd,$query1);			
	$row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

	$entact=$row[1];
	$entsig=$row[2];
	$entsig1=$row[3];

    $query2="SELECT SUM(TD.valor) FROM tesoordenpago T,tesoordenpago_det TD WHERE T.id_rp=$id_compro AND T.vigencia=$vigencia AND (T.tipo_mov='401' OR T.tipo_mov='402') AND TD.fuente = '$fuente' AND TD.productoservicio='$producto' AND TD.indicador_producto='$indicador_producto' AND TD.bpim='$bpim' AND TD.codigo_vigenciag='$codigo_vigenciag' AND TD.seccion_presupuestal='$seccion_presupuestal' AND TD.tipo_gasto='$tipo_gasto' AND (TD.detalle_sectorial='$detalle_sectorial' OR TD.detalle_sectorial=0) AND (TD.meta='$meta' OR TD.meta=0) AND T.id_orden=TD.id_orden AND TD.cuentap='$cuenta' AND T.fecha BETWEEN '$fechaf' AND '$fechaf2' ";
	$result=mysqli_query($linkbd,$query2);
	$valorReversado=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

	$querySaldo="SELECT SUM(RD.valor) FROM ccpetrp R,ccpetrp_detalle RD where  R.consvigencia=$id_compro AND R.vigencia=$vigencia AND (R.tipo_mov='401' OR R.tipo_mov='402') AND RD.consvigencia=R.consvigencia AND (RD.tipo_mov='401' OR RD.tipo_mov='402') AND RD.vigencia=$vigencia  AND NOT(R.estado='N') AND RD.cuenta='$cuenta' AND RD.fuente = '$fuente' AND RD.productoservicio='$producto' AND RD.indicador_producto='$indicador_producto' AND RD.bpim='$bpim' AND RD.codigo_vigenciag='$codigo_vigenciag' AND RD.seccion_presupuestal='$seccion_presupuestal' AND RD.tipo_gasto='$tipo_gasto' AND (RD.detalle_sectorial='$detalle_sectorial' OR RD.detalle_sectorial=0) AND (RD.meta='$meta' OR RD.meta=0) AND RD.valor>0 AND R.fecha BETWEEN '$fechaf' AND '$fechaf2'";
	$result=mysqli_query($linkbd,$querySaldo);
	$valorReversado3=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;

	$saldo=$entact-($entsig+$entsig1)+$valorReversado[0]-$valorReversado3[0];
	return $saldo;
}


function generaSaldoCXP($id_compro,$vigencia){
	$fechaf=$vigencia."-01-01";
	$fechaf2=$vigencia."-12-31";
	$saldo=0.0;
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	$query1="SELECT T.id_orden,SUM(TD.valor),T.estado FROM tesoordenpago T,tesoordenpago_det TD WHERE T.id_orden=$id_compro AND T.vigencia=$vigencia AND T.tipo_mov='201' AND T.id_orden=TD.id_orden AND TD.tipo_mov='201' AND NOT(T.estado='N') AND TD.valor>0 AND T.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY T.id_orden";
	$result=mysqli_query($linkbd,$query1);	
	//echo $query1;		
	$row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;
	$entact=$row[1];
	$entsig=0.0;
	if($row[2]=='P'){
		$entsig=$row[1];
	}
	
	$query2="SELECT 1 FROM tesoegresos TE,tesoordenpago_det TD where TE.id_orden=$id_compro AND TE.vigencia=$vigencia AND (TE.tipo_mov='401' OR TE.tipo_mov='402')  AND TE.id_orden=TD.id_orden AND TE.fecha BETWEEN '$fechaf' AND '$fechaf2'";
	$result=mysqli_query($linkbd,$query2);
	$numRegistros=$result instanceof \mysqli_result ? mysqli_num_rows($result) : null;
	
	$querySaldo="SELECT SUM(TD.valor) FROM tesoordenpago T,tesoordenpago_det TD WHERE T.id_orden=$id_compro AND T.vigencia=$vigencia AND T.tipo_mov='401' AND TD.id_orden=T.id_orden AND TD.tipo_mov='401' AND NOT(T.estado='N') AND TD.valor>0 AND T.fecha BETWEEN '$fechaf' AND '$fechaf2'";
	$result=mysqli_query($linkbd,$querySaldo);
	$row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;
	$valorReversado=$row[0];
	
	if($numRegistros>0){
		$saldo=$entact-$entsig+$entsig-$valorReversado[0];
	}else{
		$saldo=$entact-$entsig-$valorReversado[0];
	}
	
	$queryTraslados="SELECT SUM(HNP.valor) FROM hum_nom_cdp_rp HNR,humnom_presupuestal HNP,tesoegresosnomina TEN WHERE TEN.id_orden=$id_compro AND HNR.nomina=HNP.id_nom AND HNR.vigencia=$vigencia  AND NOT(HNR.estado='N' OR TEN.estado='R') AND TEN.id_orden=HNP.id_nom AND TEN.vigencia=$vigencia AND NOT(TEN.estado='N' OR TEN.estado='R') AND HNP.valor>0 AND TEN.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY TEN.id_orden";	
	$result=mysqli_query($linkbd,$queryTraslados);
	$row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;
	$valorReversado2=$row[0];

	$querySaldo="SELECT 1 FROM tesoegresosnomina TE WHERE TE.id_orden=$id_compro AND TE.estado='R' AND TE.vigencia=$vigencia";
	$result=mysqli_query($linkbd,$querySaldo);
	$row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null;
	$numRegistros=$result instanceof \mysqli_result ? mysqli_num_rows($result) : null;
	
	if($numRegistros>0){
		$saldo+=$valorReversado2[0];
	}else{
		$saldo+=0.0;
	}

	return $saldo;
}

function generaSaldo($numCuenta,$vigenciai,$vigenciaf)
{
	$ejecucionxcuenta=[];
	$fechaf=$vigenciai."-01-01";
	$fechaf2=$vigenciaf."-12-31";
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$presuDefinitivo=0;
	$queryPresupuesto="SELECT valor,vigencia FROM pptocuentaspptoinicial WHERE cuenta='$numCuenta' AND (vigencia=$vigenciai OR vigencia=$vigenciaf)";
	$result=mysqli_query($linkbd,$queryPresupuesto);
	while($row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null){$presuDefinitivo+=$row[0];}
	$ejecucionxcuenta[0]=$presuDefinitivo;
	$querySalidaPresuDefi="SELECT SUM(D.valor) FROM pptocdp C, pptocdp_detalle D WHERE D.cuenta='$numCuenta' AND (D.vigencia=$vigenciai OR D.vigencia=$vigenciaf) AND D.vigencia=C.vigencia AND D.tipo_mov='201' AND D.consvigencia=C.consvigencia AND C.tipo_mov='201' AND (C.vigencia=$vigenciai OR C.vigencia=$vigenciaf)  AND C.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY D.cuenta";
	$valCDP=0.0;
	$result=mysqli_query($linkbd,$querySalidaPresuDefi);
	if(($result instanceof \mysqli_result ? mysqli_num_rows($result) : null)!=0)
	{
		while($row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null){$valCDP=$row[0];}
	}
	$querySalidaPresuDefi="SELECT SUM(D.valor) FROM pptocdp C, pptocdp_detalle D WHERE D.cuenta='$numCuenta' AND (D.vigencia=$vigenciai OR D.vigencia=$vigenciaf) AND D.tipo_mov like'4%' AND D.consvigencia=C.consvigencia AND C.tipo_mov like'4%' AND (C.vigencia=$vigenciai OR C.vigencia=$vigenciaf)  AND C.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY D.cuenta";
	$valCDPRevers=0.0;
	$result=mysqli_query($linkbd,$querySalidaPresuDefi);
	if(($result instanceof \mysqli_result ? mysqli_num_rows($result) : null)!=0)
	{
		while($row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null){$valCDPRevers=$row[0];}
	}
	$queryAdiciones="SELECT SUM(pad.valor),pad.id_adicion,pa.fecha FROM pptoadiciones pad,pptoacuerdos pa WHERE pad.cuenta='$numCuenta' AND (pad.vigencia=$vigenciai OR pad.vigencia=$vigenciaf) AND pa.id_acuerdo=pad.id_acuerdo AND pad.id_acuerdo>0 AND NOT(pa.estado='N') AND pa.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY cuenta";
	$result=mysqli_query($linkbd,$queryAdiciones);
	$totentAdicion=0.0;
	$totsalAdicion=0.0;
	if(($result instanceof \mysqli_result ? mysqli_num_rows($result) : null)!=0)
	{
		while($row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null)
		{
			$presuDefinitivo+=$row[0];
			$totentAdicion+=$row[0];
			$totsalAdicion+=0.0;
		}
	}
	$ejecucionxcuenta[1]=$totentAdicion;
	$queryReducciones="SELECT SUM(pr.valor),pr.id_reduccion,pa.fecha FROM pptoreducciones pr,pptoacuerdos pa WHERE pr.cuenta='$numCuenta' AND pr.vigencia=$vigenciai AND pr.id_acuerdo=pa.id_acuerdo AND pr.id_acuerdo>0 AND NOT(pa.estado='N') AND pa.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY pr.cuenta";
	//echo $queryReducciones;
	$result=mysqli_query($linkbd,$queryReducciones);
	$totentReduccion=0.0;
	$totsalReduccion=0.0;
	if(($result instanceof \mysqli_result ? mysqli_num_rows($result) : null)!=0)
	{
		while($row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null)
		{
			$presuDefinitivo-=$row[0];
			$totentReduccion-=$row[0];
			$totsalReduccion-=0.0;
		}
	}
	$ejecucionxcuenta[2]=$totentReduccion;
	$queryTraslados="SELECT pt.id_acuerdo,pt.tipo,pt.valor,pa.fecha FROM pptotraslados pt,pptoacuerdos pa WHERE pt.cuenta='$numCuenta' AND pt.vigencia=$vigenciai AND pt.id_acuerdo>0 AND  pt.id_acuerdo=pa.id_acuerdo AND NOT(pa.estado='N') AND pa.fecha BETWEEN '$fechaf' AND '$fechaf2'";
	$presuSalida=0.0;
	$totentTraslado=0.0;
	$totsalTraslado=0.0;
	$result=mysqli_query($linkbd,$queryTraslados);
	if(($result instanceof \mysqli_result ? mysqli_num_rows($result) : null)!=0)
	{
		while($row=$result instanceof \mysqli_result ? mysqli_fetch_array($result) : null)
		{
			if($row[1]=='R')
			{
				$presuSalida+=$row[2];
				$totsalTraslado+=$row[2];
				$presuDefinitivo-=$row[2];
			}
			else
			{
				$presuDefinitivo+=$row[2];
				$totentTraslado+=$row[2];
			}
		}
	}
	$ejecucionxcuenta[3]=$totentTraslado;
	$ejecucionxcuenta[4]=$totsalTraslado;
	$presuDefinitivoSalida=$valCDP+$presuSalida;
	$ejecucionxcuenta[5]=$presuDefinitivo;
	return ($presuDefinitivo-$valCDP+$valCDPRevers);
}

function generaSaldoCcpet($cuenta, $vigencia, $fuente, $medioPago, $servicio = '', $producto = '', $codigoProgramatico = '')
{
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	$result = 0;
	$condProdcuto = '';
	$condServicio = '';
	$condProctoInv = '';
	$critCdp = '';
	$condProdAdicion = '';
	$condServicioAdicion ='';
	$productoServ = '';
	$clasificador = '';

	if($producto != '')
	{
		$condProdcuto = "AND subclase = '$producto' ";
		$critCdp = " AND D.productoservicio = '$producto' ";
		$productoServ = " AND productoservicio = '$producto' ";
		$condProctoInv = "AND subproducto = '$producto' ";
		$condProdAdicion = " AND cuenta_clasificadora = '$producto'";
		$clasificador = " AND clasificador = '$producto'";
	}
	$sqlr = "SELECT SUM(valor) FROM ccpetinicialigastosbienestransportables WHERE cuenta = '$cuenta' AND vigencia = '$vigencia' AND fuente = '$fuente' AND medioPago='$medioPago' $condProdcuto";
	$res = mysqli_query($linkbd, $sqlr);
	while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
	{
		$result = $row[0];
	}

	if($servicio != '')
	{
		$condServicio = "AND subclase = '$servicio' ";
		$critCdp = " AND D.productoservicio = '$servicio' ";
		$productoServ = " AND productoservicio = '$servicio' ";
		$condServicioAdicion = " AND cuenta_clasificadora = '$servicio'";
		$clasificador = " AND clasificador = '$servicio'";
		//$condProctoInv = "AND subclase = '$producto' ";
	}

	$sqlr = "SELECT SUM(valor) FROM ccpetinicialservicios WHERE cuenta = '$cuenta' AND vigencia = '$vigencia' AND fuente = '$fuente'  AND medioPago='$medioPago' $condServicio";
	$res = mysqli_query($linkbd, $sqlr);
	while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
	{
		$result += $row[0];
	}

	$sqlr = "SELECT SUM(valor) FROM ccpetinicialvalorgastos WHERE cuenta = '$cuenta' AND vigencia = '$vigencia' AND fuente = '$fuente' AND medioPago='$medioPago'";
	$res = mysqli_query($linkbd, $sqlr);
	while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
	{
		$result += $row[0];
	}

	if($medioPago == 'CSF')
	{
		$sqlr = "SELECT SUM(valorcsf) FROM ccpproyectospresupuesto_presupuesto WHERE rubro = '$cuenta' and id_fuente = '$fuente' AND medio_pago = '$medioPago' AND indicador_producto = '$codigoProgramatico'  $condProctoInv $condServicio ";
		$res = mysqli_query($linkbd, $sqlr);
		while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
		{
			$result += $row[0];
		}

		$sqlr = "SELECT SUM(valorcsf) FROM ccpetadicion_inversion_detalles WHERE rubro = '$cuenta' and id_fuente = '$fuente' AND medio_pago = '$medioPago' AND indicador_producto = '$codigoProgramatico'  $condProctoInv $condServicio ";
		$res = mysqli_query($linkbd, $sqlr);
		while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
		{
			$result += $row[0];
		}
	}	
	else
	{
		$sqlr = "SELECT SUM(valorssf) FROM ccpproyectospresupuesto_presupuesto WHERE rubro = '$cuenta' and id_fuente = '$fuente' AND medio_pago = '$medioPago' AND indicador_producto = '$codigoProgramatico'  $condProctoInv $condServicio ";
		$res = mysqli_query($linkbd, $sqlr);
		while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
		{
			$result += $row[0];
		}

		$sqlr = "SELECT SUM(valorcsf) FROM ccpetadicion_inversion_detalles WHERE rubro = '$cuenta' and id_fuente = '$fuente' AND medio_pago = '$medioPago' AND indicador_producto = '$codigoProgramatico'  $condProctoInv $condServicio ";
		$res = mysqli_query($linkbd, $sqlr);
		while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
		{
			$result += $row[0];
		}

		$sqlr = "SELECT SUM(valorssf) FROM ccpetadicion_inversion_detalles WHERE rubro = '$cuenta' and id_fuente = '$fuente' AND medio_pago = '$medioPago' AND indicador_producto = '$codigoProgramatico'  $condProctoInv $condServicio ";
		$res = mysqli_query($linkbd, $sqlr);
		while($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null)
		{
			$result += $row[0];
		}
	}


	$fechaf = $vigencia."-01-01";
	$fechaf2 = $vigencia."-12-31";

	//============= AQUI INICIA EL PROCESO PARA CALCULAR LA ADICION =========//

	$sqlrAdicion = "SELECT SUM(valor) FROM ccpetadiciones WHERE cuenta = '$cuenta' AND fecha BETWEEN '$fechaf' AND '$fechaf2' AND vigencia='$vigencia' AND estado!='N' AND mediopago = '$medioPago' AND fuente = '$fuente' AND indicadorproducto = '$codigoProgramatico' $condProdAdicion $condServicioAdicion GROUP BY cuenta, fuente, mediopago, cuenta_clasificadora, indicadorproducto";

	$resAdicion = mysqli_query($linkbd, $sqlrAdicion);

	if(($resAdicion instanceof \mysqli_result ? mysqli_num_rows($resAdicion) : null) != 0)
	{
		while($row=$resAdicion instanceof \mysqli_result ? mysqli_fetch_array($resAdicion) : null)
		{
			$result += $row[0];
		}
	}

	//============= AQUI FINALIZA EL PROCESO PARA CALCULAR LA ADICION =========//

    //============= AQUI INICIA EL PROCESO PARA CALCULAR LA REDUCCION =========//

	$sqlrReduccion = "SELECT SUM(valor) FROM ccpetreducciones WHERE cuenta = '$cuenta' AND fecha BETWEEN '$fechaf' AND '$fechaf2' AND vigencia='$vigencia' AND estado!='N' AND mediopago = '$medioPago' AND fuente = '$fuente' AND indicadorproducto = '$codigoProgramatico' $condProdAdicion $condServicioAdicion GROUP BY cuenta, fuente, mediopago, cuenta_clasificadora, indicadorproducto";

	$resReduccion = mysqli_query($linkbd, $sqlrReduccion);

	if(($resReduccion instanceof \mysqli_result ? mysqli_num_rows($resReduccion) : null) != 0)
	{
		while($row=$resReduccion instanceof \mysqli_result ? mysqli_fetch_array($resReduccion) : null)
		{
			$result -= $row[0];
		}
	}

	$sqlrReduccion = "SELECT SUM(CR.valor) FROM ccpetreduccion AS CR, ccpetacuerdos AS CAC WHERE CR.rubro = '$cuenta' AND CAC.fecha BETWEEN '$fechaf' AND '$fechaf2' AND CR.acuerdo = CAC.id_acuerdo AND CR.vigencia='$vigencia' AND CR.medio_pago = '$medioPago' AND CR.fuente = '$fuente' AND CR.indicador_producto = '$codigoProgramatico' $clasificador GROUP BY rubro, fuente, medio_pago, clasificador, indicador_producto";

	$resReduccion = mysqli_query($linkbd, $sqlrReduccion);

	if(($resReduccion instanceof \mysqli_result ? mysqli_num_rows($resReduccion) : null) != 0)
	{
		while($row=$resReduccion instanceof \mysqli_result ? mysqli_fetch_array($resReduccion) : null)
		{
			$result -= $row[0];
		}
	}

	//============= AQUI FINALIZA EL PROCESO PARA CALCULAR LA REDUCCION =========//

    //============= AQUI INICIA EL PROCESO PARA CALCULAR EL CREDITO =========//

	$sqlrCredito = "SELECT SUM(valor) FROM ccpettraslados WHERE cuenta = '$cuenta' AND fecha BETWEEN '$fechaf' AND '$fechaf2' AND vigencia='$vigencia' AND estado!='N' AND fuente='$fuente' AND mediopago = '$medioPago' AND tipo='C' AND indicador_producto = '$codigoProgramatico' $productoServ GROUP BY cuenta, fuente, mediopago, productoservicio, indicador_producto";

	$resCredito = mysqli_query($linkbd, $sqlrCredito);

	if(($resCredito instanceof \mysqli_result ? mysqli_num_rows($resCredito) : null) != 0)
	{
		while($row=$resCredito instanceof \mysqli_result ? mysqli_fetch_array($resCredito) : null)
		{
			$result += $row[0];
		}
	}

	//============= AQUI FINALIZA EL PROCESO PARA CALCULAR LA CREDITO =========//

    //============= AQUI INICIA EL PROCESO PARA CALCULAR EL CONTRACREDITO =========//

	$sqlrContraCredito = "SELECT SUM(valor) FROM ccpettraslados WHERE cuenta = '$cuenta' AND fecha BETWEEN '$fechaf' AND '$fechaf2' AND vigencia='$vigencia' AND estado!='N' AND fuente='$fuente' AND mediopago = '$medioPago' AND tipo='R' AND indicador_producto = '$codigoProgramatico' $productoServ GROUP BY cuenta, fuente, mediopago, productoservicio, indicador_producto";

	$resContraCredito = mysqli_query($linkbd, $sqlrContraCredito);

	if(($resContraCredito instanceof \mysqli_result ? mysqli_num_rows($resContraCredito) : null) != 0)
	{
		while($row=$resContraCredito instanceof \mysqli_result ? mysqli_fetch_array($resContraCredito) : null)
		{
			$result -= $row[0];
		}
	}

	//============= AQUI FINALIZA EL PROCESO PARA CALCULAR LA CONTRACREDITO =========//

	

	$querySalidaPresuDefi = "SELECT SUM(D.valor) FROM ccpetcdp C, ccpetcdp_detalle D WHERE D.cuenta='$cuenta' AND D.vigencia=$vigencia AND medio_pago = '$medioPago' AND D.vigencia=C.vigencia AND D.tipo_mov='201' AND D.consvigencia=C.consvigencia AND C.tipo_mov='201' AND C.vigencia=$vigencia  AND fuente = '$fuente' AND D.indicador_producto = '$codigoProgramatico' AND C.fecha BETWEEN '$fechaf' AND '$fechaf2' $critCdp GROUP BY D.cuenta";
	$valCDP=0.0;

	$res=mysqli_query($linkbd,$querySalidaPresuDefi);

	if(($res instanceof \mysqli_result ? mysqli_num_rows($res) : null)!=0)
	{
		while($row=$res instanceof \mysqli_result ? mysqli_fetch_array($res) : null){$valCDP=$row[0];}
	}
	$valCDPRevers=0.0;
	/*$querySalidaPresuDefi = "SELECT SUM(D.valor) FROM ccpetcdp C, ccpetcdp_detalle D WHERE D.cuenta='$cuenta' AND D.vigencia=$vigencia OR D.vigencia=$vigencia AND D.tipo_mov like'4%' AND D.consvigencia=C.consvigencia AND C.tipo_mov like'4%' AND C.vigencia=$vigencia AND D.indicador_producto = '$codigoProgramatico'  AND C.fecha BETWEEN '$fechaf' AND '$fechaf2' GROUP BY D.cuenta";echo $querySalidaPresuDefi.'<br>';
	
	$res=mysqli_query($linkbd,$querySalidaPresuDefi);
	if(mysqli_num_rows($res)!=0)
	{
		while($row=mysqli_fetch_array($res)){$valCDPRevers=$row[0];}
	}*/

	$total = 0;
	//echo $valCDPRevers.'<br>';
	$total = $result - $valCDP + $valCDPRevers;
	
	return $total;

}

//***consulta saldo
function consultasaldo($cuenta,$vigenciai,$vigenciaf)
{
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$fechaf=$vigenciaf."-01-01";
	$fechaf2=$vigenciaf."-12-31";
	$sqlr3="SELECT DISTINCT
			pptocomprobante_det.cuenta,
			sum(pptocomprobante_det.valdebito)-sum(pptocomprobante_det.valcredito), 
			pptocomprobante_det.tipo_comp, 
			pptocomprobante_cab.numerotipo,
			pptocomprobante_cab.fecha
			FROM pptocomprobante_det, pptocomprobante_cab
			WHERE     pptocomprobante_cab.tipo_comp = pptocomprobante_det.tipo_comp
			AND pptocomprobante_det.numerotipo = pptocomprobante_cab.numerotipo
			AND pptocomprobante_cab.estado != 0
			AND pptocomprobante_det.estado != 0 
			AND (   pptocomprobante_det.valdebito > 0
			OR pptocomprobante_det.valcredito > 0)			   
			AND
			(pptocomprobante_cab.VIGENCIA=".$vigenciai." or pptocomprobante_cab.VIGENCIA=".$vigenciaf.")
			and(pptocomprobante_det.VIGENCIA=".$vigenciai." or pptocomprobante_det.VIGENCIA=".$vigenciaf.")
			and pptocomprobante_det.VIGENCIA=pptocomprobante_cab.VIGENCIA
			AND pptocomprobante_cab.fecha BETWEEN '$fechaf' AND '$fechaf2'
			AND pptocomprobante_det.tipo_comp = 1 
			AND pptocomprobante_cab.tipo_comp = 1 		  
			AND pptocomprobante_det.cuenta = '".$cuenta."' 		 
			ORDER BY pptocomprobante_cab.fecha,pptocomprobante_det.tipo_comp, pptocomprobante_cab.numerotipo,pptocomprobante_det.cuenta";
	//echo "<br>".$sqlr3;
	$res=mysqli_query($linkbd,$sqlr3);
	$valorini=0;
	while($row =$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){
		$sqlrr="select sum(valdebito) from pptocomprobante_det where numerotipo=$row[4] and tipo_comp=$row[3] and cuenta=$row[0] and tipomovimiento=3 ";
		$resr=mysqli_query($linkbd,$sqlrr);
		$rr=$resr instanceof \mysqli_result ? mysqli_fetch_row($resr) : null;
		$valorini+=($row[1]-($row[2]-$rr[0]));
	}	
	$sqlr3="SELECT DISTINCT
			pptocomprobante_det.cuenta,
			pptocomprobante_det.valdebito,
			pptocomprobante_det.valcredito, pptocomprobante_det.tipo_comp, pptocomprobante_cab.numerotipo,pptocomprobante_cab.fecha
			FROM pptocomprobante_det, pptocomprobante_cab
			WHERE     pptocomprobante_cab.tipo_comp = pptocomprobante_det.tipo_comp
			AND pptocomprobante_det.numerotipo = pptocomprobante_cab.numerotipo
			AND pptocomprobante_cab.estado = 1
			AND (   pptocomprobante_det.valdebito > 0
			OR pptocomprobante_det.valcredito > 0)			   
			AND
			(pptocomprobante_cab.VIGENCIA=".$vigenciai." or pptocomprobante_cab.VIGENCIA=".$vigenciaf.")
			and(pptocomprobante_det.VIGENCIA=".$vigenciai." or pptocomprobante_det.VIGENCIA=".$vigenciaf.")
			and pptocomprobante_det.VIGENCIA=pptocomprobante_cab.VIGENCIA
			AND pptocomprobante_cab.fecha BETWEEN '' AND '$fechaf2'
			AND pptocomprobante_det.tipo_comp = 2 
			AND pptocomprobante_cab.tipo_comp = 2 		  
			AND pptocomprobante_det.cuenta = '".$cuenta."' 		  
			ORDER BY pptocomprobante_cab.fecha,pptocomprobante_det.tipo_comp, pptocomprobante_cab.numerotipo,pptocomprobante_det.cuenta";
 	//echo "<br>".$sqlr3;
	$res=mysqli_query($linkbd,$sqlr3);
	$valoradi=0;
	while($row =$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){$valoradi+=$row[1];}
	$sqlr3="SELECT DISTINCT
			pptocomprobante_det.cuenta,
			pptocomprobante_det.valdebito,
			pptocomprobante_det.valcredito, pptocomprobante_det.tipo_comp, pptocomprobante_cab.numerotipo,pptocomprobante_cab.fecha
			FROM pptocomprobante_det, pptocomprobante_cab
			WHERE     pptocomprobante_cab.tipo_comp = pptocomprobante_det.tipo_comp
			AND pptocomprobante_det.numerotipo = pptocomprobante_cab.numerotipo
			AND pptocomprobante_cab.estado = 1
			AND (   pptocomprobante_det.valdebito > 0
			OR pptocomprobante_det.valcredito > 0)			   
			AND
			(pptocomprobante_cab.VIGENCIA=".$vigenciai." or pptocomprobante_cab.VIGENCIA=".$vigenciaf.")
			and(pptocomprobante_det.VIGENCIA=".$vigenciai." or pptocomprobante_det.VIGENCIA=".$vigenciaf.")
			and pptocomprobante_det.VIGENCIA=pptocomprobante_cab.VIGENCIA		  
			AND pptocomprobante_cab.fecha BETWEEN '' AND '$fechaf2'
			AND pptocomprobante_det.tipo_comp = 3 
			AND pptocomprobante_cab.tipo_comp = 3 		  
			AND pptocomprobante_det.cuenta = '".$cuenta."' 		  
			ORDER BY pptocomprobante_cab.fecha,pptocomprobante_det.tipo_comp, pptocomprobante_cab.numerotipo,pptocomprobante_det.cuenta";
	//echo "<br>".$sqlr3;
	$res=mysqli_query($linkbd,$sqlr3);
	$valorred=0;
	while($row =$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){$valorred+=$row[1];} 
	$sqlr3="SELECT DISTINCT
			pptocomprobante_det.cuenta,
			pptocomprobante_det.valdebito,
			pptocomprobante_det.valcredito, pptocomprobante_det.tipo_comp, pptocomprobante_cab.numerotipo,pptocomprobante_cab.fecha
			FROM pptocomprobante_det, pptocomprobante_cab
			WHERE     pptocomprobante_cab.tipo_comp = pptocomprobante_det.tipo_comp
			AND pptocomprobante_det.numerotipo = pptocomprobante_cab.numerotipo
			AND pptocomprobante_cab.estado = 1
			AND (   pptocomprobante_det.valdebito > 0
			OR pptocomprobante_det.valcredito > 0)			   
			AND
			(pptocomprobante_cab.VIGENCIA=".$vigenciai." or pptocomprobante_cab.VIGENCIA=".$vigenciaf.")
			and(pptocomprobante_det.VIGENCIA=".$vigenciai." or pptocomprobante_det.VIGENCIA=".$vigenciaf.")
			and pptocomprobante_det.VIGENCIA=pptocomprobante_cab.VIGENCIA
			AND pptocomprobante_cab.fecha BETWEEN '' AND '$fechaf2'
			AND pptocomprobante_det.tipo_comp = 5 
			AND pptocomprobante_cab.tipo_comp = 5 		  
			AND pptocomprobante_det.cuenta = '".$cuenta."' 		  
			ORDER BY pptocomprobante_cab.fecha,pptocomprobante_det.tipo_comp, pptocomprobante_cab.numerotipo,pptocomprobante_det.cuenta";
  	//echo "<br>".$sqlr3;
	$res=mysqli_query($linkbd,$sqlr3);
	$valorcred=$valorconcred=0;
	while($row =$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){$valorcred+=$row[1];$valorconcred+=$row[2];}    
	$sqlr3="SELECT DISTINCT
			pptocomprobante_det.cuenta,
			pptocomprobante_det.valdebito,
			pptocomprobante_det.valcredito, pptocomprobante_det.tipo_comp, pptocomprobante_cab.numerotipo,pptocomprobante_cab.fecha
			FROM pptocomprobante_det, pptocomprobante_cab
			WHERE     pptocomprobante_cab.tipo_comp = pptocomprobante_det.tipo_comp
			AND pptocomprobante_det.numerotipo = pptocomprobante_cab.numerotipo
			AND pptocomprobante_cab.estado = 1
			AND (   pptocomprobante_det.valdebito > 0
			OR pptocomprobante_det.valcredito > 0)			   
			AND
			(pptocomprobante_cab.VIGENCIA=".$vigenciai." or pptocomprobante_cab.VIGENCIA=".$vigenciaf.")
			and(pptocomprobante_det.VIGENCIA=".$vigenciai." or pptocomprobante_det.VIGENCIA=".$vigenciaf.")
			and pptocomprobante_det.VIGENCIA=pptocomprobante_cab.VIGENCIA
			AND pptocomprobante_cab.fecha BETWEEN '' AND '$fechaf2'
			AND pptocomprobante_det.tipo_comp = 6 
			AND pptocomprobante_cab.tipo_comp = 6 		  
			AND pptocomprobante_det.cuenta = '".$cuenta."' 		  
			ORDER BY pptocomprobante_cab.fecha,pptocomprobante_det.tipo_comp, pptocomprobante_cab.numerotipo,pptocomprobante_det.cuenta";
	// echo "<br>".$sqlr3;
	$res=mysqli_query($linkbd,$sqlr3);
	$valorcdps=0;
	while($row =$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){$valorcdps+=($row[1]-$row[2]);}    
	$saldo=0;
	
	$saldo=$valorini+$valoradi-$valorred+$valorcred-$valorconcred+1;
	//echo "$saldo         ";
	// $saldo=$saldo-$valorcdps; 
	// echo "$valorini+$valoradi-$valorred+$valorcred-$valorconcred";
	//echo "<br>$saldo-$valorcdps";
	return $saldo;
}
function buscar_ruta($barrio)
{
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlr="Select ruta from servrutas_barrios where id_barrio='$barrio'";
	$res=mysqli_query($linkbd,$sqlr);
	while($r=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){$valor=$r[0];}
	return $valor;
}
function buscar_barrio($barrio)
{
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlr="Select nombre from servbarrios where id='$barrio'";
	$res=mysqli_query($linkbd,$sqlr);
	while($r=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){$valor=$r[0];}
	return $valor;
}
function buscar_servicios($codigo)
{
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlr="Select nombre from servservicios where codigo='$codigo'";
	$res=mysqli_query($linkbd,$sqlr);
	while($r=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){$valor=$r[0];}
	return $valor;	
}
function buscar_codcatservicios($idusuario)
{
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlr="Select codcatastral from servclientes where codigo='$idusuario'";
	$res=mysqli_query($linkbd,$sqlr);
	while($r=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){$valor=$r[0];}
	return $valor;
}
function buscar_barriodirecc($idcliente)
{
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlr="Select barrio,direccion from servclientes where codigo='$idcliente'";
	$res=mysqli_query($linkbd,$sqlr);
	$valor=[];
	while($r=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){$valor[0]=$r[0];$valor[1]=$r[1];}
	return $valor;
}
function buscar_usosuelo($estrato)
{
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlr="Select uso from servestratos where id='$estrato'";
	$res=mysqli_query($linkbd,$sqlr);
	while($r=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){$uso=$r[0];}
	$sqlr="select *from dominios where NOMBRE_DOMINIO='USO_SUELO' and valor_inicial='$uso' ";
	$res=mysqli_query($linkbd,$sqlr);	
	while($r=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){$valor=$r[1];}
	return $valor;	
}
function buscar_nomtercerosp($codigo)
{
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlr="Select servclientes.nombretercero from servclientes where codigo='$codigo'";
	$res=mysqli_query($linkbd,$sqlr);
	while($r=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){$valor=$r[0];}
	return $valor;	
}
function buscar_intereses($codigo)
{
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$sqlr="Select servclientes.intereses from servclientes where codigo='$codigo'";
	$res=mysqli_query($linkbd,$sqlr);
	while($r=$res instanceof \mysqli_result ? mysqli_fetch_row($res) : null){$valor=$r[0];}
	return $valor;	
 } 
 //Eliminar de una digitacion los caracteres ", ', ;
 function eliminar_comillas($texto)
 {
	 $norequeridos = ["\"", "'", ";"];
	 $sincomillas=str_replace($norequeridos, "", $texto);
	 return $sincomillas;	
 }

?>