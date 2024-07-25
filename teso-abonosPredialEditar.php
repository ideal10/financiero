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
		<title>:: IDEAL 10 - Tesorería</title>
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
                                <img src="imagenes/add.png" @click="window.location.href='teso-abonosPredialCrear'"  class="mgbt" title="Nuevo">
								<img src="imagenes/guardad.png" @click="save()"  title="Guardar"  class="mgbt">
								<img src="imagenes/busca.png" @click="window.location.href='teso-abonosPredialBuscar'"   class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" @click="mypop=window.open('teso-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                                <img src="imagenes/print.png" title="Imprimir" @click="printPDF()" class="mgbt">
                                <a href="teso-abonosPredialBuscar"  class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
                            </td>
						</tr>
					</table>
				</nav>
				<article>
                     <div  class="bg-white">
                        <div>
                            <h2 class="titulos m-0">Abono Acuerdo Predial Por Cuotas</h2>
                            <div class="w-75">
                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label m-0 fw-bold" for="">No. Abono:</label>
                                        <div class="d-flex">
                                            <button type="button" class="btn btn-primary" @click="editItem('prev')"><</button>
                                            <input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="editItem()">
                                            <button type="button" class="btn btn-primary" @click="editItem('next')">></button>
                                        </div>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label m-0 fw-bold" for="labelSelectName2">Fecha</label>
                                        <p class="m-0" >{{objCab.fecha}}</p>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label m-0 fw-bold" for="labelSelectName2">Valor</label>
                                        <p class="m-0" >{{formatNumero(objCab.valortotal)}}</p>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label fw-bold">Estado:</label>
                                        <span :class="[objCab.tipomovimiento =='201' ? 'badge-success' : 'badge-danger']" class="badge w-25">{{ objCab.tipomovimiento == "201" ? "Activo" : "Reversado"}}</span>
                                    </div>
                                </div>
                                <div v-if="objCab.id_predio!=''" class="d-flex">
                                    <div class="form-control ">
                                        <label class="form-label m-0 fw-bold" for="labelSelectName2">No. Liquidación</label>
                                        <p class="m-0"  >{{objCab.liquidacion}}</p>
                                    </div>
                                    <div class="form-control ">
                                        <label class="form-label m-0 fw-bold" for="labelSelectName2">No. Recibo de caja</label>
                                        <p class="m-0"  >{{objCab.recibo}}</p>
                                    </div>
                                </div>
                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label m-0 fw-bold">Concepto de abono:</label>
                                        <p class="m-0"  >{{objCab.concepto}}</p>
                                    </div>
                                </div>
                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label m-0 fw-bold" for="labelSelectName2">No. Documento:</label>
                                        <p class="m-0"  >{{objCab.tercero}}</p>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label m-0 fw-bold" for="labelSelectName2">Nombre:</label>
                                        <p class="m-0"  >{{objCab.nombre}}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div v-if="objCab.id_predio!='' && objCab.tipomovimiento == 201">
                            <h2 class="titulos m-0">Vigencias liberadas</h2>
                            <div class="table-responsive">
                                <table  class="table fw-normal">
                                    <thead>
                                        <tr>
                                            <th>Vigencia</th>
                                            <th>Tasa x mil</th>
                                            <th>Valor predial</th>
                                            <th>Descuento incentivo</th>
                                            <th>Recaudo predial</th>
                                            <th>Intereses predial</th>
                                            <th>Descuento intereses predial</th>
                                            <th>Bomberil</th>
                                            <th>Intereses bomberil</th>
                                            <th>Ambiental</th>
                                            <th>Intereses ambiental</th>
                                            <th>Alumbrado</th>
                                            <th>Liquidación</th>
                                            <th>Dias de mora</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(data,index) in arrVigencias" :key="index">
                                            <td>{{data.vigencia}}</td>
                                            <td>{{data.tasa_por_mil}}</td>
                                            <td>{{formatNumero(data.predial+data.predial_descuento)}}</td>
                                            <td>{{formatNumero(data.predial_descuento)}}</td>
                                            <td>{{formatNumero(data.predial)}}</td>
                                            <td>{{formatNumero(data.predial_intereses)}}</td>
                                            <td>{{formatNumero(data.predial_descuento_intereses)}}</td>
                                            <td>{{formatNumero(data.bomberil)}}</td>
                                            <td>{{formatNumero(data.bomberil_intereses)}}</td>
                                            <td>{{formatNumero(data.ambiental)}}</td>
                                            <td>{{formatNumero(data.ambiental_intereses)}}</td>
                                            <td>{{formatNumero(data.alumbrado)}}</td>
                                            <td>{{formatNumero(data.total_liquidacion)}}</td>
                                            <td>{{data.dias_mora}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
				</article>
			</section>
		</form>

		<script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
		<script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
        <script src="Librerias/vue/vue.min.js"></script>
		<script src="Librerias/vue/axios.min.js"></script>
		<script type="module" src="tesoreria/predial_abonos/editar/teso-abonosPredialEditar.js?<?= date('d_m_Y_h_i_s');?>"></script>

	</body>
</html>
