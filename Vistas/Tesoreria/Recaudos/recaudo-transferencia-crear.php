<?php 
    headerAdmin($data);
    getModal("modalCuentasBancarias",$data);
?>
<div class="d-flex">
    <div class="w-50 d-flex">
        <div class="form-control">  
            <label class="form-label">Fecha :</label>
            <input type="date" v-model="strFecha">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li>
            </ul>
        </div>
        <div class="form-control">
            <label class="form-label">No. Liquidacion <span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" class="bg-warning cursor-pointer" v-model="objLiquidacion.codigo" @dblclick="isModalLiquidaciones=true;getSearch(1,'liquidaciones')">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.liquidacion" :key="index">{{data}}</li>
            </ul>
        </div>
    </div>
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label">Recaudado en:</label>
            <select v-show="!isSsf" v-model="selectRecaudo">
                <!-- <option value="caja">Caja</option> -->
                <option value="banco">Banco</option>
            </select>
            <select v-show="isSsf" v-model="selectRecaudo">
                <option value="ssf">Medio de pago</option>
            </select>
        </div>
        <div class="form-control ">
            <label class="form-label">Total :</label>
            <input type="text" :value="objLiquidacion.valortotal ? $formatNumber(objLiquidacion.valortotal) : ''" disabled class="text-right">
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="d-flex w-50">
        <div class="form-control" v-if="selectRecaudo=='banco'">
            <label class="form-label">Cuenta:</label>
            <div class="d-flex">
                <input type="text" class="bg-warning cursor-pointer w-25" v-model="objCuenta.cuenta_banco" @dblclick="isModalCuentasBancarias=true;getSearch(1,'bancos')" readonly>
                <input type="text" :value="objCuenta.nombre" disabled>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.cuenta" :key="index">{{data}}</li>
            </ul>
        </div>
        <div class="form-control" v-if="selectRecaudo=='ssf'">
            <label class="form-label">Cuenta:</label>
            <div class="d-flex">
                <input type="text" class="bg-warning cursor-pointer w-25" :value="objCuenta.cuenta_banco" @dblclick="isModalMedioPago=true" readonly>
                <input type="text" :value="objCuenta.nombre" disabled>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.cuenta" :key="index">{{data}}</li>
            </ul>
        </div>
    </div>
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label">Contribuyente:</label>
            <div class="d-flex">
                <input type="text" class="w-25" :value="objLiquidacion.tercero" disabled>
                <input type="text" :value="objLiquidacion.nombre" disabled>
            </div>
        </div>
    </div>
</div>
<div class="form-control">
    <label class="form-label">Concepto:</label>
    <textarea rows="3" :value="objLiquidacion.concepto" disabled></textarea>
</div>

<h2 class="titulos m-0">Detalle</h2>
<div class="table-responsive" style="height:30vh">
    <table class="table">
        <thead class="text-center">
            <tr>
                <th>Ingreso</th>
                <th>Sección presupuestal</th>
                <th>Fuente</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tbody class="fw-normal ">
            <tr v-for="(data,index) in objLiquidacion.det" :key="index">
                <td>{{data.codigo_ingreso+"-"+data.nombre_ingreso}}</td>
                <td>{{data.codigo_seccion+"-"+data.nombre_seccion}}</td>
                <td>{{data.codigo_fuente+"-"+data.nombre_fuente}}</td>
                <td class="text-right">{{$formatNumber(data.valor)}}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="fw-bold text-right">Total</td>
                <td class="text-right">{{objLiquidacion.valortotal ? $formatNumber(objLiquidacion.valortotal) : ''}}</td>
            </tr>
        </tfoot>
    </table>
</div>

<!-- MODALES -->
<div v-show="isModalLiquidaciones" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar liquidaciones</h5>
                <button type="button" @click="isModalLiquidaciones=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Buscar:</label>
                        <input type="text" v-model="strBuscar" @keyup="getSearch(1,'liquidaciones')">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina"  @change="getSearch(1,'liquidaciones')">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="">Todo</option>
                        </select>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Código</th>
                                <th>Concepto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'liquidaciones')">
                                <td class="text-center">{{data.codigo}}</td>
                                <td>{{data.concepto}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","liquidaciones")?>
            </div>
        </div>
    </div>
</div>

<div v-show="isModalMedioPago" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar medios de pago</h5>
                <button type="button" @click="isModalMedioPago=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Cuenta</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrMediosDePago" :key="index" @dblclick="selectItem(data,'bancos')">
                                <td class="text-center">{{data.cuenta_banco}}</td>
                                <td>{{data.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php footerAdmin($data)?>