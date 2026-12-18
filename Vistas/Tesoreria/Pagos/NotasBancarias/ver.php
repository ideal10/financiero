<?php headerAdmin($data); ?>
    <div v-if="objNota">
        <h2 class="titulos m-0">Nota bancaria</h2>
        <div class="d-flex align-items-end">
            <div class="form-control w-15">
                <label class="form-label">N° nota:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" style="flex: 0 0 auto;" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Nota anterior">&lt;</button>
                    <input type="text" class="text-center" style="min-width: 0;" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                    <button type="button" class="btn btn-primary" style="flex: 0 0 auto;" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Nota siguiente">&gt;</button>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha:</label>
                <input type="text" class="text-center" :value="fechaCorta(objNota.date)" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Tipo de movimiento:</label>
                <input type="text" class="text-center" :value="objNota.movement_type" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Estado:</label>
                <input type="text" class="text-center fw-bold" :class="objNota.status == 'S' ? 'text-success' : 'text-danger'" :value="objNota.status_label" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Valor total:</label>
                <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(objNota.total)" readonly>
            </div>
            <div v-if="isCambiable" class="form-control justify-end" style="flex: 0 0 auto; width: auto;">
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" @click="editar(objNota.number)">Editar</button>
                    <button type="button" class="btn btn-danger" @click="anular(objNota.number)">Anular</button>
                </div>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto:</label>
                <textarea class="form-textarea" rows="2" :value="objNota.concept" readonly></textarea>
            </div>
        </div>
        <div v-if="objNota.annulment && objNota.status != 'S'" class="d-flex">
            <div class="form-control">
                <label class="form-label">Anulación:</label>
                <input type="text" :value="fechaCorta(objNota.annulment.date) + ' - ' + objNota.annulment.user + ': ' + objNota.annulment.reason" readonly>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Detalle</h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th style="width: 1%;">Item</th>
                        <th>Centro de costo</th>
                        <th>Doc. banco</th>
                        <th>Cuenta bancaria</th>
                        <th>Gasto bancario</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in objNota.lines" :key="index">
                        <td class="text-center">{{ index + 1 }}</td>
                        <td>{{ linea.cost_center }} - {{ linea.cost_center_name }}</td>
                        <td>{{ linea.document }}</td>
                        <td>{{ linea.bank_account }} - {{ linea.bank_name }}</td>
                        <td>{{ linea.charge_type }} - {{ linea.charge }} - {{ linea.charge_name }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="5" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objNota.total) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <h2 class="titulos m-0 mt-2">Comprobante contable</h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Cuenta</th>
                        <th>Tercero</th>
                        <th>CC</th>
                        <th>Detalle</th>
                        <th>Débito</th>
                        <th>Crédito</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(asiento, index) in objNota.entries" :key="index">
                        <td>{{ asiento.account }} - {{ asiento.name }}</td>
                        <td class="text-center">{{ asiento.third_party }}</td>
                        <td class="text-center">{{ asiento.cost_center }}</td>
                        <td>{{ asiento.detail }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(asiento.debit) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(asiento.credit) }}</td>
                    </tr>
                    <tr v-if="!objNota.entries.length">
                        <td colspan="6" class="text-center">La nota no tiene comprobante contable.</td>
                    </tr>
                </tbody>
                <tfoot v-if="objNota.entries.length">
                    <tr class="fw-bold">
                        <td colspan="4" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objNota.debit_total) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objNota.credit_total) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
<?php footerAdmin($data); ?>
