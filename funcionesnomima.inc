<?php
	function traercuentapresu2($tipo,$cc,$vigencia)//ANTIGUO PRESUPUESTO
	{
		$linkbd=conectar_v7();
		$sqlr="SELECT cuentapres FROM humvariables_det WHERE codigo='$tipo' AND cc='$cc' AND estado='S' AND vigencia='$vigencia'";
		$res= mysqli_query($linkbd,$sqlr);
		$r=mysqli_fetch_row($res);
		return $r[0];
	}
	function traercuentapresu($tipo,$cc,$vigencia,$sector)//ANTIGUO PRESUPUESTO
	{
		$linkbd=conectar_v7();
		if($sector!='')
		{
			if($sector=='PR'){$tpf='privado';}
			else {$tpf='publico';}
			$adic="AND sector='$tpf'";
		}
		else{$adic="";}
		$sqlr="SELECT cuentapres FROM humparafiscales_det WHERE codigo='$tipo' AND cc='$cc' AND estado='S' AND vigencia='$vigencia' $adic";
		$res= mysqli_query($linkbd,$sqlr);
		$r=mysqli_fetch_row($res);
		return $r[0];
	}
	function buscaporcentajeparafiscal($codigo, $tipo)//ANTIGUO PRESUPUESTO
	{
		$linkbd=conectar_v7();
		$sqlr="SELECT porcentaje FROM humparafiscales WHERE tipo='$tipo' AND estado='S' AND codigo='$codigo'";
		$resp = mysqli_query($linkbd,$sqlr);
		$row =mysqli_fetch_row($resp);
		return $row[0];
	}
	function buscavariblespagonomina($codigo)//ANTIGUO PRESUPUESTO
	{
		$linkbd=conectar_v7();
		$sql="SELECT nombre FROM humvariables WHERE codigo='$codigo'";
		$res=mysqli_query($linkbd,$sql);
		$row = mysqli_fetch_row($res);
		return $row[0];
	}
	function buscaporcentajeparafiscalindividual($codfun, $tipo)//ya se dejo de usar
	{
		$linkbd=conectar_v7();
		switch ($tipo)
		{
			case 'SF': $nompara="item = 'PORSF'";break;
			case 'SE': $nompara="item = 'PORSE'";break;
			case 'PF': $nompara="item = 'PORPF'";break;
			case 'PE': $nompara="item = 'PORPE'";break;
			case 'CCF': $nompara="item = 'PORCCF'";break;
			case 'ICBF': $nompara="item = 'PORICBF'";break;
			case 'SENA': $nompara="item = 'PORSENA'";break;
			case 'INTE': $nompara="item = 'PORINTE'";break;
			case 'ESAP': $nompara="item = 'PORESAP'";break;
		}
		$sqlrfun="
		SELECT  GROUP_CONCAT(descripcion ORDER BY CONVERT(codrad, SIGNED INTEGER) SEPARATOR '<->')
		FROM hum_funcionarios 
		WHERE ($nompara) AND estado='S' AND codfun='$codfun'
		GROUP BY codfun
		ORDER BY CONVERT(codfun, SIGNED INTEGER)";
		$resp = mysqli_query($linkbd,$sqlrfun);
		$row = mysqli_fetch_row($resp);
		return $row[0];
	}


	function buscacuentapresupuestalccp($tipo,$codfun,$modo,$mpension)
	{
		$linkbd=conectar_v7();
		$tipmov='';
		$sqlrfun="
		SELECT  GROUP_CONCAT(descripcion ORDER BY CONVERT(codrad, SIGNED INTEGER) SEPARATOR '<->')
		FROM hum_funcionarios 
		WHERE (item = 'TVINCULACION' OR item = 'TPRESUPUESTO' OR item = 'TPRESUPUESTOPARA') AND estado='S' AND codfun='$codfun'
		GROUP BY codfun
		ORDER BY CONVERT(codfun, SIGNED INTEGER)";
		$respfun = mysqli_query($linkbd,$sqlrfun);
		$rowfun =mysqli_fetch_row($respfun);
		$tipos = explode('<->', $rowfun[0]);
		if($modo=='1')
		{
			if($tipos[0]=='T')
			{
				if($tipos[1]=='F'){$sqlr1="SELECT funtemporal FROM ccpethumvariables WHERE codigo='$tipo'";$tipmov='FT';}
				else {$sqlr1="SELECT invtemporal FROM ccpethumvariables WHERE codigo='$tipo'";$tipmov='IT';}
			}
			else
			{
				if($tipos[1]=='F'){$sqlr1="SELECT funcionamiento FROM ccpethumvariables WHERE codigo='$tipo'";$tipmov='F';}
				else {$sqlr1="SELECT inversion FROM ccpethumvariables WHERE codigo='$tipo'";$tipmov='IN';}
			}
		}
		else
		{
			//if($mpension=='PR'){$mpension='privado';}
			//elseif($mpension=='PB'){$mpension='publico';}
			if($mpension!='N/A'){$mpension='privado';}
			if($tipos[0]=='T')
			{
				if($tipos[2]=='F')
				{
					$sqlr1="SELECT funcionamientotemp FROM humparafiscalesccpet_det WHERE codigo='$tipo' AND sector='$mpension' AND estado='S'";
					$tipmov='FT';
				}
				else 
				{
					$sqlr1="SELECT inversiontemp FROM humparafiscalesccpet_det WHERE codigo='$tipo' AND sector='$mpension' AND estado='S'";
					$tipmov='IT';
				}
			}
			else
			{
				if($tipos[2]=='F')
				{
					$sqlr1="SELECT funcionamiento FROM humparafiscalesccpet_det WHERE codigo='$tipo' AND sector='$mpension' AND estado='S'";
					$tipmov='F';
				}
				else 
				{
					$sqlr1="SELECT inversion FROM humparafiscalesccpet_det WHERE codigo='$tipo' AND sector='$mpension' AND estado='S'";
					$tipmov='IN';
				}
			}
		}
		$res1= mysqli_query($linkbd,$sqlr1);
		$row1=mysqli_fetch_row($res1);
		$sqlr2="SELECT cuenta_p FROM ccpetcuentas_concepto_contable WHERE concepto_cont='$row1[0]' AND tipo='$tipmov' AND estado='S'";
		$res2= mysqli_query($linkbd,$sqlr2);
		$row2=mysqli_fetch_row($res2);
		if($row2[0]=='')
		{
			echo "$codfun($tipo)($tipos[0])($tipmov)($row2[0]) - ";
		}
		return $row2[0];
	}
	function buscartipovinculacion($codfun)
	{
		$linkbd=conectar_v7();
	
		return $r[0];
	}
	function porcentajearl($codfun)
	{
		$linkbd=conectar_v7();
		$sqlrfun="
		SELECT  GROUP_CONCAT(descripcion ORDER BY CONVERT(codrad, SIGNED INTEGER) SEPARATOR '<->')
		FROM hum_funcionarios 
		WHERE (item = 'NIVELARL') AND estado='S'  AND codfun='$codfun'
		GROUP BY codfun
		ORDER BY CONVERT(codfun, SIGNED INTEGER)";
		$respfun = mysqli_query($linkbd,$sqlrfun);
		$rowfun =mysqli_fetch_row($respfun);
		$sqlr="SELECT tarifa FROM hum_nivelesarl WHERE id='$rowfun[0]'";
		$res = mysqli_query($linkbd,$sqlr);
		$r =mysqli_fetch_row($res);
		return $r[0];
	}
	function porcentajeparafiscales($codfun,$parafiscal)
	{
		$linkbd=conectar_v7();
		$sqlrfun="
		SELECT  GROUP_CONCAT(descripcion ORDER BY CONVERT(codrad, SIGNED INTEGER) SEPARATOR '<->')
		FROM hum_funcionarios 
		WHERE (item = 'NIVELARL') AND estado='S'  AND codfun='$codfun'
		GROUP BY codfun
		ORDER BY CONVERT(codfun, SIGNED INTEGER)";
		$respfun = mysqli_query($linkbd,$sqlrfun);
		$rowfun =mysqli_fetch_row($respfun);
		$sqlr="SELECT tarifa FROM hum_nivelesarl WHERE id='$rowfun[0]'";
		$res = mysqli_query($linkbd,$sqlr);
		$r =mysqli_fetch_row($res);
		return $r[0];
	}

?>
