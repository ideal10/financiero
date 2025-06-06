<?php headerAdmin($data); ?>
<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Tipo de movimiento<span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectTipoMovimiento" @change="getCodigo()">
                <option value="">Seleccione</option>
                <option value="1">Entrada</option>
                <option value="2">Salida</option>
            </select>
        </div>  
    </div>

    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label m-0" for="">Código<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="text-center" v-model="intCodigo" readonly>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Nombre<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtNombre" @change="getNombreRev()">
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Tipo de comprobante<span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectTipoComprobante" @change="getTipoComprobanteRev()">
                <option value="">Seleccione</option>
                <option v-for="tipoComprobante in arrTipoComprobantes" :value="tipoComprobante.codigo">{{ tipoComprobante.nombre }}</option>
            </select>
        </div>
    </div>

    <h2 class="titulos m-0">Movimiento de reversión</h2>

    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label m-0" for="">Código reversión<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="text-center" v-model="intCodigoRev" readonly>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Nombre reversión<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtNombreRev" readonly>
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Tipo de comprobante<span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectTipoComprobanteRev" disabled>
                <option value="">Seleccione</option>
                <option v-for="tipoComprobante in arrTipoComprobantesRev" :value="tipoComprobante.codigo">{{ tipoComprobante.nombre }}</option>
            </select>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>