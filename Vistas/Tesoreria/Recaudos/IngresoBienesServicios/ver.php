<?php headerAdmin($data); ?>
    <div v-if="objRecibo">
        <div class="d-flex">
            <div class="form-control w-15">
                <label class="form-label text-nowrap">No recibo:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Recibo anterior">&lt;</button>
                    <input type="text" class="text-center" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Recibo siguiente">&gt;</button>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha:</label>
                <input type="text" class="text-center" :value="objRecibo.date" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="objRecibo.fiscal_year" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label text-nowrap">Recaudado en:</label>
                <input type="text" class="text-center" :value="objRecibo.mode == 'banco' ? 'Banco' : 'Caja'" readonly>
            </div>
            <div class="form-control">
                <label class="form-label">Estado:</label>
                <div class="d-flex align-items-center" style="height: 1.8rem;">
                    <span v-if="objRecibo.status == 'S' || objRecibo.status == 'N'" class="badge" :class="objRecibo.status == 'S' ? 'badge-success' : 'badge-danger'">{{ objRecibo.status == 'S' ? 'Activo' : 'Anulado' }}</span>
                </div>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-50">
                <label class="form-label text-nowrap">No liquidación:</label>
                <div class="d-flex">
                    <input type="text" class="w-25 me-1 text-center" :value="objRecibo.settlement" readonly>
                    <input type="text" :value="objRecibo.settlement_concept" :title="objRecibo.settlement_concept" readonly>
                </div>
            </div>
            <div v-if="objRecibo.mode == 'banco'" class="form-control w-50">
                <label class="form-label text-nowrap">Cuenta bancaria:</label>
                <div class="d-flex">
                    <input type="text" class="w-25 me-1 text-center" :value="objRecibo.bank_account" title="Cuenta contable" readonly>
                    <input type="text" :value="objRecibo.bank_account_label" :title="objRecibo.bank_account_label" readonly>
                </div>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-50">
                <label class="form-label">Contribuyente:</label>
                <div class="d-flex">
                    <input type="text" class="w-25 me-1 text-center" :value="objRecibo.third_party" readonly>
                    <input type="text" :value="objRecibo.third_party_name" :title="objRecibo.third_party_name" readonly>
                </div>
            </div>
            <div class="form-control w-50">
                <label class="form-label">Concepto:</label>
                <input type="text" :value="objRecibo.concept" :title="objRecibo.concept" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-25">
                <label class="form-label">Valor:</label>
                <input type="text" class="text-right" :value="'$' + $formatNumber(objRecibo.value)" readonly>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Retenciones:</label>
                <input type="text" class="text-right" :value="'$' + $formatNumber(objRecibo.withheld)" readonly>
            </div>
            <div class="form-control w-25">
                <label class="form-label">IVA:</label>
                <input type="text" class="text-right" :value="'$' + $formatNumber(objRecibo.vat_total)" readonly>
            </div>
            <div class="form-control w-25">
                <label class="form-label text-nowrap">Neto a pagar:</label>
                <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(objRecibo.net_value)" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Son:</label>
                <input type="text" :value="strLetras" :title="strLetras" readonly>
            </div>
        </div>
        <div class="nav-tabs p-1 mt-2">
            <div class="nav-item" :class="{ active: strTab == 'orden' }" @click="strTab = 'orden'">Orden de pago ({{ objRecibo.lines.length }})</div>
            <div class="nav-item" :class="{ active: strTab == 'retenciones' }" @click="strTab = 'retenciones'">Retenciones ({{ objRecibo.withholdings.length }})</div>
            <div class="nav-item" :class="{ active: strTab == 'iva' }" @click="strTab = 'iva'">IVA ({{ objRecibo.vat.length }})</div>
        </div>
        <div v-for="(tabla, clave) in { orden: objRecibo.lines, retenciones: objRecibo.withholdings, iva: objRecibo.vat }" :key="clave" v-show="strTab == clave" class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th class="text-nowrap" style="width: 1%;">Código</th>
                        <th>Nombre</th>
                        <th v-if="clave != 'orden'" class="text-nowrap" style="width: 1%;">Porcentaje</th>
                        <th class="text-nowrap" style="width: 1%;">Centro de costo</th>
                        <th class="text-nowrap" style="width: 1%;">Fuente</th>
                        <th class="text-nowrap" style="width: 1%;">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in tabla" :key="index">
                        <td class="text-center">{{ linea.code }}</td>
                        <td>{{ linea.name }}</td>
                        <td v-if="clave != 'orden'" class="text-center text-nowrap">{{ linea.percentage }}%</td>
                        <td class="text-center">{{ linea.cost_center }}</td>
                        <td class="text-center text-nowrap">{{ linea.source }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                    </tr>
                    <tr v-if="!tabla.length">
                        <td :colspan="clave != 'orden' ? 6 : 5" class="text-center">Sin registros.</td>
                    </tr>
                    <tr v-else class="fw-bold bg-gray">
                        <td :colspan="clave != 'orden' ? 5 : 4" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(tabla.reduce((total, linea) => total + Number(linea.value), 0)) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <p v-else-if="strError" class="text-danger fw-bold">{{ strError }}</p>
<?php footerAdmin($data); ?>
