<?php headerAdmin($data); ?>
    <div v-if="objRecibo">
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">No recibo:</label>
                <input type="text" class="text-center" :value="objRecibo.number" readonly>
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
                <label class="form-label">Recaudo:</label>
                <input type="text" value="Bienes y Servicios" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Recaudado en:</label>
                <input type="text" class="text-center" :value="objRecibo.mode == 'banco' ? 'Banco' : 'Caja'" readonly>
            </div>
            <div class="form-control w-25">
                <label class="form-label">No liquidación:</label>
                <input type="text" :value="objRecibo.settlement ? objRecibo.settlement + ' - ' + objRecibo.settlement_concept : ''" readonly>
            </div>
        </div>
        <div v-if="objRecibo.mode == 'banco'" class="d-flex flex-wrap">
            <div class="form-control w-50">
                <label class="form-label">Cuenta:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1" :value="objRecibo.bank_account" readonly>
                    <input type="text" :value="objRecibo.bank_account_number" readonly>
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap">
            <div class="form-control w-50">
                <label class="form-label">Contribuyente:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1" :value="objRecibo.third_party" readonly>
                    <input type="text" :value="objRecibo.third_party_name" readonly>
                </div>
            </div>
            <div class="form-control w-50">
                <label class="form-label">Concepto:</label>
                <input type="text" :value="objRecibo.concept" :title="objRecibo.concept" readonly>
            </div>
        </div>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Valor:</label>
                <input type="text" class="text-right" :value="'$' + $formatNumber(objRecibo.value)" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Retenciones:</label>
                <input type="text" class="text-right" :value="'$' + $formatNumber(objRecibo.withheld)" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">IVA:</label>
                <input type="text" class="text-right" :value="'$' + $formatNumber(objRecibo.vat_total)" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Total:</label>
                <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(objRecibo.net_value)" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Estado:</label>
                <div class="d-flex align-items-center" style="height: 1.8rem;">
                    <span v-if="objRecibo.status == 'S' || objRecibo.status == 'N'" class="badge" :class="objRecibo.status == 'S' ? 'badge-success' : 'badge-danger'">{{ objRecibo.status == 'S' ? 'Activo' : 'Anulado' }}</span>
                </div>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Son:</label>
                <input type="text" :value="strLetras" readonly>
            </div>
        </div>
        <div class="nav-tabs p-1 mt-2">
            <div class="nav-item" :class="{ active: strTab == 'orden' }" @click="strTab = 'orden'">Orden de pago</div>
            <div class="nav-item" :class="{ active: strTab == 'retenciones' }" @click="strTab = 'retenciones'">Retenciones</div>
            <div class="nav-item" :class="{ active: strTab == 'iva' }" @click="strTab = 'iva'">IVA</div>
        </div>
        <div v-for="(tabla, clave) in { orden: objRecibo.lines, retenciones: objRecibo.withholdings, iva: objRecibo.vat }" :key="clave" v-show="strTab == clave" class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th class="text-nowrap" style="width: 1%;">Código</th>
                        <th>Nombre</th>
                        <th class="text-nowrap" style="width: 1%;">Valor</th>
                        <th class="text-nowrap" style="width: 1%;">Centro de costo</th>
                        <th class="text-nowrap" style="width: 1%;">Fuente</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in tabla" :key="index">
                        <td class="text-center">{{ linea.code }}</td>
                        <td>{{ linea.name }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                        <td class="text-center">{{ linea.cost_center }}</td>
                        <td class="text-center text-nowrap">{{ linea.source }}</td>
                    </tr>
                    <tr v-if="!tabla.length">
                        <td colspan="5" class="text-center">Sin registros.</td>
                    </tr>
                    <tr class="fw-bold bg-gray">
                        <td colspan="2" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(tabla.reduce((total, linea) => total + Number(linea.value), 0)) }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <p v-else-if="strError" class="text-danger fw-bold">{{ strError }}</p>
<?php footerAdmin($data); ?>
