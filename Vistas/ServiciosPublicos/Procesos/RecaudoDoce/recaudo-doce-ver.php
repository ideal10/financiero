<?php headerAdmin($data); ?>

<div class="d-flex">
    <div class="form-control w-50">
        <label class="form-label m-0" for="">Consecutivo <span class="text-danger fw-bolder">*</span></label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text" v-model="intCodigo" class="text-center" readonly>
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div> 
    </div> 

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Fecha recaudo <span class="text-danger fw-bolder">*</span></label>
        <input type="date" class="text-center" v-model="fechaRecaudo" readonly>
    </div>

    <div class="form-control w-75">
        <label class="form-label m-0" for="">Número factura <span class="text-danger fw-bolder">*</span></label>
        <input type="number" class="text-center" v-model="numeroFactura" placeholder="Presiona enter para buscar el número de factura" readonly>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Código de usuario <span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="codigoUsuario" readonly>
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Valor a pagar <span class="text-danger fw-bolder">*</span></label>
        <div class="form-number number-primary">
            <span></span>
            <input type="text" class="text-right" :value="formatNumber(valorPago)" readonly>
        </div>
    </div>
</div>

<div class="d-flex">
    <div class="form-control w-50">
        <label class="form-label m-0" for="">Documento <span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="documentoTercero" readonly>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Nombre <span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="nombreTercero" readonly>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Dirección <span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="direccionUsuario" readonly>
    </div>
</div>

<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label m-0" for="">Medio de pago <span class="text-danger fw-bolder">*</span></label>
        <select v-model="medioPago" readonly>
            <option value="">Seleccione</option>
            <option value="caja">Caja</option>
            <option value="banco">Banco</option>
        </select>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Banco <span class="text-danger fw-bolder">*</span></label>
        <select v-model="banco" :disabled="medioPago != 'banco'" readonly>
            <option value="">Seleccione</option>
            <option v-for="item in arrBancos" :value="item.cuenta_contable
">{{ item.nombre_banco }} - {{ item.cuenta_bancaria }} - {{ item.tipo_cuenta }}</option>
        </select>
    </div>
</div>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="">Concepto de pago <span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="conceptoPago" readonly>
    </div>
</div>
<?php footerAdmin($data); ?>