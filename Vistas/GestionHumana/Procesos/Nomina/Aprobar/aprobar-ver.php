<?php headerAdmin($data);?>
<div class="d-flex w-50">
    <div class="form-control">
        <label class="form-label" for="">Código:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control" v-if="objLiquidacion.estado == 'R'">
        <label class="form-label">Tipo de movimiento:</label>
        <select v-model="selectMovimiento">
            <option value="201">Documento creado</option>
            <option value="401">Documento reversado</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Estado:</label>
        <span :class="[objLiquidacion.estado == 'S' && objLiquidacion.comprobante == 0  ? 'badge-success' :  objLiquidacion.comprobante != 0 ? 'badge-primary' : 'badge-danger']"class="badge">{{ objLiquidacion.estado == 'S' && objLiquidacion.comprobante == 0 ? 'Activo' :  objLiquidacion.comprobante!= 0 ? 'Pagado' :  objLiquidacion.estado == 'R' ? 'Reversado' : 'Anulado'}}</span>
    </div>
</div>
<div v-if="selectMovimiento == '201'">
    <h2 class="titulos m-0">Visualizar liquidación aprobada</h2>
    <div class="d-flex">
        <div class="form-control w-50">
            <label class="form-label">Fecha:</label>
            <input type="date" v-model="txtFecha" disabled>
        </div>
        <div class="form-control w-50">
            <label class="form-label">Liquidaciones:</label>
            <input type="number" disabled v-model="objLiquidacion.nomina">
        </div>
        <div class="form-control">
            <label class="form-label">Solicitud CDP</label>
            <div class="d-flex">
                <input disabled type="number" class="w-25 text-center" v-model="objLiquidacion.solicitud">
                <input disabled type="text" class="text-right" v-model="objLiquidacion.format_solicitud">
            </div>
        </div>
        <div class="form-control">
            <label class="form-label">CDP</label>
            <div class="d-flex">
                <input disabled type="number" class="w-25 text-center" v-model="objLiquidacion.cdp">
                <input disabled type="text" class="text-right" v-model="objLiquidacion.format_cdp">
            </div>
        </div>
        <div class="form-control">
            <label class="form-label">RP</label>
            <div class="d-flex">
                <input disabled type="number" class="w-25 text-center" v-model="objLiquidacion.rp">
                <input disabled type="text" class="text-right" v-model="objLiquidacion.format_rp">
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Descripción:</label>
            <input type="text" v-model="objLiquidacion.descripcion" disabled>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Tercero:</label>
            <div class="d-flex">
                <input type="text" class="w-25" disabled v-model="objTercero.codigo">
                <input type="text" v-model="objTercero.nombre" disabled>
            </div>
        </div>
    </div>
</div>
<div v-else>
    <h2 class="titulos m-0">Aprobación de liquidación reversado</h2>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Fecha:</label>
            <input type="date" v-model="objLiquidacion.reversado.fecha" disabled>
        </div>
        <div class="form-control pb-3">
            <label class="form-label">Liquidaciones:</label>
            <input type="text" v-model="objLiquidacion.reversado.id_nom" disabled>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Descripción:</label>
            <textarea rows="3" v-model="objLiquidacion.reversado.descripcion" disabled></textarea>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
