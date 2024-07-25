<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang=es>
	<head>
    <meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesorería</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
        <script type="text/javascript" src="css/programas.js"></script>
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>

        <style>
            .checkbox-wrapper-31:hover .check {
                stroke-dashoffset: 0;
            }

            .checkbox-wrapper-31 {
                position: relative;
                display: inline-block;
                width: 40px;
                height: 40px;
            }
            .checkbox-wrapper-31 .background {
                fill: #ccc;
                transition: ease all 0.6s;
                -webkit-transition: ease all 0.6s;
            }
            .checkbox-wrapper-31 .stroke {
                fill: none;
                stroke: #fff;
                stroke-miterlimit: 10;
                stroke-width: 2px;
                stroke-dashoffset: 100;
                stroke-dasharray: 100;
                transition: ease all 0.6s;
                -webkit-transition: ease all 0.6s;
            }
            .checkbox-wrapper-31 .check {
                fill: none;
                stroke: #fff;
                stroke-linecap: round;
                stroke-linejoin: round;
                stroke-width: 2px;
                stroke-dashoffset: 22;
                stroke-dasharray: 22;
                transition: ease all 0.6s;
                -webkit-transition: ease all 0.6s;
            }
            .checkbox-wrapper-31 input[type=checkbox] {
                position: absolute;
                width: 100%;
                height: 100%;
                left: 0;
                top: 0;
                margin: 0;
                opacity: 0;
                -appearance: none;
            }
            .checkbox-wrapper-31 input[type=checkbox]:hover {
                cursor: pointer;
            }
            .checkbox-wrapper-31 input[type=checkbox]:checked + svg .background {
                fill: #6cbe45;
            }
            .checkbox-wrapper-31 input[type=checkbox]:checked + svg .stroke {
                stroke-dashoffset: 0;
            }
            .checkbox-wrapper-31 input[type=checkbox]:checked + svg .check {
                stroke-dashoffset: 0;
            }
            .yellow{
                background-color: #FFFF00 !important;
                color:#000 !important;
            }
            .red{
                color:#fff;
                background-color: #ff0000;
            }
            .purple{
                color:#fff;
                background-color: #7D2181;
            }
            .label-purple{
                padding:4px;
                border-radius:5px;
                color:#fff;
                background-color: #7D2181;
                font-weight:bold;
            }
            .label-red{
                padding:4px;
                border-radius:5px;
                color:#fff;
                background-color: #ff0000;
                font-weight:bold;
            }
            .label-yellow{
                padding:4px;
                border-radius:5px;
                background-color: #FFFF00;
                font-weight:bold;
            }
        </style>
	</head>
	<body>
		<header>
			<table>
				<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

		<form name="form2" method="post" action="">
			<section id="myapp" v-cloak >
                <div id="cargando" v-show="isLoading" class="loading" style="z-index: 10000;">
                    <span>Cargando...</span>
                </div>
				<nav>
					<table>
						<tr><?php menu_desplegable("teso");?></tr>
                        <tr>
							<td colspan="3" class="cinta">
                                <img src="imagenes/add.png" @click="window.location.href='teso-ingresosOtrosTributosCrear'" class="mgbt" title="Nuevo">
								<img src="imagenes/guardad.png"  title="Guardar"  class="mgbt">
								<img src="imagenes/buscad.png"   class="mgbt" title="Buscar">
                                <a href="" @click="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
								<img src="imagenes/nv.png" @click="mypop=window.open('teso-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                                <a @click="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
                                <a @click="printExcel()" class="mgbt"><img src="imagenes/excel.png" title="Excel"></a>
                                <a href="teso-menuIngresos.php"  class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
                            </td>
						</tr>
					</table>
				</nav>
				<article>
                    <div>
                        <table  class="inicio" align="center" >
                            <tbody>
                                <tr>
                                    <td class="titulos" colspan="4">:: Buscar ingresos</td>
                                    <td class="cerrar" style="width:7%;"><a href="teso-principal.php">Cerrar</a></td>
                                </tr>
                                <tr>
                                    <td>
                                        <input type="search"  placeholder="buscar código o nombre de ingreso" @keyup="search()" v-model="strSearch" style="width:55%">&nbsp;
                                        <input type="button" @click="search()"  value="Buscar"  />
                                    </td>
                                    <td style="width:8%;">.: Convenciones:</td>
                                    <td colspan="3">
                                        <span class="label-yellow">Cuenta sin asignar</span>
                                        <span class="label-red">Cuenta no habilitada</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <div class='subpantalla' style='height:50vh; width:100%; margin-top:0px;  overflow-x:hidden'>
                            <table class='inicio' align='center'>
                                <tbody>
                                    <tr>
                                        <td colspan='12' class='titulos'>.: Resultados Busqueda:</td>
                                    </tr>
                                    <tr>
                                        <td colspan='12'>Total: {{intResults}}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <table class='inicio'>
                                <thead>
                                    <tr>
                                        <th class="titulosnew00" >Código</th>
                                        <th class="titulosnew00" >Nombre</th>
                                        <th class="titulosnew00" align="left" >Presupuesto</th>
                                        <th class="titulosnew00" align="left" >Destino/Tercero</th>
                                        <th class="titulosnew00" align="left" >Afecta presupuesto</th>
                                        <th class="titulosnew00" align="left">Concepto</th>
                                        <th class="titulosnew00" align="left" >Tipo ingreso</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr @dblclick="editItem(data.codigo)" style="height:50px;" v-for="(data,index) in arrData"  :key="index"
                                    :class="[index % 2 ? 'saludo1a' : 'saludo2',(data.cuentapres == '' && data.is_tercero==2 && data.is_cuenta==2 ? 'yellow' : ''),
                                    (data.estado_cuenta == 2  && data.is_tercero== 2 && data.is_cuenta== 2 ? 'red' : '')]">
                                        <td >{{ data.codigo}}</td>
                                        <td >{{ data.nombre}}</td>
                                        <td >{{ data.cuentapres}}</td>
                                        <td >{{data.terceros}}</td>
                                        <td align="center">{{data.is_cuenta == "1" ? "No" : data.is_cuenta !=null && data.is_cuenta == 2 ? "Si" : ""}}</td>
                                        <td >{{ data.concepto}}</td>
                                        <td >{{ data.tipoingreso}}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div v-if="arrData !=''" class="inicio">
                            <p style="text-align:center">Página {{ intPage }} de {{ intTotalPages }}</p>
                            <ul style="list-style:none; padding:0;display:flex;justify-content: center;align-items:center">
                                <li v-show="intPage > 1" @click="search(intPage = 1)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c"><< </li>
                                <li v-show="intPage > 1" @click="search(--intPage)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c" ><</li>
                                <li v-show="intPage < intTotalPages" @click="search(++intPage)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c" >></li>
                                <li v-show="intPage < intTotalPages" @click="search(intPage = intTotalPages)" style="cursor:pointer;padding:4px 10px;background:#fff; border:1px solid #39c">>></li>
                            </ul>
                        </div>
                    </div>
				</article>
			</section>
		</form>

		<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
		<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="tesoreria/otros_tributos/buscar/teso-ingresosOtrosTributosBuscar.js?<?= date('d_m_Y_h_i_s');?>"></script>

	</body>
</html>
