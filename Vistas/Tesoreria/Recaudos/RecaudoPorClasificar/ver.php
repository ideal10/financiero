<?php headerAdmin($data); ?>
    <div v-if="objRecaudo">
        <div class="d-flex">
            <div class="form-control w-15">
                <label class="form-label text-nowrap">Número ingreso:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Recaudo anterior">&lt;</button>
                    <input type="text" class="text-center" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Recaudo siguiente">&gt;</button>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha:</label>
                <input type="text" class="text-center" :value="objRecaudo.date" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="objRecaudo.fiscal_year" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Estado:</label>
                <div class="d-flex align-items-center" style="height: 1.8rem;">
                    <span class="badge" :class="estado(objRecaudo.status).clase">{{ objRecaudo.status_label }}</span>
                </div>
            </div>
            <div v-if="objRecaudo.identification" class="form-control w-15">
                <label class="form-label">Ingreso identificado:</label>
                <div class="d-flex align-items-center" style="height: 1.8rem;">
                    <a :href="urlIdentificado + objRecaudo.identification" title="Abrir el ingreso identificado">{{ objRecaudo.identification }}</a>
                </div>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-50">
                <label class="form-label">Cuenta:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1 text-center" :value="objRecaudo.bank_account_number" readonly>
                    <input type="text" :value="objRecaudo.bank_name" :title="objRecaudo.bank_name" readonly>
                </div>
            </div>
            <div class="form-control w-50">
                <label class="form-label">Centro de costo:</label>
                <input type="text" :value="objRecaudo.cost_center + (objRecaudo.cost_center_name ? ' - ' + objRecaudo.cost_center_name : '')" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto recaudo:</label>
                <input type="text" :value="objRecaudo.concept" :title="objRecaudo.concept" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-50">
                <label class="form-label">Contribuyente:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1 text-center" :value="objRecaudo.third_party" readonly>
                    <input type="text" :value="objRecaudo.third_party_name" :title="objRecaudo.third_party_name" readonly>
                </div>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor:</label>
                <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(objRecaudo.total)" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Son:</label>
                <input type="text" :value="strLetras" :title="strLetras" readonly>
            </div>
        </div>
        <h2 class="titulos m-0 mt-2">Identificar manual</h2>
        <div class="d-flex">
            <div class="form-control w-25">
                <label class="form-label">Identificar manual:</label>
                <select v-model="strIdentificar" :disabled="objRecaudo.manual_mode == 'locked'">
                    <option value="identificado">Identificar manual</option>
                    <option value="porIdentificar">Por identificar</option>
                </select>
            </div>
            <div class="form-control w-25">
                <label class="form-label">No comprobante:</label>
                <input type="text" v-model="strComprobante" :readonly="!puedeIdentificar">
            </div>
            <div v-if="puedeIdentificar" class="form-control justify-end" style="width: auto;">
                <button type="button" class="btn btn-primary" @click="guardarIdentificacion()">Guardar identificación manual</button>
            </div>
            <div v-if="objRecaudo.manual_mode != 'locked'" class="d-flex align-items-center" style="margin-left: auto; padding: 0 8px;">
                <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
            </div>
        </div>
        <h2 class="titulos m-0 mt-2">Detalle ingresos sin identificar<span v-if="objRecaudo.lines.length">: {{ objRecaudo.lines.length }} {{ objRecaudo.lines.length == 1 ? 'ingreso' : 'ingresos' }}</span></h2>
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
                    <tr v-for="(linea, index) in objRecaudo.lines" :key="index">
                        <td class="text-center">{{ linea.code }}</td>
                        <td>{{ linea.name }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                    </tr>
                    <tr v-if="!objRecaudo.lines.length">
                        <td colspan="3" class="text-center">Sin registros.</td>
                    </tr>
                    <tr v-else class="fw-bold bg-gray">
                        <td colspan="2" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objRecaudo.total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
<?php footerAdmin($data); ?>
