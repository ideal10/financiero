<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	session_start();
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");

	$scroll = $_GET['scrtop'];
	$totreg = $_GET['totreg'];
	$idcta = $_GET['idcta'];
	$altura = $_GET['altura'];

	$filtro1 = $_GET['filtro1'] == '' ? '' : $_GET['filtro1'];
	$filtro2 = $_GET['filtro2'] == '' ? '' : $_GET['filtro2'];
	$filtro3 = $_GET['filtro3'] == '' ? '' : $_GET['filtro3'];
	$filtro4 = $_GET['filtro4'] == '' ? '' : $_GET['filtro4'];
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>

        <link href="css/tabs2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
        <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>

		<script>
			function validar(){document.form2.submit();}
			function pdf(){
				document.form2.action="teso-pdfrecaja01.php";
				document.form2.target="_BLANK";
				document.form2.submit();
				document.form2.action="";
				document.form2.target="";
			}
			function adelante(scrtop, numpag, limreg, filtro1, filtro2, filtro3, filtro4){
				if(parseFloat(document.form2.ncomp.value)<parseFloat(document.form2.maximo.value)){
					document.form2.oculto.value=1;
					if(document.getElementById('codrec').value!=""){
						document.getElementById('codrec').value=""
					}
					document.form2.ncomp.value=parseFloat(document.form2.ncomp.value)+1;
					document.form2.idcomp.value=parseFloat(document.form2.idcomp.value)+1;
					location.href="teso-recibocajaver.php?idrecibo="+document.form2.idcomp.value+"&scrtop="+scrtop+"&numpag="+numpag+"&limreg="+limreg+"&filtro1="+filtro1+"&filtro2="+filtro2+"&filtro3="+filtro3+"&filtro4="+filtro4;
				}
			}
			function atrasc(scrtop = "", numpag = "", limreg = "", filtro1 = "", filtro2 = "", filtro3 = "", filtro4 = ""){
				if(document.form2.ncomp.value>1){
					document.form2.oculto.value=1;
					if(document.getElementById('codrec').value!=""){
						document.getElementById('codrec').value=""
					}
					document.form2.ncomp.value=document.form2.ncomp.value-1;
					document.form2.idcomp.value=document.form2.idcomp.value-1;
					location.href="teso-recibocajaver.php?idrecibo="+document.form2.idcomp.value+"&scrtop="+scrtop+"&numpag="+numpag+"&limreg="+limreg+"&filtro1="+filtro1+"&filtro2="+filtro2+"&filtro3="+filtro3+"&filtro4="+filtro4;
				}
			}
			function validar2(){location.href="teso-recibocajaver.php?idrecibo="+document.form2.idcomp.value;}
			function iratras(scrtop = '', numpag = '', limreg = '', filtro1 = '', filtro2 = '', filtro3 = '', filtro4 = ''){
				var id=<?php echo $_GET['idrecibo'] ?>;
				location.href="teso-buscarecibocaja.php?idcta="+id+"&scrtop="+scrtop+"&numpag="+numpag+"&limreg="+limreg+"&filtro1="+filtro1+"&filtro2="+filtro2+"&filtro3="+filtro3+"&filtro4="+filtro4;
			}
			function crearexcel(){
				document.form2.action="teso-buscarecibocajaexcel1.php";
				document.form2.target="_BLANK";
				document.form2.submit();
			}
			function despliegamodal2(_valor,v){
				document.getElementById("bgventanamodal2").style.visibility=_valor;
				if(_valor=="hidden"){
					document.getElementById('ventana2').src="";
				}else{
					if(v==1){
						document.getElementById('ventana2').src="cuentasbancarias-ventana02.php?tipoc=D&obj01=banco&obj02=nbanco&obj03=&obj04=cb&obj05=ter";
					}else{
						var url = "notaspararevelacioneditar.php?nota="+document.form2.notaf.value+"&modulo=teso&doc="+document.form2.idcomp.value+"&tdoc=5&valor="+document.form2.valorecaudo.value+"";
						document.getElementById('ventana2').src=url;
					}

				}
			}
			function dirigeliquidacion(){
				let _tipo = document.getElementById("tiporec").value;
				let _id = document.getElementById("idrecaudo").value;
				switch(_tipo){
					case '1':{
						window.open("teso-predialver.php?idpredial=" + _id);
					}break;
					case '2':{
						window.open("teso-industriaver.php?idrecaudo=" + _id);
					}break;
					case '3':{
						window.open("teso-editarecaudos.php?idrecaudo=" + _id);
					}
				}
			}
			function dirigetipoingreso(_tipo, _id){
				switch(_tipo){
					case '1':{
						window.open("teso-editaingresosPredial.php?idr=" + _id);
					}break;
					case '2':{
						window.open("teso-editaIngresosIca.php?idr=" + _id);
					}break;
					case '3':{
						window.open("teso-ingresosOtrosTributosEditar.php?id=" + _id);
					}
				}
			}

            function guardar(){
                let locali = "<?php echo $_SESSION;?>";
                if(!locali){
                    Swal.fire({
                        icon: 'success',
                        title: 'Se ha cerrado sesión. Serás redirigido a la página de inicio.',
                        showConfirmButton: true,
                        confirmButtonText: 'Continuar',
                        confirmButtonColor: '#01CC42',
                        timer: 3500
                    }).then((response) => {
                        location.href='index.php';
                        //document.location.href = "index.php";
                    });
                } else {
                    despliegamodalm('visible','4','Esta Seguro de Guardar','1');                    
                }
            }

            function despliegamodalm(_valor,_tip,mensa,pregunta){
                document.getElementById("bgventanamodalm").style.visibility=_valor;
                if(_valor=="hidden"){document.getElementById('ventanam').src="";}
                else
                {
                    switch(_tip)
                    {
                        case "1":
                            document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;break;
                        case "2":
                            document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;break;
                        case "3":
                            document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;break;
                        case "4":
                            document.getElementById('ventanam').src="ventana-consulta2.php?titulos="+mensa+"&idresp="+pregunta;break;
                    }
                }
            }

            function funcionmensaje(){
                var numdocar=document.getElementById('idcomp').value;
                document.location.href = "teso-recibocajaver.php?idrecibo="+numdocar;
            }
            function respuestaconsulta(estado,pregunta){
                if(estado=="S")
                {
                    switch(pregunta)
                    {
                        case "1":	document.form2.oculto.value=2;
                                    document.form2.submit();
                                    break;
                        case "2":	var fechast=document.form2.fecha.value.split('/');
                                    document.form2.vigencia.value=document.form2.vigesistem.value=fechast[2];
                                    break;
                    }
                }
                else
                {
                    switch(pregunta)
                    {
                        case "1":	break;
                        case "2":	var fechast=document.form2.fecha.value.split('/');
                                    document.form2.vigesistem.value=fechast[2];
                                    break;
                    }
                }
                document.form2.submit();
            }
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<?php
			$numpag = $_GET['numpag'];
			$limreg = $_GET['limreg'];
			$scrtop = 26 * $totreg;
		?>
		<table>
			<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("teso");?></tr>
			<!-- <tr>
				<td colspan="3" class="cinta">
					<a onClick="location.href='teso-recibocaja.php'" class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a>
					<a class="mgbt1"><img src="imagenes/guardad.png"/></a>
					<a onClick="location.href='teso-buscarecibocaja.php'" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>
					<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda"/></a>
					<a onClick="<?php echo paginasnuevas("teso");?>" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"/></a>
					<a onClick="pdf()" class="mgbt" style="width:29px;height:25px;"><img src="imagenes/print.png" title="Imprimir"/></a>
					<a onClick="crearexcel();" class="mgbt" style="width:29px;height:25px;"><img src="imagenes/excel.png" title="csv"/></a>
					<a class="mgbt" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro1; ?>, <?php echo $filtro2; ?>, <?php echo $filtro3; ?>, <?php echo $filtro4; ?>)"><img src="imagenes/iratras.png" title="Atr&aacute;s"/></a>
				</td>
			</tr> -->
		</table>

        <div id="bgventanamodalm" class="bgventanamodalm">
            <div id="ventanamodalm" class="ventanamodalm">
                <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
                </IFRAME>
            </div>
        </div>

        <div class="bg-white group-btn p-1">
            <button type="button" onclick="window.location.href='teso-recibocaja.php'"
                class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onclick="guardar()"
                class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Guardar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path
                        d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z">
                    </path>
                </svg>
            </button>
            <button type="button" onclick="window.location.href='teso-buscarecibocaja.php'"
                class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 -960 960 960">
                    <path
                        d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z">
                    </path>
                </svg>
            </button>
            <button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()"
                class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span class="group-hover:text-white">Agenda</span>
                <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 -960 960 960">
                    <path
                        d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z">
                    </path>
                </svg>
            </button>
            <button type="button" onclick="window.open('teso-principal');"
                class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 -960 960 960">
                    <path
                        d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                    </path>
                </svg>
            </button>
            
            <button type="button" onclick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">

                <span>Exportar PDF</span>
                <svg xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 512 512">
                    <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z">
                    </path>
                </svg>
            </button>
            <button type="button" onClick="iratras()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atras</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
		<?php
			$vigencia = date('Y');
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$vigencia = $vigusu;
			$sqlr = "SELECT * FROM cuentacaja WHERE estado='S' AND vigencia = '".$_SESSION["vigencia"]."'";
			$res = mysqli_query($linkbd,$sqlr);
			while ($row =mysqli_fetch_row($res)){
				$_POST['cuentacaja'] = $row[1];
			}
	  		//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
			if(!$_POST['oculto']){
				$sqlr = "SELECT MAX(id_recibos) FROM tesoreciboscaja ORDER BY id_recibos DESC";
				$res = mysqli_query($linkbd,$sqlr);
				$r = mysqli_fetch_row($res);
				$_POST['maximo'] = $r[0];
				$_POST['ncomp'] = $_GET['idrecibo'];
				$_POST['idcomp'] = $_GET['idrecibo'];
				$_POST['tabgroup1'] = 1;
				$sqlr="SELECT valor_inicial, valor_final, tipo FROM dominios WHERE nombre_dominio = 'COBRO_RECIBOS' AND descripcion_valor = '$vigusu' AND tipo='S'";
				$res = mysqli_query($linkbd,$sqlr);
				while ($row = mysqli_fetch_row($res)){
					$_POST['cobrorecibo'] = $row[0];
					$_POST['vcobrorecibo'] = $row[1];
					$_POST['tcobrorecibo'] = $row[2];
				}
			}
			switch($_POST['tabgroup1']){
				case 1:	$check1='checked';break;
				case 2:	$check2='checked';break;
				case 3:	$check3='checked';
			}
			$sqlr = "select * from tesoreciboscaja where id_recibos=$_POST[idcomp]";
			$res = mysqli_query($linkbd,$sqlr);
			while($r=mysqli_fetch_row($res)) {
				$_POST['tiporec'] = $r[10];
				$_POST['usuario_elaboro'] = $r[12];
			}
            if($_POST['oculto'] != 2){
                switch($_POST['tiporec']){
                    case 1:{ //Predial
                        $sql="SELECT FIND_IN_SET($_POST[idcomp],recibo),idacuerdo FROM tesoacuerdopredial ";
                        $result=mysqli_query($linkbd,$sql);
                        $val=0;
                        $compro=0;
                        while($fila = mysqli_fetch_row($result)){
                            if($fila[0] != 0){
                                $val = $fila[0];
                                $compro = $fila[1];
                                break;
                            }
                        }
                        if($val>0){
                            $_POST['tipo'] = "1";
                            $_POST['idrecaudo'] = $compro;
                            $sqlr = "select vigencia from tesoacuerdopredial_det where idacuerdo=$_POST[idrecaudo]  ";
                            $res = mysqli_query($linkbd,$sqlr);
                            $vigencias = "";
                            while($row = mysqli_fetch_row($res)){
                                $vigencias.=($row[0]."-");
                            }
                            $vigencias = "Años liquidados: ".substr($vigencias,0,-1);
                            $sql = "select * from tesoacuerdopredial where idacuerdo=$_POST[idrecaudo] and estado<>'N' ";
                            $result = mysqli_query($linkbd,$sql);
                            $_POST['encontro'] = "";
                            while($row = mysqli_fetch_row($result)){
                                $_POST['cuotas'] = $row[10]+1;
                                $_POST['tcuotas'] = $row[4];
                                $_POST['codcatastral'] = $row[1];
                                if($_POST['concepto'] == ""){
                                    $_POST['concepto'] = $vigencias.' Cod Catastral No '.$row[1];
                                }
                                $_POST['valorecaudo'] = $row[7];
                                $_POST['totalc'] = $row[7];
                                $_POST['tercero'] = $row[13];
                                $_POST['fecha'] = $row[5];
                                $_POST['encontro'] = 1;
                            }



                            $sqlrIdPredio = "SELECT id FROM predios WHERE codigo_catastro = '$row[1]'";
                            $resIdPredio = mysqli_query($linkbd,$sqlrIdPredio);
                            $rowIdPredio = mysqli_fetch_row($resIdPredio);

                            $sqlrNom = "SELECT nombre_propietario FROM predio_propietarios WHERE predio_id = '$rowIdPredio[0]'";
                            $resNom = mysqli_query($linkbd,$sqlrNom);
                            $rowNom = mysqli_fetch_row($resNom);
                            $_POST['ntercero'] = $rowNom[0];
                            /* $sqlr1 = "SELECT nombrepropietario FROM tesopredios WHERE cedulacatastral = '".$_POST['codcatastral']."' AND estado = 'S'";
                            $resul = mysqli_query($linkbd,$sqlr1);
                            $row1 = mysqli_fetch_row($resul);
                            $_POST['ntercero'] = $row1[0];
                            if ($_POST['ntercero'] == ''){
                                $sqlr2 = "SELECT * FROM tesopredios WHERE cedulacatastral = '".$row[1]."' ";
                                $resc = mysqli_query($linkbd,$sqlr2);
                                $rowc = mysqli_fetch_row($resc);
                                $_POST['ntercero'] = $rowc[6];
                            }	 */
                        }else{
                            $_POST['tipo'] = "2";
                            $sqlr="SELECT * FROM tesoliquidapredial, tesoreciboscaja WHERE tesoliquidapredial.idpredial = tesoreciboscaja.id_recaudo AND tesoreciboscaja.estado != ''  AND tesoreciboscaja.id_recibos = '".$_POST['idcomp']."'";
                            $_POST['encontro'] = "";
                            $res = mysqli_query($linkbd,$sqlr);
                            while ($row =mysqli_fetch_row($res)){
                                $_POST['codcatastral'] = $row[1];
                                $_POST['idrecaudo'] = $row[25];
                                $_POST['fecha'] = $row[18];
                                $_POST['vigencia'] = $row[3];
                                $_POST['concepto'] = $row[17].' Cod Catastral No '.$row[1];
                                $_POST['valorecaudo'] = $row[8];
                                $_POST['totalc'] = $row[8];
                                $_POST['tercero'] = $row[4];
                                $_POST['modorec'] = $row[24];
                                $_POST['banco'] = $row[25];
                                if($row[28]=='S') {
                                    $_POST['estadoc'] = 'ACTIVO';
                                }
                                if($row[28] == 'R') {
                                    $_POST['estadoc']='REVERSADO';
                                }
                                if($row[28]=='N'){
                                    $_POST['estadoc']='ANULADO';
                                }

                                $nombreTercero = buscatercero($row[4]);

                                if($nombreTercero != '') {

                                    $_POST['ntercero'] = $nombreTercero;

                                }else{

                                    $sqlrIdPredio = "SELECT id FROM predios WHERE codigo_catastro = '$row[1]'";
                                    $resIdPredio = mysqli_query($linkbd,$sqlrIdPredio);
                                    $rowIdPredio = mysqli_fetch_row($resIdPredio);

                                    $sqlrNom = "SELECT nombre_propietario FROM predio_propietarios WHERE predio_id = '$rowIdPredio[0]'";
                                    $resNom = mysqli_query($linkbd,$sqlrNom);
                                    $rowNom = mysqli_fetch_row($resNom);
                                    $_POST['ntercero'] = $rowNom[0];

                                }




                                /* $sqlr1 = "SELECT nombrepropietario FROM tesopredios WHERE cedulacatastral = '".$_POST['codcatastral']."' AND estado = 'S'";
                                $resul = mysqli_query($linkbd,$sqlr1);
                                $row1 = mysqli_fetch_row($resul);
                                $_POST['ntercero'] = $row1[0];
                                if ($_POST['ntercero']==''){
                                    $sqlr2 = "SELECT * FROM tesopredios WHERE cedulacatastral = '$row[1]'";
                                    $resc = mysqli_query($linkbd,$sqlr2);
                                    $rowc = mysqli_fetch_row($resc);
                                    $_POST['ntercero'] = $rowc[6];
                                } */
                                $_POST['encontro'] = 1;
                            }
                        }
                        $sqlr = "SELECT * FROM tesoreciboscaja WHERE tipo = '1' AND id_recaudo = '".$_POST['idrecaudo']."' AND id_recibos = '".$_POST['idcomp']."' ";
                        $res = mysqli_query($linkbd,$sqlr);
                        $row = mysqli_fetch_row($res);
                        $_POST['estadoc'] = $row[9];
                        $_POST['fecha'] = $row[2];
                        if ($_POST['estadoc'] == 'N') {
                            $_POST['estado'] = "ANULADO";
                        }else if($_POST['estadoc']=='R'){
                            $_POST['estado'] = "REVERSADO";
                        }else {
                            $_POST['estado'] = "ACTIVO";
                        }
                        $_POST['modorec'] = $row[5];
                        $_POST['banco'] = $row[7];

                    }break;
                    case 2:{ //Industria y Comercio
                        $sqlr = "SELECT * FROM tesoindustria, tesoreciboscaja WHERE tesoreciboscaja.id_recibos = '".$_POST['idcomp']."' AND tesoreciboscaja.id_recaudo = tesoindustria.id_industria";
                        $_POST['encontro'] = "";
                        $res = mysqli_query($linkbd,$sqlr);
                        while ($row = mysqli_fetch_row($res)){
                            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/",$row[19],$fecha);
                            //$_POST[fecha] = "$fecha[3]-$fecha[2]-$fecha[1]";
                            $_POST['fecha'] = $row[19];
                            $_POST['idrecaudo'] = $row[0];
                            $_POST['vigencia'] = $row[2];
                            $_POST['tiporec'] = $row[27];
                            $_POST['concepto'] = "Liquidacion Industria y Comercio avisos y tableros - $row[3]";
                            $_POST['valorecaudo'] = $row[25];
                            $_POST['totalc'] = $row[25];
                            $_POST['tercero'] = $row[5];
                            $_POST['ntercero'] = buscatercero($row[5]);
                            $_POST['modorec'] = $row[22];
                            $_POST['banco'] = $row[24];
                            $_POST['encontro'] = 1;
                            $_POST['estadoc']=$row[26];
                            if ($_POST['estadoc'] == 'N'){
                                $_POST['estado'] = "ANULADO";
                            }else if($_POST['estadoc']=='R'){
                                $_POST['estado'] = "REVERSADO";
                            }else {
                                $_POST['estado']="ACTIVO";
                            }
                            $_POST['tcuotas'] = $row[8];
                        }
                    }break;
                    case 3:{ //Otros Recaudos
                        $sqlr = "SELECT * FROM tesoreciboscaja, tesorecaudos WHERE tesorecaudos.id_recaudo = tesoreciboscaja.id_recaudo AND tesoreciboscaja.id_recibos = '".$_POST['idcomp']."'";
                        $res = mysqli_query($linkbd,$sqlr);
                        while ($row = mysqli_fetch_row($res)){
                            $_POST['idrecaudo'] = $row[11];
                            $_POST['fecha'] = $row[2];
                            $_POST['vigencia'] = $row[3];
                            $_POST['concepto'] = $row[11];
                            $_POST['tiporec'] = $row[10];
                            $_POST['modorec'] = $row[5];
                            $_POST['banco'] = $row[7];
                            $_POST['cb'] = $row[6];
                            $_POST['estadoc'] = $row[9];
                            if ($_POST['estadoc']=='N'){
                                $_POST['estado'] = "ANULADO";
                            }else if($_POST['estadoc']=='R'){
                                $_POST['estado']="REVERSADO";
                            }else {
                                $_POST['estado']="ACTIVO";
                            }
                            $_POST['valorecaudo'] = $row[8];
                            $_POST['tercero'] = $row[18];
                            $_POST['ntercero'] = buscatercero($_POST['tercero']);
                            $_POST['encontro'] = 1;
                        }
                    }break;
                }
            }
		?>
		<form name="form2" method="post" action="">
			<input type="hidden" name="cobrorecibo" value="<?php echo $_POST['cobrorecibo']?>" >
			<input type="hidden" name="vcobrorecibo" value="<?php echo $_POST['vcobrorecibo']?>" >
			<input type="hidden" name="tcobrorecibo" value="<?php echo $_POST['tcobrorecibo']?>" >
			<input type="hidden" name="encontro" value="<?php echo $_POST['encontro']?>" >
			<input type="hidden" name="codcatastral" value="<?php echo $_POST['codcatastral']?>" >
			<input type="hidden" name="codrec" id="codrec" value="<?php echo $_POST['codrec'];?>" />
			<?php
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				$vigencia = $vigusu;
				$sqlr = "SELECT valor_inicial FROM dominios WHERE nombre_dominio='CUENTA_CAJA'";
				$res = mysqli_query($linkbd,$sqlr);
				while ($row =mysqli_fetch_row($res)){
					$_POST['cuentacaja'] = $row[0];
				}
				if(!$_POST['oculto']){
					$sqlr="SELECT valor_inicial, valor_final, tipo FROM dominios WHERE nombre_dominio = 'COBRO_RECIBOS' AND descripcion_valor = '$vigusu' AND tipo = 'S'";
					$res = mysqli_query($linkbd,$sqlr);
					while ($row =mysqli_fetch_row($res)){
						$_POST['cobrorecibo'] = $row[0];
						$_POST['vcobrorecibo'] = $row[1];
						$_POST['tcobrorecibo'] = $row[2];
					}
				}
	  			//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
				if ($_GET['idrecibo'] != ""){
					echo "<script>document.getElementById('codrec').value=".$_GET['idrecibo'].";</script>";
				}
				//if ($_POST[codrec]!="")
				//{$sqlr="select id_recibos,id_recaudo from tesoreciboscaja where id_recibos='$_POST[codrec]'";}
				//else
				{$sqlr = "SELECT id_recibos, id_recaudo FROM tesoreciboscaja ORDER BY id_recibos DESC";}
				$res = mysqli_query($linkbd,$sqlr);
				$r = mysqli_fetch_row($res);
				$_POST['maximo'] = $r[0];
				if(!$_POST['oculto']){
					$fec = date("d/m/Y");
					$_POST['vigencia']=$vigencia;
					if ($_POST['codrec']!="" || $_GET['idrecibo']!=""){
						if($_POST['codrec']!=""){
							$sqlr = "SELECT id_recibos, id_recaudo FROM  tesoreciboscaja WHERE id_recibos = '".$_POST['codrec']."'";
						}else{
							$sqlr = "SELECT id_recibos, id_recaudo FROM  tesoreciboscaja WHERE id_recibos = '".$_GET['idrecibo']."'";
						}
					}else{
						$sqlr = "SELECT id_recibos, id_recaudo FROM tesoreciboscaja ORDER BY id_recibos DESC";
					}
					$res = mysqli_query($linkbd,$sqlr);
					$r = mysqli_fetch_row($res);
					//$_POST[maximo]=$r[0];
					$_POST['ncomp'] = $r[0];
					$_POST['idcomp'] = $r[0];
					$_POST['idrecaudo'] = $r[1];
					$_POST['oculto'] = 0;
				}
				if ($_POST['codrec'] != ""){
					$sqlr = "SELECT * FROM tesoreciboscaja WHERE id_recibos = '".$_POST['codrec']."'";
				}else{
					$sqlr = "SELECT * FROM tesoreciboscaja WHERE id_recibos = '".$_POST['idcomp']."'";
				}
				$res = mysqli_query($linkbd,$sqlr);
				while($r = mysqli_fetch_row($res)){
					$_POST['tiporec'] = $r[10];
					$_POST['idrecaudo'] = $r[4];
					$_POST['ncomp'] = $r[0];
					$_POST['modorec'] = $r[5];
					$_POST['vigencia'] = $r[3];
				}
			?>
			<input type="hidden" name="cobrorecibo" value="<?php echo $_POST['cobrorecibo']?>" >
			<input type="hidden" name="vcobrorecibo" value="<?php echo $_POST['vcobrorecibo']?>" >
			<input type="hidden" name="tcobrorecibo" value="<?php echo $_POST['tcobrorecibo']?>" >
			<input type="hidden" name="codcatastral"  value="<?php echo $_POST['codcatastral']?>" >
			<input type="hidden" name="usuario_elaboro"  value="<?php echo $_POST['usuario_elaboro']?>" >

			<div class="tabsic ancho" style="height:41%; width:99.6%;">
				<div class="tab">
					<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1;?> >
					<label for="tab-1">Recibo Caja</label>
					<div class="content" style="overflow-x:hidden;">
						<table class="inicio" style="width:99.7%;">
							<tr>
								<td class="titulos" colspan="9">Recibo de Caja</td>
								<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
							</tr>
							<tr>
								<td class="saludo1" style="width:2cm;">No Recibo:</td>
								<td style="width:20%;" colspan="<?php if($_POST['tiporec']=='1'){echo '3'; }else{echo '1';}?>"><img src="imagenes/back.png" title="anterior" onClick="atrasc(<?php echo "'$scrtop', '$numpag', '$limreg', '$filtro1', '$filtro2', '$filtro3', '$filtro4'"; ?>)" class="icobut"/>&nbsp;<input type="text" id= "idcomp" name="idcomp" value="<?php echo $_POST['idcomp']?>" onKeyUp="return tabular(event,this) " onBlur="validar2()"  style="width:50%;" /><img src="imagenes/next.png" title="siguiente" class="icobut" onClick="adelante(<?php echo "'$scrtop', '$numpag', '$limreg', '$filtro1', '$filtro2', '$filtro3', '$filtro4'"; ?>)"/></td>
								<input type="hidden" name="cuentacaja" value="<?php echo $_POST['cuentacaja']?>" />
								<input type="hidden" name="ncomp"  value="<?php echo $_POST['ncomp']?>"/>
								<input type="hidden" value="a" name="atras"/>
								<input type="hidden" value="s" name="siguiente"/>
								<input type="hidden" name="maximo" value="<?php echo $_POST['maximo']?>" />
								<td class="saludo1" style="width:2.3cm;">Fecha:</td>
								<td style="width:18%;">
									<!-- <input type="text" name="fecha"  value="<?php echo $_POST['fecha']?>"  onKeyUp="return tabular(event,this)" style="width:45%;" readonly /> -->
                                    <input type="text" name="fecha" onchange=""
                                        style="width:45%;"
										value="<?php echo $_POST['fecha'] ?>" onKeyUp="return tabular(event,this)"
										id="fc_1198971545" title="YYYY-MM-DD"
										onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik"
										autocomplete="off" onChange="" readonly>
									<?php
										if($_POST['estado']=='ACTIVO'){
											echo "<input name='estado' type='text' value='ACTIVO' size='5' style='width:52%; background-color:#0CD02A; color:white; text-align:center;' readonly >";
										}else if($_POST['estado']=='REVERSADO'){
											echo "<input name='estado' type='text' value='REVERSADO' size='5' style='width:40%; background-color:#FF0000; color:white; text-align:center;' readonly >";
										}else{
											echo "<input name='estado' type='text' value='ANULADO' size='5' style='width:40%; background-color:#FF0000; color:white; text-align:center;' readonly >";
										}
									?>
								</td>
								<td class="saludo1" style="width:2.5cm;">Vigencia:</td>
								<td style="width:12%;"><input type="text" id="vigencia" name="vigencia" onKeyUp="return tabular(event,this)"  value="<?php echo $_POST['vigencia']?>" readonly></td>
								<td rowspan="6" colspan="1" style="background:url(imagenes/siglasideal.png); background-repeat:no-repeat; background-position:right; background-size: 70% 100%;" ></td>
							</tr>
							<tr>
						<td class="saludo1"> Recaudo:</td>
						<td >
							<select name="tiporec" id="tiporec" onKeyUp="return tabular(event,this)"  style="width:100%;">
								<?php
									switch($_POST['tiporec']){
										case "1":	echo"<option value='1' SELECTED>Predial</option>";break;
										case "2":	echo"<option value='2' SELECTED>Industria y Comercio</option>";break;
										case "3":	echo"<option value='3' SELECTED>Otros Recaudos</option>";break;
									}
								?>
							</select>
						</td>
						<?php
							if($_POST['tiporec']=='1'){
								?>
									<td class="saludo1"> Tipo:</td>
									<td>
										<select name="tipo" id="tipo" onKeyUp="return tabular(event,this)" style="width:100%;" onChange="document.form2.submit()">
											<option value=""> Seleccione ...</option>
											<option value="1" <?php if($_POST['tipo']=='1'){echo 'SELECTED'; }?> >Por Acuerdo</option>
											<option value="2" <?php if($_POST['tipo']=='2'){echo 'SELECTED'; }?> >Por Liquidacion</option>
										</select>
									</td>
								<?php
							}
						?>
						<td class="saludo1"><?php if($_POST['tipo']=='1') {echo 'No. Acuerdo:'; }else{echo 'No Liquidaci&oacute;n:'; } ?></td>
						<td><input type="text" id="idrecaudo" name="idrecaudo" value="<?php echo $_POST['idrecaudo']?>" onKeyUp="return tabular(event,this)" onChange="validar()" style="width:100%;" ondblclick="dirigeliquidacion()" class="colordobleclik" readonly></td>
						<td class="saludo1">Recaudado en:</td>
						<td>
							<select name="modorec" id="modorec" onKeyUp="return tabular(event,this)" style="width:100%;" >
								<?php
									if($_POST['modorec']=='banco'){echo"<option value='banco' SELECTED>Banco</option>";}
									else{echo"<option value='caja' SELECTED>Caja</option>";}
								?>
							</select>
						</td>
					</tr>
				<?php
					if ($_POST['modorec']=='banco'){
						echo"
						<tr>
							<td class='saludo1'>Cuenta:</td>
							<td>
								<select id='banco' name='banco' onChange='validar()' onKeyUp='return tabular(event,this)' style='width:100%'>
									<option value=''>Seleccione....</option>";
						$sqlr = "SELECT TB1.estado, TB1.cuenta, TB1.ncuentaban, TB1.tipo, TB2.razonsocial, TB1.tercero FROM tesobancosctas TB1,terceros TB2 WHERE TB1.tercero=TB2.cedulanit AND TB1.estado='S' ";
						$res = mysqli_query($linkbd,$sqlr);
						while ($row = mysqli_fetch_row($res)){
							if("$row[1]" == $_POST['banco']){
								echo "<option value='$row[1]' SELECTED>$row[2] - Cuenta $row[3]</option>";
								$_POST['nbanco'] = $row[4];
								$_POST['ter'] = $row[5];
								$_POST['cb'] = $row[2];
							}else{
								echo "<option value='$row[1]'>$row[2] - Cuenta $row[3]</option>";
							}
						}
						echo"
								</select>
							</td>
							<input type='hidden' name='cb' value='".$_POST['cb']."'/>
							<input type='hidden' id='ter' name='ter' value='".$_POST['ter']."'/></td>
							<td class='saludo1'>Banco:</td>
							<td colspan='3'><input type='text' id='nbanco' name='nbanco' value='".$_POST['nbanco']."' style='width:100%;' readonly></td>
						</tr>";
					}
					$sqlr = "SELECT nota FROM teso_notasrevelaciones WHERE modulo = 'teso' AND tipo_documento = '5' AND numero_documento = '".$_POST['idcomp']."'";
					$res = mysqli_query($linkbd,$sqlr);
					$row = mysqli_fetch_row($res);
					$_POST['notaf'] = $row[0];
				?>
				<tr>
					<td class="saludo1">Concepto:</td>
					<td colspan="<?php if($_POST['tiporec']==2){echo '3';}else{echo'5';}?>">
						<input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" onKeyUp="return tabular(event,this)" style="width:95%;" readonly>
						<input type="hidden" name="notaf" id="notaf" value="<?php echo $_POST['notaf']?>" >
						<?php
							if($_POST['notaf']==''){
						?>
						<a onClick="despliegamodal2('visible',2);" title="Notas"><img src="imagenes/notad.png" style="width:20px; cursor:pointer"></a>
						<?php
							}else{
						?>
						<a onClick="despliegamodal2('visible',2);" title="Notas"><img src="imagenes/notaf.png" style="width:20px; cursor:pointer"></a>
						<?php
							}
						?>
					</td>
					<?php
						if($_POST['tiporec']==2 || $_POST['tiporec']==1){
							echo"
							<td class='saludo1'>No Cuota:</td>
							<td><input type='text' name='cuotas' size='1' value='$_POST[cuotas]' readonly>/<input type='text' id='tcuotas' name='tcuotas' value='$_POST[tcuotas]' size='1' readonly ></td>";
						}
					?>
				</tr>
				<tr>
					<td  class="saludo1"  >Documento: </td>
					<td colspan="<?php if($_POST['tiporec']=='1'){echo '3'; }else{echo '1';}?>"><input name="tercero" type="text" value="<?php echo $_POST['tercero']?>" onKeyUp="return tabular(event,this)" style="width:100%;" readonly></td>
					<td class="saludo1">Contribuyente:</td>
					<td colspan="3">
						<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero']?>"  onKeyUp="return tabular(event,this) " style="width:100%;" readonly>
						<input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb']?>" >
						<input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct']?>" >
					</td>
				</tr>
				<tr>
					<td class="saludo1" >Valor:</td>
					<td colspan="<?php if($_POST['tiporec']=='1'){echo '3'; }else{echo '1';}?>"><input type="text" id="valorecaudo" name="valorecaudo" value="<?php echo $_POST['valorecaudo']?>" onKeyUp="return tabular(event,this)" style="width:100%;" readonly /></td>

				</tr>
				<?php if ($_POST['modorec']!='banco'){echo"<tr style='height:20;'><tr>";}?>
			</table>

			</div>
			</div>
			<div class="tab">
				<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2;?>>
				<label for="tab-2">Afectacion Presupuestal</label>
					<div class="content" style="overflow-x:hidden;">
						<table class="inicio" style="overflow:scroll">
							<tr><td class="titulos" colspan="5">Detalle Comprobantes</td></tr>
							<tr>
								<td class="titulos2" style="width:10%">Cuenta</td>
								<td class="titulos2">Nombre Cuenta</td>
								<td class="titulos2" style="width:30%">Fuente</td>
								<td class="titulos2" style="width:15%">Sección presupuestal</td>
								<td class="titulos2" style="width:15%; text-align:center">Valor</td>
							</tr>
							<input type="hidden" id="totaldes" name="totaldes" value="<?php echo $_POST['totaldes']?>" readonly>
							<?php

								if ($_POST['oculto']=='0'){
									$totaldes=0;
									$_POST['dcuenta'] = array();
									$_POST['ncuenta'] = array();
									$_POST['rvalor'] = array();
                                    $fechaPartes = explode('-', $_POST['fecha']);
                                    $fecVigencia = $fechaPartes[0];
									$sqlr="SELECT * FROM pptorecibocajappto WHERE vigencia = '$fecVigencia' AND cuenta != '' AND idrecibo = '".$_POST['idcomp']."'";
									$resd = mysqli_query($linkbd,$sqlr);
									$iter = 'saludo1a';
									$iter2 = 'saludo2';
									$cr = 0;
									$iter = 'saludo1a';
									$iter2 = 'saludo2';
									while($rowd = mysqli_fetch_row($resd)){
										$nresult = buscaNombreCuentaCCPET($rowd[1],1);
                                        $nombreFuente = buscafuenteccpet($rowd[7]);
                                        $nombreSeccion = buscarNombreSeccion($rowd[9]);
										echo "
										<input type='hidden' name='dcuenta[]' value='$rowd[1]'/>
										<input type='hidden' name='ncuenta[]' value='$nresult'/>
										<input type='hidden' name='rvalor[]' value='".number_format($rowd[3],2)."'/>
										<tr class=$iter>
											<td class='icoop'>$rowd[1]</td>
											<td class='icoop'>$nresult</td>
											<td class='icoop'>$rowd[7] - $nombreFuente</td>
											<td class='icoop'>$rowd[9] - $nombreSeccion</td>
											<td class='icoop' style='text-align:right;'>".number_format($rowd[3],2)."</td>
										</tr>";
										$var1 = $rowd[3];
										//$var1 = $var1;
										$cuentavar1 = $cuentavar1+$var1;
										$_POST['varto'] = number_format($cuentavar1,2,".",",");
										$aux = $iter;
										$iter = $iter2;
										$iter2 = $aux;
									}
									echo "
										<input type='hidden' name='varto' id='varto' value='$_POST[varto]'/>
										<tr >
											<td ></td>
											<td style='text-align:left;'>Total:</td>
											<td class='icoop' style='text-align:right;'>$_POST[varto]</td>
											</tr>";
								}
							?>
							<input type='hidden' name='contrete' value="<?php echo $_POST['contrete'] ?>" />
						</table>
					</div>
				</div>
			</div>
			<input type="hidden" name="oculto" id="oculto" value="1"/>
			<input type="hidden" value="<?php echo $_POST['trec']?>"  name="trec">
			<input type="hidden" value="0" name="agregadet">
			<div class="subpantalla" style="height:34.0%; width:99.5%; overflow-x:hidden;">
				<?php
					if($_POST['oculto']>=0 && $_POST['encontro']=='1'){
						switch($_POST['tiporec']){
							case 1:{ //********PREDIAL
								unset($_POST['dcoding']);
								unset($_POST['dncoding']);
								unset($_POST['dvalores']);
								$_POST['dcoding'] = array();
								$_POST['dncoding'] = array();
								$_POST['dvalores'] = array();
								if($_POST['tcobrorecibo']=='S'){
									$_POST['dcoding'][] = $_POST['cobrorecibo'];
									$_POST['dncoding'][] = buscaingreso($_POST['cobrorecibo'])." ".$vigusu;
									$_POST['dvalores'][] = $_POST['vcobrorecibo'];
								}
								$_POST['trec'] = 'PREDIAL';
								if($_POST['tipo'] == '1'){
									$sqlr = "SELECT * FROM tesoacuerdopredial_det WHERE idacuerdo = '".$_POST['idrecaudo']."'";
									$res = view($sqlr);
									//OBTENER VALOR DE LA COUTA
									$sql = "SELECT valor, ingreso FROM tesoreciboscaja_det WHERE id_recibos = '".$_POST['idcomp']."'";
									$cuot = view($sql);
									//*******************CREANDO EL RECIBO DE CAJA DE PREDIAL ***********************
									foreach ($res as $key => $row){
										$vig = $row['vigencia'];
										if($vig == $vigusu){
											$sqlr2 = "SELECT * FROM tesoingresos_predial WHERE codigo = '".$cuot[$key]['ingreso']."'";
											$row2 = view($sqlr2);
											$_POST['dcoding'][] = $row2[0]['codigo'];
											$_POST['dncoding'][] = $row2[0]['nombre']." ".$vig;
											$_POST['dvalores'][] = $cuot[$key]['valor'];
										}else{
											$sqlr2 = "SELECT * FROM tesoingresos_predial WHERE codigo = '".$cuot[$key]['ingreso']."'";
											$row2 = view($sqlr2);
											$_POST['dcoding'][] = $row2[0]['codigo'];
											$_POST['dncoding'][] = $row2[0]['nombre']." ".$vig;
											$_POST['dvalores'][] = $cuot[$key]['valor'];
										}
									}
									$res = mysqli_query($linkbd,$sqlr);
								}else{
									$sqlr = "SELECT tb1.vigliquidada, tb1.totaliquidavig, tb2.codigocatastral FROM tesoliquidapredial_det AS tb1, tesoliquidapredial AS tb2 WHERE tb1.idpredial = '".$_POST['idrecaudo']."' AND tb1.idpredial = tb2.idpredial AND tb1.estado ='S' AND 1=".$_POST['tiporec'];
									$res=mysqli_query($linkbd,$sqlr);
									//*******************CREANDO EL RECIBO DE CAJA DE PREDIAL ***********************
									while ($row = mysqli_fetch_row($res)){
										$vig = $row[0];
										if(substr($row[2],0,2) == '00'){
											if($vig==$vigusu){
												$sqlr2 = "SELECT * FROM tesoingresos_predial WHERE codigo = '03'";
												$res2 = mysqli_query($linkbd,$sqlr2);
												$row2 = mysqli_fetch_row($res2);
												$_POST['dcoding'][] = $row2[0];
												$_POST['dncoding'][] = $row2[1]." ".$vig;
												$_POST['dvalores'][] = $row[1];
												//	echo "Vig:$vig valor:$row[11] codigo:".$row2[0];
											}else{
												$sqlr2 = "SELECT * FROM tesoingresos_predial WHERE codigo = '04'";
												$res2 = mysqli_query($linkbd,$sqlr2);
												$row2 = mysqli_fetch_row($res2);
												$_POST['dcoding'][] = $row2[0];
												$_POST['dncoding'][] = $row2[1]." ".$vig;
												$_POST['dvalores'][] = $row[1];
											}
										}else{
											if($vig==$vigusu){
												$sqlr2 = "SELECT * FROM tesoingresos_predial WHERE codigo = '01'";
												$res2 = mysqli_query($linkbd,$sqlr2);
												$row2 = mysqli_fetch_row($res2);
												$_POST['dcoding'][] = $row2[0];
												$_POST['dncoding'][] = $row2[1]." ".$vig;
												$_POST['dvalores'][] = $row[1];
												//	echo "Vig:$vig valor:$row[11] codigo:".$row2[0];
											}else{
												$sqlr2 = "SELECT * FROM tesoingresos_predial WHERE codigo = '02'";
												$res2 = mysqli_query($linkbd,$sqlr2);
												$row2 = mysqli_fetch_row($res2);
												$_POST['dcoding'][] = $row2[0];
												$_POST['dncoding'][] = $row2[1]." ".$vig;
												$_POST['dvalores'][] = $row[1];
											}
										}
									}
								}
							}break;
							case 2:{ //***********INDUSTRIA Y COMERCIO
								unset($_POST['dcoding']);
								unset($_POST['dncoding']);
								unset($_POST['dvalores']);
								$_POST['dcoding'] = array();
								$_POST['dncoding'] = array();
								$_POST['dvalores'] = array();
								$_POST['trec'] = 'INDUSTRIA Y COMERCIO';
								if($_POST['tcobrorecibo']=='S'){
									$_POST['dcoding'][] = $_POST['cobrorecibo'];
									$_POST['dncoding'][] = buscaingreso($_POST['cobrorecibo'])." ".$vigusu;
									$_POST['dvalores'][] = $_POST['vcobrorecibo'];
								}
								//$sqlr = "SELECT * FROM tesoindustria WHERE id_industria = '".$_POST['idrecaudo']."' AND  2 = '".$_POST['tiporec']."'";
								$sqlr= "SELECT ingreso, valor FROM tesoreciboscaja_det WHERE id_recibos = '".$_POST['idcomp']."'";
								$res = mysqli_query($linkbd,$sqlr);
								while ($row = mysqli_fetch_row($res)) {
									
									$sqlr2 = "SELECT codigo, nombre FROM tesoingresos_ica WHERE estado = 'S' AND codigo = '$row[0]'";
									$res2 = mysqli_query($linkbd,$sqlr2);
									$row2 = mysqli_fetch_row($res2);
									$_POST['dcoding'][] = $row2[0];
									$_POST['dncoding'][] = $row2[1];
									$_POST['dvalores'][] = $row[1];
								}
							}break;
							case 3:{//*****************otros recaudos *******************
								$_POST['trec'] = 'OTROS RECAUDOS';
								unset($_POST['dcoding']);
								unset($_POST['dncoding']);
								unset($_POST['dvalores']);
								$sqlr="SELECT * FROM tesorecaudos_det WHERE id_recaudo = '".$_POST['idrecaudo']."' AND 3 = '".$_POST['tiporec']."'";
								$_POST['dcoding'] = array();
								$_POST['dncoding'] = array();
								$_POST['dvalores'] = array();
								if($_POST['tcobrorecibo']=='S'){
									$_POST['dcoding'][] = $_POST['cobrorecibo'];
									$_POST['dncoding'][] = buscaingreso($_POST['cobrorecibo'])." ".$vigusu;
									$_POST['dvalores'][] = $_POST['vcobrorecibo'];
								}
								$res = mysqli_query($linkbd,$sqlr);
								while ($row =mysqli_fetch_row($res)){
									$_POST['dcoding'][] = $row[2];
									$sqlr2 = "SELECT nombre FROM tesoingresos WHERE codigo = '".$row[2]."'";
									$res2 = mysqli_query($linkbd,$sqlr2);
									$row2 = mysqli_fetch_row($res2);
									$_POST['dncoding'][] = $row2[0];
									$_POST['dvalores'][] = $row[3];
								}
							}break;
						}
					}
				?>
				<table class="inicio">
					<tr><td colspan="4" class="titulos">Detalle Recibo de Caja</td></tr>
					<tr>
						<td class="titulos2">Codigo</td>
						<td class="titulos2">Ingreso</td>
						<td class="titulos2">Valor</td>
					</tr>
					<?php
						$_POST['totalc'] = 0;
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						$namearch = "archivos/".$_SESSION['usuario']."-reporterecibos.csv";
						$Descriptor1 = fopen($namearch,"w+");
						fputs($Descriptor1,"CODIGO;VALOR\r\n");
						for ($x=0; $x<count($_POST['dcoding']); $x++){
							echo "
							<input type='hidden' name='dcoding[]' value='".$_POST['dcoding'][$x]."'>
							<input type='hidden' name='dncoding[]' value='".$_POST['dncoding'][$x]."'>
							<input type='hidden' name='dvalores[]' value='".$_POST['dvalores'][$x]."' style='width:100%;'>
							<tr class='$iter' ondblclick=\"dirigetipoingreso('".$_POST['tiporec']."','".$_POST['dcoding'][$x]."')\">
								<td class='icoop' style='width:10%;'>".$_POST['dcoding'][$x]."</td>
								<td class='icoop'>".$_POST['dncoding'][$x]."</td>
								<td class='icoop' style='width:20%;text-align:right;'>$ ".number_format($_POST['dvalores'][$x],2,',','.')."</td>
							</tr>";
							$_POST['totalc'] = $_POST['totalc']+$_POST['dvalores'][$x];
							$_POST['totalcf'] = number_format($_POST['totalc'],2);
							$totalg = number_format($_POST['totalc'],2,'.','');
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						if ($_POST['totalc']!='' && $_POST['totalc']!=0){
							$_POST['letras'] = convertirdecimal($totalg,'.');
						}else{
							$_POST['letras']='';
							$_POST['totalcf']=0;
						}
						echo "
						<input type='hidden' name='totalcf' value='".$_POST['totalcf']."'>
						<input name='totalc' type='hidden' value='".$_POST['totalc']."'>
						<input type='hidden' name='letras' value='".$_POST['letras']."'>
						<tr class='$iter' >
							<td style='text-align:right;' colspan='2'>Total:</td>
							<td style='text-align:right;'>$ ".number_format($_POST['totalc'],2,',','.')."</td>
						</tr>
						<tr class='titulos2'>
							<td>Son:</td>
							<td colspan='5'>".$_POST['letras']."</td>
						</tr>";
					?>
				</table>
			</div>
            <?php
                if($_POST['oculto']=='2'){
                    $bloq=bloqueos($_SESSION['cedulausu'],$_POST['fecha']);
                    if($bloq>=1){
                        $slqr = "UPDATE tesoreciboscaja SET fecha='".$_POST['fecha']."' WHERE id_recibos='".$_POST['idcomp']."'";
                        $res = mysqli_query($linkbd,$slqr);

                        echo "<script>
                                        despliegamodalm('visible','1','>Se ha almacenado el Recibo de Caja con Exito');
                                        document.form2.vguardar.value='1';

                                    </script>";

                    }else{
                        echo"<script>despliegamodalm('visible','2','No Tiene los Permisos para Modificar este Documento');</script>";
                    }
                }
            ?>
			<div id="bgventanamodal2">
				<div id="ventanamodal2">
					<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
				</div>
			</div>
		</form>
	</body>
</html>
