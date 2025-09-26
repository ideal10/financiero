<?php headerAdmin($data);?>
<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex w-50">
    <div class="form-control">
        <label class="form-label" for="">Código:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label">Estado:</label>
        <span :class="[txtEstado == 'S' && txtCdp == 0  ? 'badge-success' : txtCdp != 0 && txtEstado != 'N' ? 'badge-primary' : 'badge-danger']"class="badge">{{ txtEstado == 'S' && txtCdp == 0 ? 'Activo'  : txtCdp != 0 && txtEstado != 'N' ? 'Aprobado' : 'Anulado'}}</span>
    </div>
    <div class="form-control">
        <label class="form-label">Fecha de solicitud<span class="text-danger fw-bolder">*</span>:</label>
        <input type="date" v-model="txtFecha">
    </div>
    <div class="form-control">
        <label class="form-label">Liquidación:</label>
        <input type="text" :value="selectLiquidacion" disabled>
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Objeto <span class="text-danger fw-bolder">*</span>:</label>
        <textarea v-model="objLiquidacion.descripcion" class="resize-vertical" rows="4"></textarea>
    </div>
</div>
<h2 class="titulos m-0">Detalles</h2>
<div class="table-responsive overflow-auto" style="height:40vh">
    <table class="table fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Rubro</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in objLiquidacion.detalle" :key="index">
                <td>{{data.codigo}}</td>
                <td>{{data.nombre}}</td>
                <td class="text-right">{{formatMoney(data.valor)}}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr class="bg-secondary">
                <td colspan="2" class="text-right fw-bold">Total</td>
                <td class="text-right fw-bold">{{formatMoney(txtTotal)}}</td>
            </tr>
        </tfoot>
    </table>
</div>
<?php footerAdmin($data); ?>
