<?php headerAdmin($data);?>
<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Contrato laboral <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" v-model="objContrato.codigo" @dblclick="isModalContrato=true" @change="search('cod_contrato');" class="colordobleclik w-25">
            <input type="text" v-model="objContrato.nombre" disabled>
        </div>
    </div>
    <div class="form-control w-50">
        <label class="form-label">Salario básico <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="objContrato.salario_formato" disabled>
    </div>
    <div class="form-control w-25">
        <label class="form-label">No. Resolución</label>
        <input type="text" v-model="txtResolucion">
    </div>
    <div class="form-control w-25">
        <label class="form-label">Fecha Inicial <span class="text-danger fw-bolder">*</span>:</label>
        <input type="date" v-model="txtFechaInicial" @change="calcularDias()">
    </div>
    <div class="form-control w-25">
        <label class="form-label">Fecha final <span class="text-danger fw-bolder">*</span>:</label>
        <input type="date" v-model="txtFechaFinal" @change="calcularDias()">
    </div>
    <div class="form-control w-25">
        <label class="form-label">Total dias:</label>
        <input type="text" v-model="txtDias" disabled>
    </div>
</div>
<?php require __DIR__.'/_modalidad.php'; ?>
<div v-if="!isCompensada" class="d-flex">
    <div class="form-control">
        <label for="labelCheckEps" class="form-label">Pagar EPS y AFP</label>
        <div class="d-flex align-items-center" >
            <label for="labelCheckEps" class="form-switch">
                <input type="checkbox" id="labelCheckEps" v-model="checkEps" >
                <span></span>
            </label>
        </div>
    </div>
    <div class="form-control">
        <label for="labelCheckArl" class="form-label">Pagar ARL:</label>
        <div class="d-flex align-items-center" >
            <label for="labelCheckArl" class="form-switch">
                <input type="checkbox" id="labelCheckArl" v-model="checkArl" >
                <span></span>
            </label>
        </div>
    </div>
    <div class="form-control">
        <label for="labelCheckPara" class="form-label">Pagar Parafiscales:</label>
        <div class="d-flex align-items-center" >
            <label for="labelCheckPara" class="form-switch">
                <input type="checkbox" id="labelCheckPara" v-model="checkPara" >
                <span></span>
            </label>
        </div>
    </div>
</div>
<h2 v-if="!isCompensada" class="titulos m-0 mt-2">Días de sueldo que se descuentan</h2>
<div v-if="!isCompensada" class="overflow-auto" style="height:40vh;">
    <table class="table fw-normal">
        <thead class="text-center">
            <th>Mes</th>
            <th>Dias</th>
            <th>Valor dia</th>
            <th>Valor total</th>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrVacaciones" :key="index">
                <td>{{data.nombre}}</td>
                <td class="text-center">
                    <div class="d-flex">
                        <div class="form-control">
                            <input type="number" v-model="data.dias" @keyup="recalDias()">
                        </div>
                    </div>
                </td>
                <td class="text-right">
                    <div class="form-control">
                        <input type="text" v-model="data.valor_dia_formato" @input="formatInputNumber(data,'valor_dia_formato','valor_dia')">
                    </div>    
                </td>
                <td class="text-right">{{$formatNumber(data.valor_total)}}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr class="bg-secondary fw-bold">
                <td colspan="3" class="text-right">Total</td>
                <td class="text-right">{{$formatNumber(txtTotal)}}</td>
            </tr>
        </tfoot>
    </table>
</div>
<!-- MODALES-->
<div v-show="isModalContrato" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar contratos</h5>
                <button type="button" @click="isModalContrato=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-column">
                    <div class="form-control m-0 mb-3">
                        <input type="search" placeholder="Buscar" v-model="txtSearchContrato" @keyup="search('modal_contrato')" id="labelInputName">
                    </div>
                    <div class="form-control m-0 mb-3">
                        <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosContrato}}</span></label>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>CC/NIT</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrContratosCopy" :key="index" @dblclick="selectItem(data)">
                                <td>{{data.codigo}}</td>
                                <td>{{data.tercero}}</td>
                                <td>{{data.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
