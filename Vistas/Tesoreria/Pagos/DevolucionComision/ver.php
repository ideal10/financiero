<?php headerAdmin($data); ?>
    <div v-if="objDevolucion">
        <h2 class="titulos m-0">Devolución</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Consecutivo:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Devolución anterior">&lt;</button>
                    <input type="text" class="text-center" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Devolución siguiente">&gt;</button>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha:</label>
                <input type="text" class="text-center" :value="fechaCorta(objDevolucion.date)" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Estado:</label>
                <div class="d-flex align-items-center" style="height: 1.8rem;">
                    <span class="badge" :class="estado(objDevolucion.status).clase">{{ objDevolucion.status_label }}</span>
                </div>
            </div>
            <div class="form-control w-30">
                <label class="form-label">Banco:</label>
                <div class="d-flex">
                    <input type="text" class="w-40 me-1 text-center" :value="objDevolucion.bank_account_number" readonly>
                    <input type="text" :value="objDevolucion.bank_name" :title="objDevolucion.bank_name" readonly>
                </div>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor devolución:</label>
                <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(objDevolucion.value)" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Detalle:</label>
                <textarea class="form-textarea" rows="2" :value="objDevolucion.detail" readonly></textarea>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Obligación</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Obligación:</label>
                <input type="text" class="text-center" :value="objDevolucion.obligation" readonly>
            </div>
            <div class="form-control w-60">
                <label class="form-label">Beneficiario:</label>
                <input type="text" :value="objDevolucion.third_party + ' - ' + objDevolucion.third_party_name" readonly>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor obligación:</label>
                <input type="text" class="text-right" :value="'$' + $formatNumber(objDevolucion.obligation_value)" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Objeto obligación:</label>
                <textarea class="form-textarea" rows="2" :value="objDevolucion.purpose" readonly></textarea>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Discriminación contable</h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th class="text-nowrap" style="width: 1%;">Cuenta</th>
                        <th>Nombre</th>
                        <th>Detalle</th>
                        <th class="text-nowrap" style="width: 1%;">Débito</th>
                        <th class="text-nowrap" style="width: 1%;">Crédito</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in objDevolucion.accounting_entries" :key="index">
                        <td class="text-center">{{ linea.account }}</td>
                        <td>{{ linea.name }}</td>
                        <td>{{ linea.detail }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.debit) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.credit) }}</td>
                    </tr>
                    <tr v-if="!objDevolucion.accounting_entries.length">
                        <td colspan="5" class="text-center">La devolución no tiene comprobante contable.</td>
                    </tr>
                    <tr v-else class="fw-bold bg-gray">
                        <td colspan="3" class="text-right">Totales:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objDevolucion.debit_total) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objDevolucion.credit_total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
<?php footerAdmin($data); ?>
