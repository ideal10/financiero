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
		<title></title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
        <link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
	</head>
	<body>
		<header>
			<table>
				<tr><script>barra_imagenes("trans");</script><?php cuadro_titulos();?></tr>
			</table>
		</header>

        <main id="myapp" v-cloak>
            <input type="hidden" value = "2" ref="pageType">
            <div class="loading-container" v-show="isLoading" >
                <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
            </div>
            <nav>
                <table>
                    <tr><?php menu_desplegable("trans");?></tr>
                </table>
                <div class="bg-white group-btn p-1" id="newNavStyle">
                    <button type="button" @click="window.location.href='trans-liquidacion-tramite-crear'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Nuevo</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path></svg>
                    </button>
                    <button type="button" @click="window.location.href='trans-liquidacion-tramite-buscar'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span>Buscar</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path></svg>
                    </button>
                    <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="mypop=window.open('trans-principal.php','',''); mypop.focus();">
                        <span>Nueva ventana</span>
                        <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"/></svg>
                    </button>
                    <button type="button" @click="mypop=window.open('trans-liquidacion-tramite-crear','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                        <span class="group-hover:text-white">Duplicar pantalla</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path></svg>
                    </button>
                    <button type="button" @click="window.location.href='trans-liquidacion-tramite-buscar'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                        <span>Atras</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path></svg>
                    </button>
                </div>
            </nav>
            <section class="bg-white">
                <div>
                    <h2 class="titulos m-0">Liquidación de trámite nro. {{intConsecutivo}}</h2>
                    <div class="d-flex">
                        <div class="d-flex">
                            <div class="form-control">
                                <label class="form-label" for="">Código:</label>
                                <div class="d-flex">
                                    <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                                    <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
                                    <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                                </div>
                            </div>
                            <div class="form-control" v-if="strEstado =='R'">
                                <label class="form-label">Tipo de movimiento:</label>
                                <select v-model="selectMovimiento">
                                    <option value="101">Crear documento</option>
                                    <option value="301">Reversar documento</option>
                                </select>
                            </div>
                            <div class="form-control w-25">
                                <label class="form-label">Estado:</label>
                                <div>
                                    <span class="badge" :class="[strEstado == 'S' ? 'badge-success' : strEstado == 'P' ? 'badge-primary' : 'badge-danger']">{{strEstado == 'S' ? 'Activo' : strEstado == 'P' ? 'Pagado' : strEstado == 'R' ? 'Reversado' : 'Anulado'}}</span>
                                </div>
                            </div>
                            <div class="form-control" v-if="strEstado == 'P'">
                                <label class="form-label">Nro. Comprobante de Ingreso:</label>
                                <div class="d-flex">
                                    <input type="number" class="text-center" :value="intIngresoInterno" disabled>
                                    <button type="button" class="btn btn-primary" @click="mypop=window.open('trans-ingreso-interno-editar?id='+intIngresoInterno,'',''); mypop.focus();">Ver</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div v-if="selectMovimiento == 101">
                        <div class="d-flex">
                            <div class="w-50 d-flex">
                                <div class="form-control">
                                    <label class="form-label">Tipo de trámite:</label>
                                    <select v-model="selectIngreso" disabled>
                                        <option value="">Seleccione</option>
                                        <option v-for="(data,index) in arrIngresos" :value="data.codigo" :key="index">{{data.nombre}}</option>
                                    </select>
                                </div>
                                <div class="form-control w-25">
                                    <label class="form-label">Fecha:</label>
                                    <input type="date" v-model="strFecha" disabled>
                                </div>
                                <div class="form-control w-50">
                                    <label class="form-label">Causación contable:</label>
                                    <select v-model="selectCausacion" disabled>
                                        <option value="1">Si</option>
                                        <option value="2">No</option>
                                    </select>
                                </div>
                                <div class="form-control ">
                                    <label class="form-label">Medio de pago:</label>
                                    <select v-model="selectMedioPago" disabled>
                                        <option value="CSF">Con SF</option>
                                        <option value="SSF">Sin SF</option>
                                    </select>
                                </div>
                            </div>
                            <div class="w-50 d-flex">
                                <div class="form-control w-50">
                                    <label class="form-label">Placa:</label>
                                    <input type="text" v-model="objAuto.placa" disabled>
                                </div>
                                <div class="form-control">
                                    <label class="form-label">Propietario:</label>
                                    <div class="d-flex">
                                        <input type="text" class="w-25 " disabled v-model="objTercero.cedulanit">
                                        <input type="text" v-model="objTercero.nombre" disabled>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div>
                            <h2 class="titulos m-0">Detalle</h2>
                            <div class="table-responsive" style="height:30vh">
                                <table class="table table-hover">
                                    <thead class="text-center">
                                        <tr>
                                            <th>Ingreso</th>
                                            <th>Nombre Ingreso</th>
                                            <th>Valor</th>
                                        </tr>
                                    </thead>
                                    <tbody class="fw-normal ">
                                        <tr v-for="(data,index) in arrIngresoDet" :key="index">
                                            <td class="text-center">{{data.ingreso.codigo}}</td>
                                            <td>{{data.ingreso.nombre}}</td>
                                            <td class="text-right">{{formatMoney(data.valor)}}</td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="2" class="fw-bold text-right">Total</td>
                                            <td class="text-right">{{formatMoney(intTotal)}}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div v-if="selectMovimiento == 301">
                        <h2 class="titulos m-0">Reversar liquidación de trámite</h2>
                        <div class="w-100">
                            <div class="d-flex">
                                <div class="form-control">
                                    <label class="form-label">Fecha :</label>
                                    <input type="date" v-model="strFechaRev" disabled>
                                </div>
                                <div class="form-control pb-3">
                                    <label class="form-label">No. de liquidación:</label>
                                    <input type="text" v-model="objRev.codigo" disabled>
                                </div>
                            </div>
                            <div class="d-flex">
                                <div class="form-control">
                                    <label class="form-label">Descripción <span class="text-danger fw-bolder">*</span>:</label>
                                    <textarea rows="3" v-model="strConceptoRev" disabled></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </main>
        <script src="Librerias/vue/vue.min.js"></script>
		<script type="module" src="transporte/js/functions_liquidacion_tramite.js?<?= date('d_m_Y_h_i_s');?>"></script>
	</body>
</html>
