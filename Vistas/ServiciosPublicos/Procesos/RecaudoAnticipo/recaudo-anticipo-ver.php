<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-50">
            <label class="form-label m-0" for="">Consecutivo <span class="text-danger fw-bolder">*</span></label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text" v-model="intCodigo" class="text-center" disabled>
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div> 
        </div> 

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Fecha de recaudo<span class="text-danger fw-bolder">*</span></label>
            <input type="date" class="text-center" v-model="txtFechaRecaudo" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha_recaudo" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Código de usuario<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="text-center" v-model="txtCodigoUsuario" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo_usuario" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Nombre tercero</label>
            <input type="text" v-model="txtNombreTercero" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre_tercero" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Dirección</label>
            <input type="text" v-model="txtDireccion" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.direccion" :key="index">{{data}}</li></ul>
        </div> 
    </div>

    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label m-0" for="">Tarifa mensual <span class="text-danger fw-bolder">*</span></label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" :value="$formatNumber(floatTarifaMensual)" readonly>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tarifa_mensual" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Meses abonados <span class="text-danger fw-bolder">*</span></label>
            <input type="number" class="text-center" v-model="intMesesAbonar" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.meses_abonar" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Valor total abonado <span class="text-danger fw-bolder">*</span></label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" :value="$formatNumber(totalAbonar)" readonly>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.total_abono" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Abono facturado <span class="text-danger fw-bolder">*</span></label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" :value="$formatNumber(floatAnticipoFacturado)" readonly>
            </div>
        </div>
    </div>

    <div class="d-flex w-50">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Medio de pago <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectMedioPago" disabled>
                <option value="">Seleccione</option>
                <option value="caja">Caja</option>
                <option value="banco">Banco</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.medio_pago" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Banco <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectBanco" disabled>
                <option value="">Seleccione</option>
                <option v-for="item in arrBancos" :value="item.cuenta_contable">{{ item.nombre_banco }} - {{ item.cuenta_bancaria }} - {{ item.tipo_cuenta }}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.banco" :key="index">{{data}}</li></ul>
        </div>
    </div>

    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label m-0" for="">Motivo <span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="motivo">
        </div>
    </div>

    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label m-0" for="">Descripción </label>
            <input type="text" v-model="txtDescripcion">
        </div>
    </div>
</div>
<?php footerAdmin($data);?>