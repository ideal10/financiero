<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-50">
            <label class="form-label m-0" for="">Fecha recaudo <span class="text-danger fw-bolder">*</span></label>
            <input type="date" class="text-center" v-model="fechaRecaudo">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control w-75">
            <label class="form-label m-0" for="">Número factura <span class="text-danger fw-bolder">*</span></label>
            <input type="number" class="text-center" v-model="numeroFactura" v-on:keyup.enter="getDataFactura" placeholder="Presiona enter para buscar el número de factura">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.numero_factura" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Código de usuario <span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="codigoUsuario" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo_usuario" :key="index">{{data}}</li></ul>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.cliente_id" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Valor a pagar <span class="text-danger fw-bolder">*</span></label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" :value="$formatNumber(valorPago)" readonly>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.valor_pago" :key="index">{{data}}</li></ul>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control w-50">
            <label class="form-label m-0" for="">Documento <span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="documentoTercero" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.documento" :key="index">{{data}}</li></ul>
        </div>
        
        <div class="form-control">
            <label class="form-label m-0" for="">Nombre <span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="nombreTercero" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Dirección <span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="direccionUsuario" readonly>
        </div>
    </div>
    
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Medio de pago <span class="text-danger fw-bolder">*</span></label>
            <select v-model="medioPago">
                <option value="">Seleccione</option>
                <option value="caja">Caja</option>
                <option value="banco">Banco</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.medio_pago" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Banco <span class="text-danger fw-bolder">*</span></label>
            <select v-model="banco" :disabled="medioPago != 'banco'">
                <option value="">Seleccione</option>
                <option v-for="item in arrBancos" :value="item.concepto">{{ item.nombre_banco }} - {{ item.cuenta_bancaria }} - {{ item.tipo_cuenta }}</option>
            </select>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Concepto de pago <span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="conceptoPago">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.concepto" :key="index">{{data}}</li></ul>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>