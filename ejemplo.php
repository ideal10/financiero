<?php
$linkbd = conectar_v7();
$linkbd -> set_charset("utf8");

$data = [];
$sqlr = "SELECT * FROM estado_cuentas";
$result = mysqli_query($linkbd, $sqlr);
while($row = mysqli_fetch_array($result)) {
    array_push($data, $row[0]);
    array_push($data, json_decode($row[1]));
}

var_dump($data);



function generaReporteSinPagos($codcatastral,$vigusu1){
		$linkbd = conectar_v7();
		$linkbd -> set_charset("utf8");
		$_POST['var1'] = 0;
		$_POST['var2'] = 0;
		$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='BASE_PREDIAL' ";
		$res = mysqli_query($linkbd,$sqlr);
		while ($row = mysqli_fetch_row($res)){
			$_POST['basepredial'] = $row[0];
		}
		$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='BASE_PREDIALAMB' ";
		$res = mysqli_query($linkbd,$sqlr);
		while ($row = mysqli_fetch_row($res)){
			$_POST['basepredialamb'] = $row[0];
		}
		$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='NORMA_PREDIAL' ";
		$res = mysqli_query($linkbd,$sqlr);
		while ($row = mysqli_fetch_row($res)){
			$_POST['aplicapredial'] = $row[0];
		}
		$sqlr = "select valor_inicial,valor_final, tipo from dominios where nombre_dominio='DESC_INTERESES' ";
		$res = mysqli_query($linkbd,$sqlr);
		while ($row = mysqli_fetch_row($res)){
			$_POST['vigmaxdescint'] = $row[0];
			$_POST['porcdescint'] = $row[1];
			$_POST['aplicadescint'] = $row[2];
		}
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		$_POST['fechaav'] = $_POST['fecha'];
		$_POST['vigencia'] = $vigusu;
		$sqlr = "select *from tesotasainteres where vigencia=".$vigusu;
		$res = mysqli_query($linkbd,$sqlr);
		$r = mysqli_fetch_row($res);
		$tasam = array();
		$tasam[0] = $r[14];
		$tasam[1] = $r[15];
		$tasam[2] = $r[16];
		$tasam[3] = $r[17];
		$tasamoratoria[0] = 0;
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
		if($fecha[2] <= 3){
			$tasamoratoria[0] = $tasam[0];
		}else{
			if($fecha[2] <= 6){$tasamoratoria[0] = $tasam[1];}
			else{
				if($fecha[2] <= 9){$tasamoratoria[0] = $tasam[2];}
				else {$tasamoratoria[0] = $tasam[3];}
			}
		}
		$_POST['tasamora'] = $tasamoratoria[0];
		if($_POST['tasamora'] == 0){
			echo"<script>despliegamodalm('visible','2','LA TASA DE INTERES DE MORA ES CERO (0) POR FAVOR ACTUALIZAR EL VALOR');</script>";
		}
		$_POST['tasa'] = 0;
		$_POST['predial'] = 0;
		$_POST['descuento'] = 0;
		$condes = 0;
		//***** BUSCAR FECHAS DE INCENTIVOS
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
		$fechaactual = "$fecha[3]-$fecha[2]-$fecha[1]";
		$sqlr = "select * from tesodescuentoincentivo where vigencia='$vigusu' and ingreso='01' and estado='S'";
		$res = mysqli_query($linkbd,$sqlr);
		while($r = mysqli_fetch_row($res)){
			if($r[7]<=$fechaactual && $fechaactual <= $r[8]){
				$_POST['descuento'] = $r[2];
				$condes = 1;
			}elseif($fechaactual > $r[9] && $fechaactual <= $r[10]){
				$_POST['descuento'] = $r[3];
				$condes = 1;
			}
			elseif($fechaactual > $r[11] && $fechaactual <= $r[12]){
				$_POST['descuento'] = $r[4];
				$condes = 1;
			}elseif($fechaactual > $r[19] && $fechaactual <= $r[20]){
				$_POST['descuento'] = $r[16];
				$condes = 1;
			}elseif($fechaactual > $r[21] && $fechaactual <= $r[22]){
				$_POST['descuento'] = $r[17];
				$condes = 1;
			}elseif($fechaactual>$r[23] && $fechaactual <= $r[24] ){
				$_POST['descuento'] = $r[18];
				$condes = 1;
			}else{
				if($r[24] != "0000-00-00"){$ulfedes = explode("-",$r[24]);}
				elseif($r[22] != "0000-00-00"){$ulfedes = explode("-",$r[22]);}
				elseif($r[20] != "0000-00-00"){$ulfedes = explode("-",$r[20]);}
				elseif($r[12] != "0000-00-00"){$ulfedes = explode("-",$r[12]);}
				elseif($r[10] != "0000-00-00"){$ulfedes = explode("-",$r[10]);}
				else {$ulfedes = explode("-",$r[8]);}
			}
		}
		//**FINALIZA
		$sqlr = "select * from tesotasainteres where vigencia='$vigusu'";
		$res = mysqli_query($linkbd,$sqlr);
		$r = mysqli_fetch_row($res);
		$tasam = array();
		$tasam[0] = $r[14];
		$tasam[1] = $r[15];
		$tasam[2] = $r[16];
		$tasam[3] = $r[17];
		$tasamoratoria[0] = 0;
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaav'],$fecha);
		if($fecha[2] <= 3){$tasamoratoria[0] = $tasam[0];}
		else{
			if($fecha[2] <= 6){$tasamoratoria[0] = $tasam[1];}
			else{
				if($fecha[2] <= 9){$tasamoratoria[0] = $tasam[2];}
				else {$tasamoratoria[0] = $tasam[3];}
			}
		}
		$_POST['tasamora'] = $tasamoratoria[0];
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaav'],$fecha);
		$fechaactual = "$fecha[3]-$fecha[2]-$fecha[1]";
		$condes = 0;
		$sqlr = "select * from tesodescuentoincentivo where vigencia='$vigusu' and ingreso='01' and estado='S'";
		$res = mysqli_query($linkbd,$sqlr);
		while($r = mysqli_fetch_row($res)){
			if($r[7] <= $fechaactual && $fechaactual <= $r[8]){
				$_POST['descuento'] = $r[2];
				$condes = 1;
			}elseif($fechaactual > $r[9] && $fechaactual <= $r[10]){
				$_POST['descuento'] = $r[3];
				$condes = 1;
			}elseif($fechaactual > $r[11] && $fechaactual <= $r[12]){
				$_POST['descuento'] = $r[4];
				$condes = 1;
			}elseif($fechaactual > $r[19] && $fechaactual <= $r[20]){
				$_POST['descuento'] = $r[16];
				$condes = 1;
			}elseif($fechaactual > $r[21] && $fechaactual <= $r[22]){
				$_POST['descuento'] = $r[17];
				$condes = 1;
			}elseif($fechaactual > $r[23] && $fechaactual <= $r[24]){
				$_POST['descuento'] = $r[18];
				$condes = 1;
			}else{
				if($r[24] != "0000-00-00"){$ulfedes = explode("-",$r[24]);}
				elseif($r[22] != "0000-00-00"){$ulfedes = explode("-",$r[22]);}
				elseif($r[20] != "0000-00-00"){$ulfedes = explode("-",$r[20]);}
				elseif($r[12] != "0000-00-00"){$ulfedes = explode("-",$r[12]);}
				elseif($r[10] != "0000-00-00"){$ulfedes = explode("-",$r[10]);}
				else {$ulfedes = explode("-",$r[8]);}
			}
		}
		if($codcatastral != ''){
			$sqlr = "SELECT ord,tot FROM tesoprediosavaluos WHERE codigocatastral='$codcatastral' AND vigencia='$vigusu1'";
			$rowot = mysqli_fetch_row(mysqli_query($linkbd,$sqlr));
			$ord = $rowot[0];
			$tot = $rowot[1];
			$sqlr = "select * from tesopredios where cedulacatastral='$codcatastral' and ord='$ord'  and tot='$tot' ";
			$res = mysqli_query($linkbd,$sqlr);
			while($row = mysqli_fetch_row($res)){
				$_POST['catastral'] = $row[0];
				$_POST['ntercero'] = $row[6];
				$_POST['tercero'] = $row[5];
				$_POST['direccion'] = $row[7];
				$_POST['ha'] = $row[8];
				$_POST['mt2'] = $row[9];
				$_POST['areac'] = $row[10];
				$_POST['avaluo'] = number_format($row[11],2);
				$_POST['avaluo2'] = number_format($row[11],2);
				$_POST['vavaluo'] = $row[11];
				$_POST['tipop'] = $row[15];
				$_POST['rangos'] = $row[16];
				$tipopp = $row[15];
				$_POST['dtcuentas'][] = $row[1];
				$_POST['dvalores'][] = $row[5];
				$_POST['buscav'] = "";
				$sqlr2 = "select tasa from tesoprediosavaluos where vigencia='$vigusu' AND codigocatastral='$row[0]' ";
				$res2 = mysqli_query($linkbd,$sqlr2);
				while($row2 = mysqli_fetch_row($res2)){
					$_POST['tasa'] = $row2[0];
					$_POST['predial'] = ($row2[0]/1000)*$_POST['vavaluo'];
					$_POST['predial'] = number_format($_POST['predial'],2);
				}
			}
		}
		///******* aparicion campos
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
		$fechaactual = "$fecha[3]-$fecha[2]-$fecha[1]";
		$tasaintdiaria = ($_POST['tasamora']/100);
		$valoringreso[0] = 0;
		$valoringreso[1] = 0;
		$intereses[1] = 0;
		$intereses[0] = 0;
		$valoringresos = 0;
		$cuentavigencias = 0;
		$tdescuentos = 0;
		$baseant = 0;
		$npredialant = 0;
		$banderapre = 0;
		$co = "zebra1";
		$co2 = "zebra2";
		$sqlrxx="
		SELECT DISTINCT TB1.vigencia,TB1.codigocatastral,TB1.avaluo,TB1.pago,TB1.estado,TB1.tipopredio,TB1.estratos,TB1.areacon, TB1.tasa_bomberil
		FROM tesoprediosavaluos TB1
		WHERE TB1.codigocatastral = '$codcatastral'
		AND TB1.estado = 'S'
		AND TB1.pago = 'N'
		ORDER BY TB1.vigencia ASC";
		$resxx = mysqli_query($linkbd,$sqlrxx);
		$cuentavigencias = mysqli_num_rows($resxx);
		$sqlr="
		SELECT DISTINCT TB1.vigencia,TB1.codigocatastral,TB1.avaluo,TB1.pago,TB1.estado,TB1.tipopredio,TB1.estratos,TB1.areacon, TB1.tasa_bomberil
		FROM tesoprediosavaluos TB1
		WHERE TB1.codigocatastral = '$codcatastral'
		AND TB1.estado = 'S'
		AND (TB1.pago = 'N' OR TB1.pago = 'P' OR TB1.pago = 'S')
		ORDER BY TB1.vigencia ASC ";
		$res = mysqli_query($linkbd,$sqlr);
		$cv = 0;
		$xpm = 0;
        $sq="select interespredial, cobro_ambiental, cobro_bomberil  from tesoparametros ";
        $result=mysqli_query($linkbd,$sq);
        $rw=mysqli_fetch_row($result);
        $interespredial=$rw[0];
        $_POST['cobro_ambiental'] = $rw[1];
        $_POST['cobro_bomberil'] = $rw[2];
		$sq = "select interespredial from tesoparametros ";
		$result = mysqli_query($linkbd,$sq);
		$rw = mysqli_fetch_row($result);
		$interespredial = $rw[0];
		while($r = mysqli_fetch_row($res)){
			$banderapre++;
			$otros = 0;
			$sqlr2 = "select IF(tasa='-1',0,tasa) from tesoprediosavaluos where vigencia='$r[0]' and codigocatastral='$r[1]' " ;
			$res2 = mysqli_query($linkbd,$sqlr2);
			$row2 = mysqli_fetch_row($res2);
			$base = $r[2];
			$valorperiodo = $base*($row2[0]/1000);
			$tasav = $row2[0];
			$predial = round($base*($row2[0]/1000),2);
			//**validacion normatividad predial ****
			if($_POST['aplicapredial'] == 'S'){
				$sqlrp="select distinct * from tesoprediosavaluos where tesoprediosavaluos.codigocatastral='$r[1]' and vigencia=".($r[0]-1)." ";
				$respr = mysqli_query($linkbd,$sqlrp);
				$rowpr = mysqli_fetch_row($respr);
				$baseant = 0;
				$estant = $rowpr[3];
				$baseant = $rowpr[2]+0;
				$predialant = $baseant*($rowpr[10]/1000);
				$areaanterior = $rowpr[9];
				if($estant == 'S'){
					$sqlrav="select distinct tesoliquidapredial_det.predial,tesoliquidapredial_det.avaluo from tesoliquidapredial_det,tesoliquidapredial where tesoliquidapredial_det.idpredial=tesoliquidapredial.idpredial and tesoliquidapredial.codigocatastral='$_POST[codcat]' and tesoliquidapredial.estado='P' AND tesoliquidapredial_det.vigliquidada='".($r[0]-1)."'";
					$resav = mysqli_query($linkbd,$sqlrav);
					while($rowav = mysqli_fetch_row($resav)){
						if($predialant < ($rowav[0]*2)){
							$baseant = $rowav[1] + 0;
							$predialant = $rowav[0] + 0;
						}
					}
				}else{
					$baseant = $rowpr[2] + 0;
					$predialant = $baseant*($rowpr[10]/1000);
				}
				if ($baseant <= 0){
					//echo "<br>bas ".$baseant;
				}else{
					if(($predialant > ($npredialant*2)) && ($npredialant > 0)){
						$predialant = $npredialant;
					}
					if($predial > ($predialant*2) && $r[7] == $areaanterior){
						$predial = $predialant*2;
					}
				}
				$npredialant = $predial;
			}
			$valoringresos = 0;
			$sidescuentos = 0;
			//****buscar en el concepto del ingreso *******
			$intereses = array();
			$valoringreso = array();
			//Inicializando intereses a cero
			$intereses[0] = 0;
			$intereses[1] = 0;
			$in = 0;
			if($cuentavigencias > 1){
				if($vigusu == $r[0] && ($_POST['descuento'] > 0 or $condes == 1)){
					$pdescuento = $_POST['descuento']/100;
					$tdescuentos+= round(($predial)*$pdescuento,0);
				}elseif ($interespredial == 'inicioanio'){
					//Si se cuentan los dias desde el principio del año
					$fechaini = mktime(0,0,0,1,1,$r[0]);
					$fechafin = mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
					$difecha = $fechafin-$fechaini;
					$vigenciacobro = $fecha[3];
					$diasd = $difecha/(24*60*60);
					$diasd = floor($diasd);
					$totalintereses = 0;
				}else{
					//Si se cuentan los dias desde el principio del año
					$sqlrfd = "SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
					$resfd = mysqli_query($linkbd,$sqlrfd);
					$rowfd = mysqli_fetch_row($resfd);
					if($rowfd[24] != "0000-00-00"){$ulfedes01 = $rowfd[24];}
					elseif($rowfd[22] != "0000-00-00"){$ulfedes01 = $rowfd[22];}
					elseif($rowfd[20] != "0000-00-00"){$ulfedes01 = $rowfd[20];}
					elseif($rowfd[12] != "0000-00-00"){$ulfedes01 = $rowfd[12];}
					elseif($rowfd[10] != "0000-00-00"){$ulfedes01 = $rowfd[10];}
					else {$ulfedes01=$rowfd[8];}
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y',strtotime($ulfedes01)),$fechafd);
					$fechainiciocobro = $fecha[2];
					$vigenciacobro = $fecha[3];
					$diascobro = $fecha[1];
					$fechaini = mktime(0,0,0,$fechafd[2],$fechafd[1],$fechafd[3]);
					$fechafin = mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
					$difecha = $fechafin - $fechaini;
					if($difecha < '0'){
						$ulfedes01 = $rowfd[7];
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y',strtotime($ulfedes01)),$fechafd);
						$fechainiciocobro = $fecha[2];
						$vigenciacobro = $fecha[3];
						$diascobro = $fecha[1];
						$fechaini = mktime(0,0,0,$fechafd[2],$fechafd[1],$fechafd[3]);
						$fechafin = mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
						$difecha = $fechafin - $fechaini;
					}
					$diasd = $difecha/(24*60*60);
					$diasd = floor($diasd);
					$totalintereses = 0;
				}
			}else{
				//********* si solo debe la actual vigencia
				$diasd = 0;
				$totalintereses = 0;
				$tdescuentos = 0;
				$sidescuentos = 1;
				if($vigusu == $r[0] && ($_POST['descuento'] > 0 or $condes == 1)){
					$pdescuento = $_POST['descuento']/100;
					$tdescuentos+= round(($predial)*$pdescuento,0);
				}elseif ($interespredial == 'inicioanio'){
					//Si se cuentan los dias desde el principio del año
					$fechaini = mktime(0,0,0,1,1,$r[0]);
					$fechafin = mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
					$difecha = $fechafin-$fechaini;
					$diasd = $difecha/(24*60*60);
					$diasd = floor($diasd);
					$totalintereses = 0;
				}else{
					 //Si se cuentan los dias desde el principio del año
					$sqlrfd = "SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
					$resfd = mysqli_query($linkbd,$sqlrfd);
					$rowfd=mysqli_fetch_row($resfd);
					if($rowfd[24] != "0000-00-00"){$ulfedes01 = $rowfd[24];}
					elseif($rowfd[22] != "0000-00-00"){$ulfedes01 = $rowfd[22];}
					elseif($rowfd[20] != "0000-00-00"){$ulfedes01 = $rowfd[20];}
					elseif($rowfd[12] != "0000-00-00"){$ulfedes01 = $rowfd[12];}
					elseif($rowfd[10] != "0000-00-00"){$ulfedes01 = $rowfd[10];}
					else {$ulfedes01 = $rowfd[8];}
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y',strtotime($ulfedes01)),$fechafd);
					$fechainiciocobro = $fecha[2];
					$vigenciacobro = $fecha[3];
					$diascobro = $fecha[1];
					$fechaini = mktime(0,0,0,$fechafd[2],$fechafd[1],$fechafd[3]);
					$fechafin = mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
					$difecha = $fechafin - $fechaini;
					if($difecha < '0'){
						$ulfedes01 = $rowfd[7];
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y',strtotime($ulfedes01)),$fechafd);
						$fechainiciocobro = $fecha[2];
						$vigenciacobro = $fecha[3];
						$diascobro = $fecha[1];
						$fechaini = mktime(0,0,0,$fechafd[2],$fechafd[1],$fechafd[3]);
						$fechafin = mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
						$difecha = $fechafin-$fechaini;
					}
					$diasd = $difecha/(24*60*60);
					$diasd = floor($diasd);
					$totalintereses=0;

				}
			}
			$y1 = 12;
			$diascobro1 = 0;
			if($vigenciacobro == $r[0]){
				$y1 = $fechainiciocobro;
				$diascobro1 = $diascobro;
			}
			$sqlr2="select *from tesoingresos_predial_det where codigo='01' and modulo='4' and  estado='S' AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = '01' and modulo='4' and  estado='S')";
			$res3 = mysqli_query($linkbd,$sqlr2);
			while($r3 = mysqli_fetch_row($res3)){
				if($r3[5] > 0 && $r3[5] < 100){
					if($r3[2] == '26'){
                        if($r[0] >= $_POST['cobro_bomberil']){
                            $tasa_bomberil = 0;
                            if(intVal($r[8]) >= 1){
                                $tasa_bomberil = $r[8];
                            }else{
                                $tasa_bomberil = $r3[5];
                            }

                            if( $_POST['basepredial'] == 1){
                                $valoringreso[0]=round($base*($tasa_bomberil/1000),0);
                                $valoringresos+=round($base*($tasa_bomberil/1000),0);
                            }
                            if( $_POST['basepredial'] == 2){
                                $valoringreso[0] = round($predial*($tasa_bomberil/100),0);
                                $valoringresos+= round($predial*($tasa_bomberil/100),0);
                            }
                            $totdiastri = 0;
                            //Antes del 2017 se cobran intereses trimestrales
                            $vig = $vigenciacobro-$r[0];
                            $vigcal = $r[0];
                            for($j=0; $j <= $vig; $j++){
                                //Se consultan los interes de la vigencia por mes
                                $sqlintereses = "SELECT inmopri,inmoseg,inmoter,inmocua,inmoquin,inmosex,inmosep,inmooct,inmonov,inmodec,inmoonc,inmodoc from tesotasainteres WHERE vigencia = '".$vigcal."'";
                                $resinteres = mysqli_query($linkbd,$sqlintereses);
                                $rowinteres = mysqli_fetch_row($resinteres);
                                $x1 = 3;
                                for($i = 1; $i <= $y1 ; $i++){
                                    if($interespredial!='inicioanio'){
                                        $sqlrfd = "SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
                                        $resfd = mysqli_query($linkbd,$sqlrfd);
                                        $rowfd = mysqli_fetch_row($resfd);
                                        if($rowfd[24] != "0000-00-00"){$ulfedes01 = $rowfd[24];}
                                        elseif($rowfd[22] != "0000-00-00"){$ulfedes01 = $rowfd[22];}
                                        elseif($rowfd[20] != "0000-00-00"){$ulfedes01 = $rowfd[20];}
                                        elseif($rowfd[12] != "0000-00-00"){$ulfedes01 = $rowfd[12];}
                                        elseif($rowfd[10] != "0000-00-00"){$ulfedes01 = $rowfd[10];}
                                        else {$ulfedes01=$rowfd[8];}
                                        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y',strtotime($ulfedes01)),$fechafd);
                                        $fechainiciocobro = $fecha[2];
                                        $vigenciacobro = $fecha[3];
                                        $diascobro = $fecha[1];
                                        $fechaini = mktime(0,0,0,$fechafd[2],$fechafd[1],$fechafd[3]);
                                        $fechafin = mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
                                        $difecha = $fechafin - $fechaini;
                                        if($difecha < '0'){
                                            $rowinteres[$i-1] = 0;
                                        }
                                    }
                                    if($interespredial != 'inicioanio'){
                                        $sqlrfd="SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
                                        $resfd = mysqli_query($linkbd,$sqlrfd);
                                        $rowfd = mysqli_fetch_assoc($resfd);
                                        if($rowfd['fechafin4'] != "0000-00-00"){$ulfedes01 = $rowfd['fechafin4'];}
                                        elseif($rowfd['fechafin5'] != "0000-00-00"){$ulfedes01 = $rowfd['fechafin5'];}
                                        elseif($rowfd['fechafin6'] != "0000-00-00"){$ulfedes01 = $rowfd['fechafin6'];}
                                        elseif($rowfd['fechafin3'] != "0000-00-00"){$ulfedes01 = $rowfd['fechafin3'];}
                                        elseif($rowfd['fechafin2'] != "0000-00-00"){$ulfedes01 = $rowfd['fechafin2'];}
                                        else {$ulfedes01 = $rowfd['fechafin1'];}
                                        $mesesIntereses = explode('-',$ulfedes01);
                                        if($i <= $mesesIntereses[1]){continue;}
                                    }
                                    $numdias = cal_days_in_month(CAL_GREGORIAN, $i, $vigcal);
                                    $totdiastri+= $numdias;
                                    if($i == $fechainiciocobro && $vigcal == $fechafd[3]){$numdias=$diascobro1;}
                                    if($vigcal > '2006' && $vigcal < '2017'){
                                        if($i % 3 == 0){
                                            $intereses[0]+= round(($valoringreso[0]*$totdiastri*($rowinteres[$i-$x1]/100))/365,0);
                                            $totdiastri = 0;
                                            $x1+= 2;
                                        }
                                    }elseif($vigcal == '2017'){
                                        if($i <= 7){
                                            if($i % 3 == 0){
                                                $intereses[0]+= round(($valoringreso[0]*$totdiastri*($rowinteres[$i-$x1]/100))/365,0);
                                                $totdiastri = 0;
                                                $x1+=2;
                                            }
                                        }else{
                                            $totdiastri = $numdias;
                                            $intereses[0]+= round(($valoringreso[0]*$totdiastri*($rowinteres[$i-1]/100))/365,0);
                                        }
                                    }else{
                                            $totdiastri = $numdias;
                                            $intereses[0]+= round(($valoringreso[0]*$totdiastri*($rowinteres[$i-1]/100))/365,0);
                                    }
                                }
                                $vigcal+= 1;
                            }
                            $totalintereses+= $intereses[0];
                        }
				}
				if($r3[2] == '24'){
					if( $_POST['basepredialamb'] == 1){
						$valoringreso[1] = round($base*($r3[5]/1000),0)-($base*($r3[5]/1000)*($_POST['deduccion']/100));
						$valoringresos+= round($base*($r3[5]/1000),0)-($base*($r3[5]/1000)*($_POST['deduccion']/100));
					}
					if( $_POST['basepredialamb'] == 2){
						$valoringreso[1] = round($predial*($r3[5]/100),0);
						$valoringresos+= round($predial*($r3[5]/100),0);
					}
					$totdiastri = 0;
					//Antes del 2017 se cobran intereses trimestrales
					$vig = $vigenciacobro - $r[0];
					$vigcal = $r[0];
						for($j=0; $j <= $vig; $j++){
							$sqlintereses = "SELECT inmopri,inmoseg,inmoter,inmocua,inmoquin,inmosex,inmosep,inmooct,inmonov,inmodec,inmoonc,inmodoc from tesotasainteres WHERE vigencia = '".$vigcal."'";
							$resinteres = mysqli_query($linkbd,$sqlintereses);
							$rowinteres = mysqli_fetch_row($resinteres);
							$x1 = 3;
							for($i = 1; $i <= $y1 ; $i++){
								if($interespredial != 'inicioanio'){
									$sqlrfd = "SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
									$resfd = mysqli_query($linkbd,$sqlrfd);
									$rowfd = mysqli_fetch_row($resfd);
									if($rowfd[24] != "0000-00-00"){$ulfedes01 = $rowfd[24];}
									elseif($rowfd[22] != "0000-00-00"){$ulfedes01 = $rowfd[22];}
									elseif($rowfd[20] != "0000-00-00"){$ulfedes01 = $rowfd[20];}
									elseif($rowfd[12] != "0000-00-00"){$ulfedes01 = $rowfd[12];}
									elseif($rowfd[10] != "0000-00-00"){$ulfedes01 = $rowfd[10];}
									else {$ulfedes01 = $rowfd[8];}
									preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y',strtotime($ulfedes01)),$fechafd);
									$fechainiciocobro = $fecha[2];
									$vigenciacobro = $fecha[3];
									$diascobro = $fecha[1];
									$fechaini = mktime(0,0,0,$fechafd[2],$fechafd[1],$fechafd[3]);
									$fechafin = mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
									$difecha = $fechafin - $fechaini;
									if($difecha < '0'){$rowinteres[$i-1] = 0;}
								}
								$numdias = cal_days_in_month(CAL_GREGORIAN, $i, $vigcal);
								$totdiastri+= $numdias;
								if($i == $fechainiciocobro && $vigcal == $fechafd[3]){$numdias = $diascobro1;}
								if($vigcal < '2017'){
									if($i % 3 == 0){
										$intereses[1]+= round(($valoringreso[1]*$totdiastri*($rowinteres[$i-$x1]/100))/365,0);
										$totdiastri = 0;
										$x1+= 2;
									}
								}elseif($vigcal == '2017'){
									if($i <= 7){
										if($i % 3 == 0){
											$intereses[1]+= round(($valoringreso[1]*$totdiastri*($rowinteres[$i-$x1]/100))/365,0);
											$totdiastri = 0;
											$x1+= 2;
										}
									}else{
										$totdiastri = $numdias;
										$intereses[1]+= round(($valoringreso[1]*$totdiastri*($rowinteres[$i-1]/100))/365,0);
									}
								}else{
										$totdiastri = $numdias;
										$intereses[1]+= round(($valoringreso[1]*$totdiastri*($rowinteres[$i-1]/100))/365,0);
								}
							}
							$vigcal+= 1;
						}
						$totalintereses+= $intereses[1];
					}
				}
			}
			$otros+= $valoringresos;
			$ipredial = 0;
			$totdiastri = 0;
			//Antes del 2017 se cobran intereses trimestrales
			$vig = $vigenciacobro - $r[0];
			$vigcal = $r[0];
			for($j=0; $j <= $vig; $j++){
				$sqlintereses = "SELECT inmopri,inmoseg,inmoter,inmocua,inmoquin,inmosex,inmosep,inmooct,inmonov,inmodec,inmoonc,inmodoc from tesotasainteres WHERE vigencia = '".$vigcal."'";
				$resinteres = mysqli_query($linkbd,$sqlintereses);
				$rowinteres = mysqli_fetch_row($resinteres);
				$x1 = 3;
				for($i = 1; $i <= $y1 ; $i++){
					if($interespredial!='inicioanio'){
						$sqlrfd="SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
						$resfd=mysqli_query($linkbd,$sqlrfd);
						$rowfd=mysqli_fetch_row($resfd);
						/* if($rowfd[24]!="0000-00-00"){$ulfedes01=$rowfd[24];}
						elseif($rowfd[22]!="0000-00-00"){$ulfedes01=$rowfd[22];}
						elseif($rowfd[20]!="0000-00-00"){$ulfedes01=$rowfd[20];}
						elseif($rowfd[12]!="0000-00-00"){$ulfedes01=$rowfd[12];}
						elseif($rowfd[10]!="0000-00-00"){$ulfedes01=$rowfd[10];}
						else {$ulfedes01=$rowfd[8];} */

						if($rowfd[24]!="0000-00-00"){$ulfedes01=$rowfd[24];}
						elseif($rowfd[23]!="0000-00-00"){$ulfedes01=$rowfd[23];}
						elseif($rowfd[22]!="0000-00-00"){$ulfedes01=$rowfd[22];}
						elseif($rowfd[21]!="0000-00-00"){$ulfedes01=$rowfd[21];}
						elseif($rowfd[20]!="0000-00-00"){$ulfedes01=$rowfd[20];}
						elseif($rowfd[19]!="0000-00-00"){$ulfedes01=$rowfd[19];}
						elseif($rowfd[12]!="0000-00-00"){$ulfedes01=$rowfd[12];}
						elseif($rowfd[11]!="0000-00-00"){$ulfedes01=$rowfd[11];}
						elseif($rowfd[10]!="0000-00-00"){$ulfedes01=$rowfd[10];}
						elseif($rowfd[9]!="0000-00-00"){$ulfedes01=$rowfd[9];}
						elseif($rowfd[8]!="0000-00-00"){$ulfedes01=$rowfd[8];}
						else {$ulfedes01=$rowfd[7];}

						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y',strtotime($ulfedes01)),$fechafd);
						$fechainiciocobro=$fecha[2];
						$vigenciacobro=$fecha[3];
						$diascobro=$fecha[1];
						$fechaini=mktime(0,0,0,$fechafd[2],$fechafd[1],$fechafd[3]);
						$fechafin=mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
						$difecha=$fechafin-$fechaini;
						if($difecha<'0'){
							$rowinteres[$i-1]=0;
						}
					}
					/* if($interespredial != 'inicioanio'){
						$sqlrfd = "SELECT * FROM tesodescuentoincentivo WHERE vigencia='$r[0]' AND estado='S'";
						$resfd = mysqli_query($linkbd,$sqlrfd);
						$rowfd = mysqli_fetch_row($resfd);
						if($rowfd[24] != "0000-00-00"){$ulfedes01 = $rowfd[24];}
						elseif($rowfd[22] != "0000-00-00"){$ulfedes01 = $rowfd[22];}
						elseif($rowfd[20] != "0000-00-00"){$ulfedes01 = $rowfd[20];}
						elseif($rowfd[12] != "0000-00-00"){$ulfedes01 = $rowfd[12];}
						elseif($rowfd[10] != "0000-00-00"){$ulfedes01 = $rowfd[10];}
						else {$ulfedes01 = $rowfd[8];}
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", date('d/m/Y',strtotime($ulfedes01)),$fechafd);
						$fechainiciocobro = $fecha[2];
						$vigenciacobro = $fecha[3];
						$diascobro = $fecha[1];
						$fechaini = mktime(0,0,0,$fechafd[2],$fechafd[1],$fechafd[3]);
						$fechafin = mktime(0,0,0,$fecha[2],$fecha[1],$fecha[3]);
						$difecha = $fechafin - $fechaini;
						if($difecha < '0'){$rowinteres[$i-1] = 0;}
					} */
					$numdias = cal_days_in_month(CAL_GREGORIAN, $i, $vigcal);
					$totdiastri += $numdias;
					if($i == $fechainiciocobro && $vigcal == $fechafd[3]){$numdias = $diascobro1;}
					if($vigcal < '2017'){
						if($i % 3 == 0){
							$ipredial+= round(($predial*$totdiastri*($rowinteres[$i-$x1]/100))/365,0);
							$totdiastri = 0;
							$x1+= 2;
						}
					}elseif($vigcal == '2017'){
						if($i <= 7){
							if($i % 3 == 0){
								$ipredial+= round(($predial*$totdiastri*($rowinteres[$i-$x1]/100))/365,0);
								$totdiastri = 0;
								$x1+= 2;
							}
						}else{
							$totdiastri = $numdias;
							$ipredial+= round(($predial*$totdiastri*($rowinteres[$i-1]/100))/365,0);

						}
					}else{
						$totdiastri = $numdias;
						$ipredial+= round(($predial*$totdiastri*($rowinteres[$i-1]/100))/365,0);
					}
				}
				$vigcal+= 1;
			}
			$chk= '';
			$ch = esta_en_array($_POST['dselvigencias'], $r[0]);
			if($ch == 1){$chk=" checked";}
			$descipred = 0;
			if($r[0] <= $_POST['vigmaxdescint'] && $_POST['aplicadescint'] == 'S')
			{
				$descipred = $ipredial*($_POST['porcdescint']/100)+$intereses[0]*($_POST['porcdescint']/100)+$intereses[1]*($_POST['porcdescint']/100);
			}
			$totalpredial = round($predial+$otros+$totalintereses-$descipred+$ipredial,0);
			$totalpagar = round($totalpredial- round($tdescuentos,0),0);
			$sqlrat = "SELECT TB1.idpredial FROM tesoliquidapredial_det TB1, tesoliquidapredial TB2 WHERE TB1.idpredial=TB2.idpredial AND TB2.codigocatastral='$r[1]' AND TB1.vigliquidada='$r[0]' AND TB2.estado='S'";
			$resat = mysqli_fetch_row(mysqli_query($linkbd,$sqlrat));
			if($resat[0] != ""){
				$varcol = 'resaltar01';
				$clihis = "onDblClick='hisliquidacion(\"$resat[0]\");'";
				$titvig = "title='Periodo con Liquidación vigente Nº $resat[0]'";
				$_POST['var1'] = $resat[0];
			}else{
				$sqlrat2 = "SELECT TB1.id_auto FROM tesoautorizapredial_det TB1, tesoautorizapredial TB2 WHERE TB1.id_auto=TB2.id_auto AND TB2.codcatastral='$r[1]' AND TB1.vigencia='$r[0]' AND TB2.estado='S'";
				$resat2 = mysqli_fetch_row(mysqli_query($linkbd,$sqlrat2));
				if($resat2[0] != "")
				{
					$varcol = 'resaltar01';
					$clihis = "onDblClick='hisautorizacion(\"$resat2[0]\");'";
					$titvig = "title='Periodo con Autorización de Liquidación vigente Nº $resat2[0]'";
					$_POST['var2'] = $resat2[0];
				}else{$varcol=$co; $clihis=""; $titvig="";}
			}
			if($r[3]=="N"){
				$tipopredio = $_POST['tipop'];
				$arreglofinal[] = Array("catastro" => $r[1],
				"tercero" => $_POST['tercero'],
				"ntercero" => $_POST['ntercero'],
				"predial" => $predial,
				"ipredial" =>$ipredial,
				"descipred" => $descipred,
				"bomberil" => $valoringreso[0],
				"ibomberil" => $intereses[0],
				"ambiental" => $valoringreso[1],
				"iambiental" => $intereses[1],
				"descuentos" => $tdescuentos,
				"total" => $totalpagar,
				"tipopredio" => $tipopredio,
				"vigencia" => $r[0]);
			}
		}
		//***terminacion campos
		return $arreglofinal;
	}
