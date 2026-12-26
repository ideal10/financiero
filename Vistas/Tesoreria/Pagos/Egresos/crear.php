<?php headerAdmin($data); ?>
<?php require __DIR__.'/_modales.php'; ?>
    <div class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <h2 class="titulos m-0">Orden de pago</h2>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="strFecha">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Orden de pago<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" class="text-center colordobleclik" title="Doble clic para buscar la orden de pago" v-model="strOrden" @change="elegirOrden(strOrden)" @dblclick="abrirOrdenes()" autocomplete="off">
        </div>
        <div class="form-control w-10">
            <label class="form-label">Vigencia:</label>
            <input type="text" class="text-center" :value="objOrden ? objOrden.fiscal_year : ''" disabled>
        </div>
        <div class="form-control w-60">
            <label class="form-label">Beneficiario:</label>
            <input type="text" :value="objOrden ? objOrden.third_party + ' - ' + objOrden.third_party_name : ''" disabled>
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-50">
            <label class="form-label">Cuenta bancaria del beneficiario:</label>
            <input type="text" :value="objOrden ? objOrden.third_party_account : ''" disabled>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Valor orden:</label>
            <input type="text" class="text-right" :value="objOrden ? '$' + $formatNumber(objOrden.order_value) : ''" disabled>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Retenciones:</label>
            <input type="text" class="text-right" :value="objOrden ? '$' + $formatNumber(objOrden.withholdings_value) : ''" disabled>
        </div>
        <div class="form-control w-20">
            <label class="form-label">Valor a pagar:</label>
            <input type="text" class="text-right fw-bold" :value="objOrden ? '$' + $formatNumber(objOrden.net_value) : ''" disabled>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Concepto<span class="text-danger fw-bolder">*</span>:</label>
            <textarea class="form-textarea" rows="2" maxlength="300" v-model="strConcepto"></textarea>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Forma de pago</h2>
    <div class="d-flex flex-wrap">
        <div class="form-control w-20">
            <label class="form-label">Pago<span class="text-danger fw-bolder">*</span>:</label>
            <select v-if="!objOrden || !objOrden.paid_through_medium" v-model="strTipoPago" @change="cambiarTipoPago()">
                <option value="">Seleccione</option>
                <option value="cheque">Cheque</option>
                <option value="transferencia">Transferencia</option>
                <option value="caja">Efectivo</option>
            </select>
            <input v-else type="text" value="Medio de pago (sin situación de fondos)" disabled>
        </div>
        <template v-if="strTipoPago == 'cheque' || strTipoPago == 'transferencia'">
            <div class="form-control w-50">
                <label class="form-label">Cuenta bancaria<span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="w-35 me-1 text-center colordobleclik" title="Doble clic para buscar la cuenta bancaria" :value="objCuenta ? objCuenta.number : ''" @dblclick="abrirCuentas()" readonly>
                    <input type="text" :value="objCuenta ? objCuenta.holder_name + ' - ' + objCuenta.account + ' ' + objCuenta.account_name : ''" disabled>
                </div>
            </div>
            <div class="form-control w-20">
                <label class="form-label">{{ strTipoPago == 'cheque' ? 'Cheque' : 'Transferencia' }}<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-center" v-model="strDocumento" maxlength="30">
            </div>
        </template>
        <div v-if="strTipoPago == 'caja'" class="form-control w-50">
            <label class="form-label">Cuenta de caja:</label>
            <input type="text" :value="objCaja.account + ' - ' + objCaja.name" disabled>
        </div>
        <div v-if="strTipoPago == 'medio'" class="form-control w-50">
            <label class="form-label">Medio de pago<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="strMedio">
                <option value="">Seleccione</option>
                <option v-for="medio in arrMedios" :key="medio.id" :value="medio.id">{{ medio.id }} - {{ medio.name }} ({{ medio.account }})</option>
            </select>
        </div>
    </div>

    <template v-if="objOrden">
<?php require __DIR__.'/_orden.php'; ?>
    </template>
<?php footerAdmin($data); ?>
