<?php headerAdmin($data); ?>
    <div v-if="objIngreso">
        <div class="d-flex">
            <div class="form-control w-15">
                <label class="form-label text-nowrap">Número ingreso:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Ingreso anterior">&lt;</button>
                    <input type="text" class="text-center" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Ingreso siguiente">&gt;</button>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha:</label>
                <input type="text" class="text-center" :value="objIngreso.date" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="objIngreso.fiscal_year" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Estado:</label>
                <div class="d-flex align-items-center" style="height: 1.8rem;">
                    <span class="badge" :class="estado(objIngreso.status).clase">{{ objIngreso.status_label }}</span>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Número recaudo:</label>
                <div class="d-flex align-items-center" style="height: 1.8rem;">
                    <a :href="urlRecaudo + objIngreso.collection" title="Abrir el recaudo por clasificar">{{ objIngreso.collection }}</a>
                </div>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-50">
                <label class="form-label">Cuenta:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1 text-center" :value="objIngreso.bank_account_number" readonly>
                    <input type="text" :value="objIngreso.bank_name" :title="objIngreso.bank_name" readonly>
                </div>
            </div>
            <div class="form-control w-50">
                <label class="form-label">Centro de costo:</label>
                <input type="text" :value="objIngreso.cost_center + (objIngreso.cost_center_name ? ' - ' + objIngreso.cost_center_name : '')" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto:</label>
                <input type="text" :value="objIngreso.concept" :title="objIngreso.concept" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-50">
                <label class="form-label">Contribuyente:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1 text-center" :value="objIngreso.third_party" readonly>
                    <input type="text" :value="objIngreso.third_party_name" :title="objIngreso.third_party_name" readonly>
                </div>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor:</label>
                <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(objIngreso.total)" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Son:</label>
                <input type="text" :value="strLetras" :title="strLetras" readonly>
            </div>
        </div>
        <h2 class="titulos m-0 mt-2">Detalle ingresos identificados<span v-if="objIngreso.lines.length">: {{ objIngreso.lines.length }} {{ objIngreso.lines.length == 1 ? 'ingreso' : 'ingresos' }}</span></h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th class="text-nowrap" style="width: 1%;">Código</th>
                        <th>Ingreso</th>
                        <th class="text-nowrap" style="width: 1%;">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in objIngreso.lines" :key="index">
                        <td class="text-center">{{ linea.code }}</td>
                        <td>{{ linea.name }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                    </tr>
                    <tr v-if="!objIngreso.lines.length">
                        <td colspan="3" class="text-center">Sin registros.</td>
                    </tr>
                    <tr v-else class="fw-bold bg-gray">
                        <td colspan="2" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objIngreso.total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
<?php footerAdmin($data); ?>
