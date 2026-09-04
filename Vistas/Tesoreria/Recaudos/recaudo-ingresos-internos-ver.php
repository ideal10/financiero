<?php 
    headerAdmin($data);
    getModal("modalCuentasBancarias",$data);
    getModal("Tesoreria/modalLiquidaciones",$data);
?>

<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="d-flex w-50">
        <div class="form-control w-50">
            <label class="form-label" for="">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text" style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" :value="objForm.fecha" disabled>
        </div>
        <div class="form-control w-50">
            <label class="form-label">No. Liquidacion <span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" class="bg-warning cursor-pointer" :value="objForm.liquidacion.codigo" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Recaudado en <span class="text-danger fw-bolder">*</span>:</label>
            <select v-if="objForm.liquidacion.medio_pago == 1" :value="objForm.forma" disabled>
                <option value="banco">Banco</option>
                <option value="caja">Caja</option>
            </select>
            <select v-else :value="objForm.forma" disabled>
                <option value="banco">Medio de pago</option>
            </select>
        </div>
    </div>
    <div class="d-flex w-50" v-if="objForm.forma=='banco'">
        <div class="form-control">
            <label class="form-label">Cuenta <span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="bg-warning cursor-pointer w-25" disabled v-if="objForm.liquidacion.medio_pago == 1" :value="objForm.banco.cuenta_banco" readonly  @dblclick="isModalCuentasBancarias=true;getSearch(1,'bancos')">
                <input type="text" class="bg-warning cursor-pointer w-25" disabled v-else :value="objForm.banco.cuenta_banco" readonly  @dblclick="isModalCuentasBancarias=true;getSearch(1,'medios_pago')">
                <input type="text" :value="objForm.banco.nombre" disabled>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.cuenta" :key="index">{{data}}</li></ul>
        </div>
    </div>
    <div class="d-flex w-50" v-if="objForm.forma=='caja'">
        <div class="form-control">
            <label class="form-label">Caja <span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="w-25" :value="objForm.caja.cuenta" disabled>
                <input type="text" :value="objForm.caja.nombre" disabled>
            </div>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.caja" :key="index">{{data}}</li></ul>
    </div>
</div>

<div class="d-flex">
    <div class="d-flex w-50">
        <div class="form-control ">
            <label class="form-label">Total :</label>
            <input type="text" :value="objForm.liquidacion.valortotal ? $formatNumber(objForm.liquidacion.valortotal) : ''" disabled>
        </div>
    </div>
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label">Contribuyente:</label>
            <div class="d-flex">
                <input type="text" class="w-25" :value="objForm.liquidacion.tercero" disabled>
                <input type="text" :value="objForm.liquidacion.nombre" disabled>
            </div>
        </div>
    </div>
</div>

<div class="form-control">
    <label class="form-label">Concepto <span class="text-danger fw-bolder">*</span>:</label>
    <textarea rows="3" :value="objForm.liquidacion.concepto" disabled></textarea>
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
            <tr v-for="(data,index) in objForm.liquidacion.detalle" :key="index">
                <td>{{data.codigo_ingreso+"-"+data.nombre_ingreso}}</td>
                <td>{{data.codigo_cc+"-"+data.nombre_centro}}</td>
                <td>{{data.codigo_fuente+"-"+data.nombre_fuente}}</td>
                <td class="text-right">{{$formatNumber(data.valor)}}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="fw-bold text-right">Total</td>
                <td class="text-right">{{objForm.liquidacion.valortotal ? $formatNumber(objForm.liquidacion.valortotal) : ''}}</td>
            </tr>
        </tfoot>
    </table>
</div>
<?php footerAdmin($data)?>