<?php
    headerAdmin($data);
    getModal("modalNominasAprobadas",$data);
    require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
    getModal("modalTerceros",$data);
?>
<input type="hidden" ref="tipoEgreso" value="2">
<div class="d-flex">
    <div class="d-flex" :class="selectFormaPago != 'caja' ? 'w-50' : 'w-100'">
        <div class="form-control">
            <label class="form-label" for="">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>
        <div class="form-control">
            <label class="form-label">Fecha:</label>
            <input type="date" v-model="strFecha" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Nómina aprobada:</label>
            <input type="text" v-model="objEgreso.id_orden" class="text-center" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Medio de pago:</label>
            <input type="text" v-model="objEgreso.medio_pago" class="text-center" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Forma de pago <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectFormaPago" disabled>
                <option value="cheque">Cheque</option>
                <option value="transferencia">Transferencia</option>
                <option value="caja">Caja</option>
            </select>
        </div>
    </div>
    <div class="d-flex w-50" v-if="selectFormaPago != 'caja'">
        <div class="form-control w-25">
            <label class="form-label">No. {{ selectFormaPago }}:</label>
            <input type="text" v-model="strTransferencia" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Cuenta:</label>
            <div class="d-flex">
                <input type="text" class="w-25" v-model="objEgreso.cuentabanco" disabled>
                <input type="text" :value="objEgreso.nombre_banco" disabled>
            </div>
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Tercero <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" class="w-25" :value="objEgreso.tercero" disabled>
            <input type="text" :value="objEgreso.nombre_tercero" disabled>
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Concepto:</label>
        <input type="text" v-model="objEgreso.concepto" disabled>
    </div>
    <div class="form-control w-25">
        <label class="form-label">Total:</label>
        <input type="text" :value="formatMoney(objEgreso.valortotal)" class="text-right" disabled>
    </div>
    <div class="form-control w-15">
        <label class="form-label">Estado:</label>
        <div>
            <span class="badge" :class="objEgreso.estado == 'S' ? 'badge-success' : 'badge-danger'">{{ objEgreso.estado == 'S' ? 'Activo' : 'Anulado' }}</span>
        </div>
    </div>
</div>
<div class="table-responsive overflow-auto" style="height:50vh">
    <table class="table fw-normal">
        <thead>
            <tr class="text-center">
                <th>Tipo</th>
                <th>CC/NIT Entidad</th>
                <th>Entidad</th>
                <th>CC/NIT</th>
                <th>Nombre</th>
                <th>Centro costo</th>
                <th>Cuenta presupuestal</th>
                <th>Fuente</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in objEgreso.detalle" :key="index">
                <td>{{data.nombre_tipo}}</td>
                <td>{{data.tercero}}</td>
                <td>{{data.nombre_tercero}}</td>
                <td>{{data.ntercero_det}}</td>
                <td>{{data.nombre_tercero_det}}</td>
                <td class="text-center">{{data.cc}}</td>
                <td>{{data.cuentap}}</td>
                <td>{{data.fuente}}</td>
                <td class="text-right">{{formatMoney(data.valor)}}</td>
            </tr>
            <tr class="bg-secondary text-right fw-bold">
                <td colspan="8">Total:</td>
                <td>{{formatMoney(objEgreso.valortotal)}}</td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>
