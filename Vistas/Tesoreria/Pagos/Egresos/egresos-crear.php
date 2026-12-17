<?php
    headerAdmin($data);
    getModal("Tesoreria/modalOrdenesPago", $data);
    getModal("Tesoreria/modalCuentasBancariasEgreso", $data);
    getModal("Tesoreria/modalCuentasCaja", $data);
    getModal("Tesoreria/modalMediosPago", $data);
?>
<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label">Obligación <span class="text-danger fw-bolder">*</span>:</label>
            <input
                type="text"
                class="bg-warning cursor-pointer"
                placeholder="Doble clic o digite N°"
                v-model="objForm.id_orden"
                @dblclick="abrirModalOrdenes()"
                @change="buscarOrden()"
                @keyup.enter="buscarOrden()"
            >
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.id_orden" :key="index">{{data}}</li>
            </ul>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Fecha egreso <span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="objForm.fecha">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li>
            </ul>
        </div>

        <template v-if="!esSsf">
            <div class="form-control w-25">
                <label class="form-label">Forma de pago <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objForm.forma_pago" @change="onChangeFormaPago()">
                    <option value="">Seleccione ...</option>
                    <option value="cheque">Cheque</option>
                    <option value="transferencia">Transferencia</option>
                    <option value="caja">Efectivo</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.forma_pago" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control w-25" v-if="objForm.forma_pago == 'cheque'">
                <label class="form-label">N° Cheque:</label>
                <input type="text" v-model="objForm.numero_cheque">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.numero_cheque" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control w-25" v-if="objForm.forma_pago == 'transferencia'">
                <label class="form-label">N° Transferencia:</label>
                <input type="text" v-model="objForm.numero_transferencia">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.numero_transferencia" :key="index">{{data}}</li>
                </ul>
            </div>
        </template>

        <template v-else>
            <div class="form-control w-50">
                <label class="form-label">Medio de pago (SSF) <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input
                        type="text"
                        class="bg-warning cursor-pointer w-25"
                        placeholder="Doble clic"
                        :value="objForm.medio_pago_ssf.id"
                        @dblclick="abrirModalMediosPago()"
                        readonly
                    >
                    <input type="text" :value="objForm.medio_pago_ssf.nombre" disabled>
                    <input type="text" class="w-25" :value="objForm.medio_pago_ssf.cuenta" disabled>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.medio_pago_ssf" :key="index">{{data}}</li>
                </ul>
            </div>
        </template>
    </div>

    <div class="form-control" v-if="!esSsf && (objForm.forma_pago == 'cheque' || objForm.forma_pago == 'transferencia')">
        <label class="form-label">Cuenta bancaria <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input
                type="text"
                class="bg-warning cursor-pointer w-25"
                placeholder="Doble clic para buscar cuenta"
                :value="objForm.banco.cuenta_banco"
                @dblclick="abrirModalBancos()"
                readonly
            >
            <input type="text" :value="objForm.banco.nombre" disabled>
            <input type="text" class="w-25" :value="objForm.banco.cuenta" disabled>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.cuenta_banco" :key="index">{{data}}</li>
        </ul>
    </div>

    <div class="form-control" v-if="!esSsf && objForm.forma_pago == 'caja'">
        <label class="form-label">Cuenta caja <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input
                type="text"
                class="bg-warning cursor-pointer w-25"
                placeholder="Doble clic para buscar caja"
                :value="objForm.banco.cuenta"
                @dblclick="abrirModalCajas()"
                readonly
            >
            <input type="text" :value="objForm.banco.nombre" disabled>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.cuenta_banco" :key="index">{{data}}</li>
        </ul>
    </div>

    <div class="form-control">
        <label class="form-label">Concepto <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="objForm.concepto">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.concepto" :key="index">{{data}}</li>
        </ul>
    </div>
</div>

<?php require __DIR__ . '/_obligacion-detalle.php'; ?>

<?php footerAdmin($data); ?>
