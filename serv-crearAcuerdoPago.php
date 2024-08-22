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
		<title>:: IDEAL 10 - Servicios publicos</title>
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
				<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

		<form name="form2" method="post" action="">
			<section id="myapp" v-cloak >
                <div class="loading-container" v-show="isLoading" >
                    <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
                </div>
				<nav>
					<table>
						<tr><?php menu_desplegable("ccpet");?></tr>
                        <tr>
							<td colspan="3" class="cinta">
                                <img src="imagenes/add2.png" class="mgbt" title="Nuevo">
								<img src="imagenes/guarda.png" title="Guardar" @click="save" class="mgbt">
								<img src="imagenes/buscad.png" class="mgbt" title="Buscar">
								<img src="imagenes/nv.png" @click="mypop=window.open('serv-principal.php','',''); mypop.focus();" class="mgbt" title="Nueva Ventana">
                                <!-- <img src="imagenes/excel.png" @click="printExcel" alt="excel" title="Excel" class="mgbt"> -->
                            </td>
						</tr>
					</table>
				</nav>
				<article>
                    <div class="bg-white">
                        <div>
                            <h2 class="titulos m-0">Tipo de movimiento</h2>
                            <div class="d-flex">
                                <div class="form-control">
                                    <select class="w-25" v-model="tipoMov">
                                        <option value="101">Crear acuerdo</option>
                                        <option value="102">Anular acuerdo</option>
                                        <option value="103">Finalizar acuerdo</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>


                    <div class="bg-white" v-if="tipoMov == '101'">
                        <div>
                            <h2 class="titulos m-0">Crear acuerdo de pago</h2>
                            <p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
                            <div class="w-75">
                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label m-0" for="">Consecutivo acuerdo: </label>
                                        <input type="text" class="text-center" v-model="codAcuerdo" readonly>
                                    </div>

                                    <div class="form-control">
                                        <label class="form-label m-0" for="">Fecha recaudo <span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="date" class="text-center" v-model="fechaAcuerdo">
                                    </div>

                                    <div class="form-control">
                                        <label class="form-label m-0" for="">Número de factura <span class="text-danger fw-bolder">*</span>:</label>
                                        <div class="d-flex">
                                            <input type="number" class="text-center" v-model="numFactura" v-on:keyup.enter="searchDataFactura">
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex">
                                    <div class="form-control w-25">
                                        <label class="form-label m-0" for="">Codigo de usuario: </label>
                                        <input type="text" class="text-center" v-model="dataUsu.codUsuario" readonly>
                                    </div>

                                    <div class="form-control w-25">
                                        <label class="form-label m-0" for="">Documento:</label>
                                        <input type="text" class="text-center" v-model="dataUsu.documento" readonly>
                                    </div>

                                    <div class="form-control">
                                        <label class="form-label m-0" for="">Nombre tercero:</label>
                                        <div class="d-flex">
                                            <input type="text" v-model="dataUsu.name" readonly>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label m-0" for="">Valor factura:</label>
                                        <input type="text" class="text-center" v-model="formatNumero(valorFactura)" readonly>
                                    </div>

                                    <div class="form-control align-items-center">
                                        <label class="form-label m-0" for="">Descuento de intereses:</label>
                                        <label class="form-switch" @change="changeStateDiscount">
                                            <input type="checkbox" v-model="descuentoIntereses">
                                            <span></span>
                                        </label>
                                    </div>

                                    <div class="form-control" v-if="descuentoIntereses == true">
                                        <label class="form-label m-0" for="">Porcentaje descuento:</label>
                                        <select v-model="porcentajeDescuento" @change="calculateDiscount">
                                            <option value="0">Seleccione</option>
                                            <option v-bind:value="10">10%</option>
                                            <option v-bind:value="20">20%</option>
                                            <option v-bind:value="30">30%</option>
                                            <option v-bind:value="40">40%</option>
                                            <option v-bind:value="50">50%</option>
                                            <option v-bind:value="60">60%</option>
                                            <option v-bind:value="70">70%</option>
                                            <option v-bind:value="80">80%</option>
                                            <option v-bind:value="90">90%</option>
                                            <option v-bind:value="100">100%</option>
                                        </select>
                                    </div>

                                    <div class="form-control" v-if="descuentoIntereses == false">
                                        <label class="form-label m-0" for="">Porcentaje descuento:</label>
                                        <select v-model="porcentajeDescuento">
                                            <option value="0">Seleccione</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="d-flex">
                                    <div class="form-control">
                                        <label class="form-label m-0" for="">Valor factura para Acuerdo:</label>
                                        <input type="text" class="text-center" v-model="formatNumero(valorFacturaAcuerdo)" readonly>
                                    </div>

                                    <div class="form-control">
                                        <label class="form-label m-0" for="">Valor abono <span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="number" class="text-center" v-model="valorAbono" v-on:keyup.enter="calculateValorAcuerdo">
                                    </div>

                                    <div class="form-control">
                                        <label class="form-label m-0" for="">Valor acuerdo:</label>
                                        <input type="text" class="text-center" v-model="formatNumero(valorAcuerdo)" readonly>
                                    </div>

                                    <div class="form-control">
                                        <label class="form-label m-0" for="">Numero de cuotas <span class="text-danger fw-bolder">*</span>:</label>
                                        <input type="number" class="text-center" v-model="numeroCuotas" v-on:keyup.enter="calculateValueCuota">
                                    </div>

                                    <div class="form-control">
                                        <label class="form-label m-0" for="">Valor cuota:</label>
                                        <input type="text" class="text-center" v-model="formatNumero(valorCuota)" readonly>
                                    </div>
                                </div>

                                <div class="d-flex">
                                    <div class="form-control w-25">
                                        <label class="form-label m-0" for="">Medio de pago <span class="text-danger fw-bolder">*</span>:</label>
                                        <select v-model="medioPago">
                                            <option value="">Seleccione</option>
                                            <option value="banco">Banco</option>
                                            <option value="caja">Caja</option>
                                        </select>
                                    </div>

                                    <div class="form-control" v-if="medioPago == 'banco'">
                                        <label class="form-label m-0" for="">Banco <span class="text-danger fw-bolder">*</span>:</label>
                                        <select v-model="banco">
                                            <option value="">Seleccione</option>
                                            <option v-for="data in bancos" v-bind:value="data.cuentaContable">
                                                {{ data.cuentaBancaria+"-"+data.nombre }}
                                            </option>
                                        </select>
                                    </div>

                                    <div class="form-control" v-if="medioPago != 'banco'">
                                        <label class="form-label m-0" for="">Banco <span class="text-danger fw-bolder">*</span>:</label>
                                        <select v-model="banco">
                                            <option value="">Seleccione</option>
                                        </select>
                                    </div>
                                </div>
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
		<script type="module" src="servicios_publicos/acuerdoPago/crear/serv-crearAcuerdoPago.js"></script>

	</body>
</html>
