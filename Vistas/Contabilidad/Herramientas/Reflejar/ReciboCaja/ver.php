<?php headerAdmin($data); ?>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label">No recibo:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="goTo(Number(intRecibo) - 1)" :style="{ visibility: hasPrevious ? 'visible' : 'hidden' }">&lt;</button>
                <input type="text" class="text-center" v-model="intRecibo" @change="goTo(intRecibo)">
                <button type="button" class="btn btn-primary" @click="goTo(Number(intRecibo) + 1)" :style="{ visibility: hasNext ? 'visible' : 'hidden' }">&gt;</button>
            </div>
        </div>
        <div class="form-control">
            <label class="form-label">Fecha:</label>
            <input type="text" class="text-center" :value="objRecibo ? formatDate(objRecibo.date) : ''" readonly>
        </div>
        <div class="form-control">
            <label class="form-label">Vigencia:</label>
            <input type="text" class="text-center" :value="objRecibo?.fiscal_year" readonly>
        </div>
        <div class="form-control">
            <label class="form-label">Estado:</label>
            <span v-if="objRecibo" class="badge" :class="objRecibo.status_label == 'ACTIVO' ? 'badge-success' : 'badge-danger'">{{ objRecibo.status_label }}</span>
        </div>
    </div>
    <template v-if="objRecibo">
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Recaudo:</label>
                <input type="text" :value="objRecibo.collection_type_label" readonly>
            </div>
            <div v-if="objRecibo.collection_type == '1'" class="form-control">
                <label class="form-label">Tipo predial:</label>
                <input type="text" :value="objRecibo.property_tax_kind_label" readonly>
            </div>
            <div class="form-control">
                <label class="form-label">{{ objRecibo.collection_type == '1' ? objRecibo.settlement_label : 'No Liquidación' }}:</label>
                <input type="text" class="text-center" :value="objRecibo.settlement" readonly>
            </div>
            <div class="form-control">
                <label class="form-label">Recaudado en:</label>
                <input type="text" :value="objRecibo.uses_bridge ? 'Cuenta puente' : (objRecibo.mode == 'banco' ? 'Banco' : 'Caja')" readonly>
            </div>
        </div>
        <div v-if="objRecibo.uses_bridge || objRecibo.mode == 'banco'" class="d-flex">
            <div v-if="objRecibo.uses_bridge" class="form-control">
                <label class="form-label">Cuenta puente:</label>
                <input type="text" :value="objRecibo.bridge_account" readonly>
            </div>
            <template v-else>
                <div class="form-control">
                    <label class="form-label">Cuenta bancaria:</label>
                    <input type="text" :value="objRecibo.is_bank_listed ? objRecibo.bank_number + ' - Cuenta ' + objRecibo.bank_type : 'Seleccione....'" readonly>
                </div>
                <div class="form-control">
                    <label class="form-label">Banco:</label>
                    <input type="text" :value="objRecibo.bank_name" readonly>
                </div>
            </template>
        </div>
        <div class="d-flex">
            <div class="form-control w-25">
                <label class="form-label">Documento:</label>
                <input type="text" :value="objRecibo.third_party" readonly>
            </div>
            <div class="form-control">
                <label class="form-label">Contribuyente:</label>
                <input type="text" :value="objRecibo.third_party_name" readonly>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor:</label>
                <input type="text" class="text-right" :value="objRecibo.collected_value" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto:</label>
                <input type="text" :value="objRecibo.concept" readonly>
            </div>
        </div>
        <div v-if="objRecibo.note" class="d-flex">
            <div class="form-control">
                <label class="form-label">Nota para revelaciones:</label>
                <textarea class="resize-vertical" rows="2" :value="objRecibo.note" readonly></textarea>
            </div>
        </div>

        <h2 class="titulos m-0">Detalle recibo de caja</h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Código</th>
                        <th>Ingreso</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in objRecibo.lines" :key="index">
                        <td class="text-center">{{ linea.code }}</td>
                        <td>{{ linea.name }}</td>
                        <td class="text-right">{{ formatMoney(linea.value) }}</td>
                    </tr>
                    <tr class="fw-bold">
                        <td colspan="2" class="text-right">Total:</td>
                        <td class="text-right">{{ formatMoney(objRecibo.total) }}</td>
                    </tr>
                    <tr>
                        <td>Son:</td>
                        <td colspan="2">{{ strLetras }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </template>
    <p v-else-if="strError" class="text-danger fw-bold">{{ strError }}</p>
<?php footerAdmin($data); ?>
