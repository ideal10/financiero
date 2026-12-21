<?php 
    headerAdmin($data);
    getModal("modalTerceros");
    getModal("modalLista");
?>
<input type="hidden" value = "<?=$data['tipo_liquidacion']?>" ref="tipoLiquidacion">
<input type="hidden" value = "<?=$data['contabilidad']?>" ref="contabilidad">
<div class="d-flex justify-end align-items-center barra-estado" style="padding: 0 8px;">
    <estado-formulario modo="edicion" :cambios="hayCambios" v-if="txtStatus == 'S'"></estado-formulario>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="">Código:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text" style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control" v-if="txtStatus == 'P'">
        <label class="form-label">No. Ingreso <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" :value="txtRecaudoTransferencia" disabled>
            <app-button class="btn btn-primary" @click="view(txtRecaudoTransferencia,'ingresos')">Ver</app-button>
        </div>
    </div>
    <div class="form-control">  
        <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
        <input type="date" v-model="strFecha">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li>
        </ul>
    </div>
    <div class="form-control">
        <label class="form-label">Tercero <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" class="w-25 bg-warning cursor-pointer" v-model="objTercero.codigo" @dblclick="isModalTercero=true;getSearch(1,'terceros');" readonly>
            <input type="text" v-model="objTercero.nombre" disabled>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tercero" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label">Causación contable <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="selectCausacion">
            <option value="1">Si</option>
            <option value="2">No</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.causacion" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label">Medio de pago <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="selectMedioPago">
            <option value="CSF">CSF</option>
            <option value="SSF">SSF</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.mediopago" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label">Estado:</label>
        <div>
            <span class="badge" :class="[txtStatus == 'S' && txtRecaudoTransferencia == 0 ? 'badge-success' : txtRecaudoTransferencia > 0 ? 'badge-primary' :'badge-danger']">
                {{ txtStatus == 'S' && txtRecaudoTransferencia == 0 ? 'Activo' : txtRecaudoTransferencia > 0 ? 'Pagado' :'Anulado' }}
            </span>
        </div>
    </div>
</div>
<div class="form-control">
    <label class="form-label">Concepto:</label>
    <textarea rows="3" v-model="txtConcepto"></textarea>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.concepto" :key="index">{{data}}</li></ul>
</div>

<h2 class="titulos">Detalle</h2>
<div class="d-flex w-100">
    <div class="form-control">
        <label class="form-label">Código de ingreso:</label>
        <div class="d-flex">
            <input type="text" class="w-25 bg-warning cursor-pointer me-1" v-model="objIngreso.codigo" @dblclick="openModal('ingreso')">
            <input type="text" v-model="objIngreso.nombre" disabled>
        </div>
    </div>
    <div class="form-control" v-show="isFuente">
        <label class="form-label">Fuente:</label>
        <div class="d-flex">
            <input type="text" class="w-25 bg-warning cursor-pointer" v-model="objFuente.codigo" @dblclick="openModal('fuente')">
            <input type="text" v-model="objFuente.nombre" disabled>
        </div>
    </div>
    <div class="form-control w-50">
        <label class="form-label">Seccion presupuestal:</label>
        <select v-model="selectSeccion">
            <option v-for="(data,index) in arrSecciones" :key="index" :value="data.codigo">{{data.codigo+"-"+data.nombre}}</option>
        </select>
    </div>
    <div class="form-control w-50">
        <label class="form-label" for="">Valor:</label>
        <div class="form-number number-primary">
            <span></span>
            <input class="text-right me-1" type="text" v-model="txtValor" @input="formatInputNumber('txtValor', 'txtValorSinFormato')">
            <button type="button" class="btn btn-primary" @click="add()">Agregar</button>
        </div>
    </div>
</div>
<ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
<div class="table-responsive" style="height:40vh">
    <table class="table">
        <thead class="text-center">
            <tr>
                <th>Ingreso</th>
                <th>Seccion presupuestal</th>
                <th>Fuente</th>
                <th>Valor</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody class="fw-normal ">
            <tr v-for="(data,index) in arrDetalle" :key="index">
                <td>{{data.ingreso.codigo+"-"+data.ingreso.nombre}}</td>
                <td>{{data.seccion.codigo+"-"+data.seccion.nombre}}</td>
                <td>{{data.fuente.codigo+"-"+data.fuente.nombre}}</td>
                <td class="text-right">{{$formatNumber(data.valor)}}</td>
                <td class="text-center"><button type="button" class="btn btn-sm btn-danger" @click="del(index)">Eliminar</button></td>
            </tr>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="fw-bold text-right">Total</td>
                <td class="text-right">{{$formatNumber(totalValor)}}</td>
            </tr>
        </tfoot>
    </table>
</div>

<?php footerAdmin($data)?>