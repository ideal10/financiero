<?php headerAdmin($data);?>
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
        <span :class="[objLiquidacion.estado == 'S' && objLiquidacion.comprobante == 0  ? 'badge-success' :  objLiquidacion.comprobante != 0 ? 'badge-primary' : 'badge-danger']"class="badge">{{ objLiquidacion.estado == 'S' && objLiquidacion.comprobante == 0 ? 'Activo' :  objLiquidacion.comprobante!= 0 ? 'Pagado' :  objLiquidacion.estado == 'R' ? 'Reversado' : 'Anulado'}}</span>
    </div>
    <div class="form-control w-25">
        <label class="form-label">Fecha:</label>
        <input type="date" disabled :value="txtFecha">
    </div>
    <div class="form-control w-25">
        <label class="form-label">Liquidacion:</label>
        <input type="text"  :value="objLiquidacion.nomina" disabled >
    </div>
    <div class="form-control">
        <label class="form-label">Tercero:</label>
        <div class="d-flex">
            <input type="text" class="w-25" :value="objTercero.codigo" disabled>
            <input type="text" :value="objTercero.nombre" disabled>
        </div>
    </div>
</div>
<div class="form-control">
    <label class="form-label">Descripción:</label>
    <input type="text" :value="objLiquidacion.descripcion" disabled>
</div>
<?php footerAdmin($data); ?>
