<?php 
    headerAdmin($data);
    getModal("modalTerceros");
    getModal("modalLista");
?>
<input type="hidden" value = "<?=$data['tipo_liquidacion']?>" ref="tipoLiquidacion">
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="">Código:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text" style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control">  
        <label class="form-label">Fecha:</label>
        <input type="date" :value="strFecha" disabled>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li>
        </ul>
    </div>
    <div class="form-control">
        <label class="form-label">Tercero:</label>
        <div class="d-flex">
            <input type="text" disabled class="w-25" :value="objTercero.codigo" >
            <input type="text" :value="objTercero.nombre" disabled>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label">Medio de pago:</label>
        <select :value="selectMedioPago" disabled>
            <option value="CSF">CSF</option>
            <option value="SSF">SSF</option>
        </select>
    </div>
    <div class="form-control" v-if="txtRecaudoTransferencia > 0">
        <label class="form-label">Recaudo Transferencia:</label>
        <div class="d-flex">
            <input type="number" class="text-center" :value="txtRecaudoTransferencia" disabled>
            <button type="button" class="btn btn-primary" @click="view(txtRecaudoTransferencia,'transferencia'); mypop.focus();">Ver</button>
        </div>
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
    <textarea rows="3" :value="txtConcepto" disabled></textarea>
</div>

<h2 class="titulos mb-0">Detalle</h2>
<div class="table-responsive" style="height:40vh">
    <table class="table">
        <thead class="text-center">
            <tr>
                <th>Ingreso</th>
                <th>Seccion presupuestal</th>
                <th>Fuente</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tbody class="fw-normal ">
            <tr v-for="(data,index) in arrDetalle" :key="index">
                <td>{{data.ingreso.codigo+"-"+data.ingreso.nombre}}</td>
                <td>{{data.seccion.codigo+"-"+data.seccion.nombre}}</td>
                <td>{{data.fuente.codigo+"-"+data.fuente.nombre}}</td>
                <td class="text-right">{{$formatNumber(data.valor)}}</td>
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