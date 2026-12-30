<?php headerAdmin($data);?>
<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label" for="">Código:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control w-25">
        <label class="form-label">Estado:</label>
        <span :class="[txtEstado == 'S'  ? 'badge-success' : 'badge-danger']" class="badge">{{ txtEstado == "S" ? "Activo" : "Inactivo" }}</span>
    </div>
    <div class="form-control">
        <label class="form-label">Contrato laboral <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" :value="objContrato.codigo" disabled class="w-25">
            <input type="text" :value="objContrato.nombre" disabled>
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
<?php footerAdmin($data); ?>
