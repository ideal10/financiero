<?php
/*
    //PROPÓSITO DE ARCHIVO
    En este archivo irá unicamente el html con el que se va a trabajar, ya que, el encabezado como estilos, botones,
    enlaces javascript, entre otros, ya se encuentran en las funciones php: headerAdmin(), footerAdmin()

    //VARIABLE $data
    La variable $data contiene la información guardada desde el controlador, por ende, puedo manipularla en la vista.

    //NOMBRE DE ARCHIVOS
    El nombre de este archivo debe seguir el estilo kebab-case con el siguiente orden:
    modulo-proceso-tipo

    Ejemplo, estoy trabajando en el modulo de transporte, el proceso se llama "liquidación de trámites"
    y la primera vista que voy hacer es el crear, asi que, el nombre del archivo quedaría:

    trans-liquidacion-tramite-crear.php

    //MODALES COMUNES
    En caso de requerir modales en común, como lo son: terceros,automotores,cuentas presupuestales, etc.
    puede utilizar la funcion getModal('nombreModal') como se muestra de ejemplo en este archivo.

    Si el modal que está llamando no existe, deberá crear el archivo en la siguiente ruta:
    Vistas->Templates->Modal
    el nombre del modal utilizará el estilo camelCase y la primera palabra debe decir "modal", ejemplo:

    Necesito crear un modal para las cuentas contables, entonces el archivo se llamaria: modalCuentasContables.php

    //MODALES ESPECÍFICOS
    Si son modales que se utilizarán solo en esta vista, entonces se crean en la misma.

    //Etiquetas

    Para el editar/ver tendrá una etiqueta tipo hidden  para recibir el consecutivo a través de la variable $data y capturar el mismo
    desde el archivo javascript.

    <input type="hidden" value = "<?=$data['consecutivo']?>" ref="intConsecutivo">
*/
    headerAdmin($data);
    getModal("modalTerceros",$data);
    getModal("modalPlacasAutomotor",$data);
?>

<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label">Tipo de movimiento <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectMovimiento">
                <option value="101">Crear documento</option>
                <option value="301">Reversar documento</option>
            </select>
        </div>
        <div class="form-control" v-if="selectMovimiento == '101'">
            <label class="form-label">Tipo de trámite <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectIngreso" @change="getIngresoDet()">
                <option value="">Seleccione</option>
                <option v-for="(data,index) in arrIngresos" :value="data.codigo" :key="index">{{data.nombre}}</option>
            </select>
        </div>
    </div>
    <div class="d-flex w-50" v-if="selectMovimiento == '101'">
        <div class="form-control ">
            <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="strFecha">
        </div>
        <div class="form-control ">
            <label class="form-label">Causación contable <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectCausacion">
                <option value="1">Si</option>
                <option value="2">No</option>
            </select>
        </div>
        <div class="form-control ">
            <label class="form-label">Medio de pago <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectMedioPago">
                <option value="CSF">Con SF</option>
                <option value="SSF">Sin SF</option>
            </select>
        </div>
    </div>
</div>
<div v-if="selectMovimiento == 101">
    <div class="d-flex">
        <div class="w-50 d-flex">
            <div class="form-control w-50">
                <label class="form-label">Placa <span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="bg-warning cursor-pointer" v-model="objAuto.placa" @change="getSearch(1,'placas',objAuto.placa)" @dblclick="isModalPlaca=true;getSearch(1,'placas')">
            </div>
            <div class="form-control">
                <label class="form-label">Propietario:</label>
                <div class="d-flex">
                    <input type="text" class="w-25 " disabled v-model="objAuto.propietario">
                    <input type="text" v-model="objAuto.nombre_tercero" disabled>
                </div>
            </div>
        </div>
        <div class="w-50 d-flex">
            <div class="form-control" v-if="selectIngreso == 5 || selectIngreso == 4">
                <label class="form-label">Nuevo propietario <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="w-25 bg-warning cursor-pointer" v-model="objTercero.cedulanit" @change="getSearch(1,'terceros',objTercero.cedulanit)" @dblclick="isModalTercero=true;getSearch(1,'terceros')">
                    <input type="text" v-model="objTercero.nombre" disabled>
                </div>
            </div>
        </div>
    </div>
    <div>
        <h2 class="titulos m-0">Detalle</h2>
        <div class="table-responsive" style="height:30vh">
            <table class="table">
                <thead class="text-center">
                    <tr>
                        <th>Ingreso</th>
                        <th>Nombre Ingreso</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody class="fw-normal">
                    <tr v-for="(data,index) in arrIngresoDet" :key="index">
                        <td class="text-center">{{data.numeral}}</td>
                        <td>{{data.nombre}}</td>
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
    <p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
    <div class="w-100">
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFechaRev">
            </div>
            <div class="form-control pb-3">
                <label class="form-label">No. de liquidación <span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="bg-warning cursor-pointer"  @change="getSearch(1,'liquidacion',objRev.id_recaudo)" @dblclick="getSearch(1,'liquidacion');isModalRev=true" v-model="objRev.id_recaudo" >
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Descripción <span class="text-danger fw-bolder">*</span>:</label>
                <textarea rows="3" v-model="strConceptoRev"></textarea>
            </div>
        </div>
    </div>
</div>
<!-- MODALES ESPECÍFICOS -->
<div v-show="isModalRev" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar liquidaciones de trámites</h5>
                <button type="button" @click="isModalRev=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="">Todo</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label " for="">Fecha inicial:</label>
                        <input type="date" v-model="strFechaInicial" >
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="">Fecha final:</label>
                        <input type="date" v-model="strFechaFinal">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="">Código:</label>
                        <input type="text" v-model="strCodigo">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="">Placa:</label>
                        <input type="text" v-model="strPlaca">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="">CC/NIT:</label>
                        <input type="text" v-model="strTercero">
                    </div>
                    <div class="form-control">
                        <label class="form-label">Concepto:</label>
                        <input type="search" v-model="strBuscar">
                    </div>
                    <div class="form-control justify-between">
                        <div></div>
                        <button type="button" @click="getSearch(1,'liquidacion')" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Código</th>
                                <th>Placa</th>
                                <th>CC/NIT</th>
                                <th>Nombre</th>
                                <th>Concepto</th>
                                <th>Fecha</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'liquidacion')">
                                <td class="text-center">{{data.id_recaudo}}</td>
                                <td class="text-center">{{data.placa}}</td>
                                <td>{{data.tercero}}</td>
                                <td>{{data.nombre}}</td>
                                <td >{{data.concepto}}</td>
                                <td class="text-center">{{data.fecha}}</td>
                                <td class="text-right">{{data.total_format}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="arrData.length > 0" class="list-pagination-container">
                    <p>Página {{ intPagina }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="intPagina > 1" @click="getSearch(intPagina = 1,'liquidacion')"><< </li>
                        <li v-show="intPagina > 1" @click="getSearch(--intPagina,'liquidacion')"><</li>
                        <li v-for="(pagina,index) in arrBotones" :class="intPagina == pagina ? 'active' : ''" @click="getSearch(pagina,'liquidacion')" :key="index">{{pagina}}</li>
                        <li v-show="intPagina < intTotalPaginas" @click="getSearch(++intPagina,'liquidacion')">></li>
                        <li v-show="intPagina < intTotalPaginas" @click="getSearch(intPagina = intTotalPaginas,'liquidacion')" >>></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
