<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-50">
            <label class="form-label m-0" for="">Fecha recaudo</label>
            <input type="date" class="text-center" v-model="fechaRecaudo">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha_recaudo" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control w-75">
            <label class="form-label m-0" for="">Número factura</label>
            <input type="number" class="text-center" v-model="numeroFactura" v-on:keyup.enter="getDataFactura" placeholder="Presiona enter para buscar el número de factura">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.numero_factura" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Código de usuario</label>
            <input type="text" v-model="codigoUsuario" readonly>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Valor a pagar</label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" v-model="valorPago" readonly>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.valor_pago" :key="index">{{data}}</li></ul>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Nombre</label>
            <input type="text" v-model="nombreUsuario" readonly>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Dirección</label>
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
                <option v-for="item in arrBancos" :value="item.cuenta_contable">{{ item.nombre_banco }} - {{ item.cuenta_bancaria }} - {{ item.tipo_cuenta }}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.banco" :key="index">{{data}}</li></ul>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Concepto de pago</label>
            <input type="text" v-model="conceptoPago">
        </div>
    </div>
</div>
<?php footerAdmin($data);?>