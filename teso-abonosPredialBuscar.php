<?php

    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
	session_start();
    if(empty($_SESSION)){
        header("location: index.php");
    }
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
		<title>:: IDEAL 10 - Tesoreria</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
        <script type="text/javascript" src="css/programas.js"></script>
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <style>
            .marcaRecibo{
                background-color: #ffc107 !important;
                color:#000;
                font-weight: bold;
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
                <div class="loading-container" v-show="isLoading" >
                    <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
                </div>
				<nav>
					<table>
						<tr><?php menu_desplegable("teso");?></tr>
                        <tr>
							<td colspan="3" class="cinta">
                                <img src="imagenes/add.png"  @click="window.location.href='teso-abonosPredialCrear.php'" class="mgbt" title="Nuevo">
								<img src="imagenes/guardad.png"   title="Guardar"  class="mgbt">
								<img src="imagenes/busca.png" @click="window.location.reload()"   class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" @click="mypop=window.open('teso-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                                <a @click="printExcel" class="mgbt"><img src="imagenes/excel.png" title="Excel"></a>
                                <a href="teso-gestioncobroporcuotas.php"  class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
							</td>
						</tr>
					</table>
				</nav>
				<article>
                    <div class="bg-white">
                        <div>
                            <h2 class="titulos m-0">Buscar abonos acuerdo prediales</h2>
                            <div class="d-flex">
                                <div class="form-control w-50">
                                    <label class="form-label">Buscar:</label>
                                    <input type="search" placeholder="buscar por abono, acuerdo o contribuyente" v-model="txtSearch" @keyup="search">
                                </div>
                                <div class="form-control w-50">
                                    <label class="form-label">Convenciones:</label>
                                    <span class="badge badge-warning w-25">Liquidaciones sin recibos de caja</span>
                                </div>
                            </div>
                            <h2 class="titulos m-0">Resultados: {{ txtResults }} </h2>
                        </div>
                        <div class="overflow-auto max-vh-50 overflow-x-hidden p-2" >
                            <table class="table table-hover fw-normal">
                                <thead>
                                    <tr>
                                        <th class="text-center">No. Abono</th>
                                        <th class="text-center">No. Acuerdo</th>
                                        <th class="text-center">No. Liquidacion</th>
                                        <th class="text-center">No. Recibo de caja</th>
                                        <th>Fecha</th>
                                        <th>Concepto</th>
                                        <th>Documento</th>
                                        <th>Nombre</th>
                                        <th class="text-right">Valor</th>
                                        <th class="text-center">Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(data,index) in arrDataCopy" :key="index" @dblclick="editItem(data.idabono)"
                                    :class="[data.cierre > 0 && data.recibo=='N/A' ? 'marcaRecibo' : '']">
                                        <td class="text-center">{{data.idabono}}</td>
                                        <td class="text-center">{{data.idacuerdo}}</td>
                                        <td class="text-center">{{data.cierre}}</td>
                                        <td class="text-center">{{data.recibo}}</td>
                                        <td>{{data.fecha}}</td>
                                        <td>{{data.concepto}}</td>
                                        <td>{{data.documento}}</td>
                                        <td>{{data.nombre}}</td>
                                        <td class="text-right">{{formatNumero(data.total)}}</td>
                                        <td class="text-center"><span :class="[data.tipomovimiento == '201' ? 'badge-success' : 'badge-danger']"class="badge">{{ data.tipomovimiento == "201" ? "Activo" : "Reversado"}}</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
				</article>
			</section>
		</form>

		<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
		<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="tesoreria/predial_abonos/buscar/teso-abonosPredialBuscar.js?<?= date('d_m_Y_h_i_s');?>"></script>

	</body>
</html>
