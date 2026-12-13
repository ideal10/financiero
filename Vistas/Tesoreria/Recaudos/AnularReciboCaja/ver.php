<?php headerAdmin($data); ?>
    <div v-if="objRecibo">
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label text-nowrap">No recibo:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Anterior">&lt;</button>
                    <input type="text" class="text-center" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Siguiente">&gt;</button>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha:</label>
                <input type="text" class="text-center" :value="objRecibo.date" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="objRecibo.fiscal_year" disabled>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Recaudo:</label>
                <input type="text" :value="objRecibo.type_label" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label text-nowrap">No liquidación:</label>
                <input type="text" class="text-center" :value="objRecibo.settlement" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label text-nowrap">Recaudado en:</label>
                <input type="text" class="text-center" :value="objRecibo.mode == 'banco' ? 'Banco' : 'Caja'" disabled>
            </div>
        </div>
        <div v-if="objRecibo.mode == 'banco'" class="d-flex">
            <div class="form-control">
                <label class="form-label">Cuenta bancaria:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1" :value="objRecibo.bank_account_label" :title="'Cuenta contable ' + objRecibo.bank_account" disabled>
                    <input type="text" :value="objRecibo.bank_name" :title="objRecibo.bank_name" disabled>
                </div>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto:</label>
                <input type="text" :value="objRecibo.concept" :title="objRecibo.concept" disabled>
            </div>
        </div>
        <div class="d-flex flex-wrap">
            <div class="form-control w-50">
                <label class="form-label">Contribuyente:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1" :value="objRecibo.third_party" title="Documento" disabled>
                    <input type="text" :value="objRecibo.third_party_name" :title="objRecibo.third_party_name" disabled>
                </div>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor:</label>
                <input type="text" class="text-right fw-bold" :value="objRecibo.value !== '' ? '$' + $formatNumber(objRecibo.value) : ''" disabled>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Estado:</label>
                <div class="d-flex align-items-center" style="height: 1.8rem;">
                    <span class="badge" :class="objRecibo.status == 'ACTIVO' ? 'badge-success' : 'badge-danger'">{{ objRecibo.status }}</span>
                </div>
            </div>
        </div>
        <h2 class="titulos m-0 mt-2">Detalle recibo de caja</h2>
        <div class="table-responsive" style="height: auto">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th class="text-nowrap" style="width: 10%;">Código</th>
                        <th>Ingreso</th>
                        <th class="text-nowrap" style="width: 20%;">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in objRecibo.lines" :key="index">
                        <td class="text-center">{{ linea.code }}</td>
                        <td>{{ linea.name }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                    </tr>
                    <tr v-if="!objRecibo.lines.length">
                        <td colspan="3" class="text-center">Sin registros.</td>
                    </tr>
                    <tr class="fw-bold bg-gray">
                        <td colspan="2" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objRecibo.total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Son:</label>
                <input type="text" :value="strLetras" :title="strLetras" disabled>
            </div>
        </div>
    </div>
    <p v-else-if="strError" class="text-danger fw-bold">{{ strError }}</p>
<?php footerAdmin($data); ?>
