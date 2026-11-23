<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label m-0" for="">Consecutivo</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text" v-model="consecutivo" class="text-center" readonly>
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div> 
    </div> 

    <div class="form-control w-25"> 
        <label class="form-label m-0" for="">Fecha</label>
        <input type="date" class="text-center" v-model="cabecera.fecha" readonly>
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Documento tercero</label>
        <input type="text" class="text-center" v-model="cabecera.documento_tercero" readonly>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Nombre tercero</label>
        <input type="text" v-model="cabecera.nombre_tercero" readonly>
    </div>

    <div class="form-control w-15"> 
        <label class="form-label m-0" for="">Estado</label>
        <span :class="cabecera.estado == 'P' ? 'badge-success' : (cabecera.estado == 'S' ? 'badge-warning' : 'badge-danger')" class="badge">
            {{ cabecera.estado == 'S' ? 'Pendiente de pago' : (cabecera.estado == 'P') ? 'Pago realizado' : (cabecera.estado == 'R') ? 'Liquidacion reversada' : 'Liquidacion anulada' }}
        </span>
    </div>
</div>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="">Concepto</label>
        <input type="text" v-model="cabecera.concepto" readonly>
    </div>
</div>

<div class="d-flex" v-if="cabecera.estado == 'R'">
    <div class="form-control w-25">
        <label class="form-label m-0" for="">Fecha reversado</label>
        <input type="date" class="text-center" v-model="fechaReversion" readonly>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Concepto reversion</label>
        <input type="text" v-model="conceptoReversion" readonly>
    </div>
</div>

<div class="overflow-auto">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Descripción</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(item,index) in listadoConceptosAgregados" :key="index" class="text-center">
                <td>{{ item.codigo }}</td>
                <td class="text-left">{{ item.descripcion }}</td>
                <td class="text-right">{{ formatNumber(item.valor) }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr class="bg-secondary fw-bold text-right">
                <td colspan="2">Total</td>
                <td class="text-right">{{ calcularTotalConceptos() }}</td>
            </tr>
        </tfoot>
    </table>
</div>
<?php footerAdmin($data); ?>