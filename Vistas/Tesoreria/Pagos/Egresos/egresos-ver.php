<?php
    headerAdmin($data);
    getModal("Tesoreria/modalCuentasBancariasEgreso", $data);
    getModal("Tesoreria/modalCuentasCaja", $data);
    getModal("Tesoreria/modalMediosPago", $data);
?>
<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')">&lt;</button>
                <input type="text" style="text-align:center;" v-model="objForm.consecutivo" @change="nextItem()">
                <button type="button" class="btn btn-primary" @click="nextItem('next')">&gt;</button>
            </div>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Obligación:</label>
            <input type="text" class="text-right" :value="objForm.id_orden" disabled>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.id_orden" :key="index">{{data}}</li>
            </ul>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Fecha egreso <span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="objForm.fecha" :disabled="!puedeEditar">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li>
            </ul>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Estado:</label>
            <span
                class="badge"
                :class="[objForm.estado == 'S' ? 'badge-success' : objForm.estado == 'P' ? 'badge-primary' : 'badge-danger']"
            >
                {{ objForm.estado == 'S' ? 'Activo' : objForm.estado == 'N' ? 'Anulado' : objForm.estado == 'P' ? 'Pagado' : 'Reversado' }}
            </span>
        </div>
    </div>

    <div class="d-flex">
        <template v-if="!esSsf">
            <div class="form-control w-25">
                <label class="form-label">Forma de pago <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objForm.forma_pago" :disabled="!puedeEditar" @change="onChangeFormaPago()">
                    <option value="">Seleccione ...</option>
                    <option value="cheque">Cheque</option>
                    <option value="transferencia">Transferencia</option>
                    <option value="caja">Efectivo</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.forma_pago" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control w-50" v-if="objForm.forma_pago == 'cheque' || objForm.forma_pago == 'transferencia'">
                <label class="form-label">Cuenta bancaria <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input
                        type="text"
                        class="w-25"
                        :class="puedeEditar ? 'bg-warning cursor-pointer' : ''"
                        :value="objForm.banco.cuenta_banco"
                        :disabled="!puedeEditar"
                        @dblclick="if(puedeEditar){ abrirModalBancos(); }"
                        readonly
                    >
                    <input type="text" :value="objForm.banco.nombre" disabled>
                    <input type="text" class="w-25" :value="objForm.banco.cuenta" disabled>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.cuenta_banco" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control w-50" v-if="objForm.forma_pago == 'caja'">
                <label class="form-label">Cuenta caja <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input
                        type="text"
                        class="w-25"
                        :class="puedeEditar ? 'bg-warning cursor-pointer' : ''"
                        placeholder="Doble clic para buscar caja"
                        :value="objForm.banco.cuenta"
                        :disabled="!puedeEditar"
                        @dblclick="if(puedeEditar){ abrirModalCajas(); }"
                        readonly
                    >
                    <input type="text" :value="objForm.banco.nombre" disabled>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.cuenta_banco" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control w-25" v-if="objForm.forma_pago == 'cheque'">
                <label class="form-label">N° Cheque:</label>
                <input type="text" v-model="objForm.numero_cheque" :disabled="!puedeEditar">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.numero_cheque" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control w-25" v-if="objForm.forma_pago == 'transferencia'">
                <label class="form-label">N° Transferencia:</label>
                <input type="text" v-model="objForm.numero_transferencia" :disabled="!puedeEditar">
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
                        class="w-25"
                        :class="puedeEditar ? 'bg-warning cursor-pointer' : ''"
                        :value="objForm.medio_pago_ssf.id"
                        :disabled="!puedeEditar"
                        @dblclick="if(puedeEditar){ abrirModalMediosPago(); }"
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

    <div class="form-control">
        <label class="form-label">Concepto <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="objForm.concepto" :disabled="!puedeEditar">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.concepto" :key="index">{{data}}</li>
        </ul>
    </div>
</div>

<?php require __DIR__ . '/_obligacion-detalle.php'; ?>

<?php footerAdmin($data); ?>
