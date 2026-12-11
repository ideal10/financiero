<?php headerAdmin($data); ?>
    <div v-if="objLiquidacion">
        <div class="nav-tabs p-1">
            <div class="nav-item" :class="{ active: strTab == 'orden' }" @click="strTab = 'orden'">Orden de pago</div>
            <div class="nav-item" :class="{ active: strTab == 'retenciones' }" @click="strTab = 'retenciones'">Retenciones</div>
        </div>
        <div v-show="strTab == 'orden'">
            <div class="d-flex flex-wrap">
                <div class="form-control w-15">
                    <label class="form-label">Número:</label>
                    <div class="d-flex">
                        <button type="button" class="btn btn-primary" @click="irA(objVecinas.previous)" :style="{ visibility: objVecinas.previous ? 'visible' : 'hidden' }" title="Liquidación anterior">&lt;</button>
                        <input type="text" class="text-center" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                        <button type="button" class="btn btn-primary" @click="irA(objVecinas.next)" :style="{ visibility: objVecinas.next ? 'visible' : 'hidden' }" title="Liquidación siguiente">&gt;</button>
                    </div>
                </div>
                <div class="form-control w-15">
                    <label class="form-label">Fecha:</label>
                    <input type="text" class="text-center" :value="objLiquidacion.date" readonly>
                </div>
                <div class="form-control w-15">
                    <label class="form-label">Vigencia:</label>
                    <input type="text" class="text-center" :value="objLiquidacion.fiscal_year" readonly>
                </div>
                <div class="form-control w-15">
                    <label class="form-label">Causación contable:</label>
                    <input type="text" class="text-center" :value="objLiquidacion.causation" readonly>
                </div>
                <div class="form-control w-25">
                    <label class="form-label">Estado:</label>
                    <div class="d-flex align-items-center gap-2" style="height: 1.8rem;">
                        <span class="badge" :class="objLiquidacion.status == 'S' ? 'badge-success' : 'badge-danger'">{{ objLiquidacion.status == 'S' ? 'Activa' : 'Anulada' }}</span>
                        <span v-if="objRecaudo && objRecaudo.annulment == 'collected'" class="badge badge-warning" title="Ya tiene recaudo, por eso no se puede anular.">Recaudada · recibo {{ objRecaudo.receipt }}</span>
                    </div>
                </div>
            </div>
            <div class="d-flex flex-wrap">
                <div class="form-control w-50">
                    <label class="form-label">Contribuyente:</label>
                    <div class="d-flex">
                        <input type="text" class="w-30 me-1" :value="objLiquidacion.third_party" readonly>
                        <input type="text" :value="objLiquidacion.third_party_name" readonly>
                    </div>
                </div>
                <div class="form-control w-50">
                    <label class="form-label">Concepto:</label>
                    <input type="text" :value="objLiquidacion.concept" readonly :title="objLiquidacion.concept">
                </div>
            </div>
            <h2 class="titulos m-0 mt-2">Detalle<span v-if="objLiquidacion.lines.length">: {{ objLiquidacion.lines.length }} {{ objLiquidacion.lines.length == 1 ? 'ingreso' : 'ingresos' }}</span></h2>
            <div class="table-responsive" style="height: auto">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th class="text-nowrap" style="width: 1%;">Código</th>
                            <th>Ingreso</th>
                            <th>Centro de costo</th>
                            <th class="text-nowrap" style="width: 1%;">Fuente</th>
                            <th class="text-nowrap" style="width: 1%;">Valor</th>
                            <th class="text-nowrap" style="width: 1%;">IVA</th>
                            <th class="text-nowrap" style="width: 1%;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(linea, index) in objLiquidacion.lines" :key="index">
                            <td class="text-center">{{ linea.income_code }}</td>
                            <td>{{ linea.income_name }}</td>
                            <td>{{ linea.cost_center }}</td>
                            <td class="text-center text-nowrap">{{ linea.source }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(linea.vat) }}</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(linea.total) }}</td>
                        </tr>
                        <tr class="fw-bold bg-gray">
                            <td colspan="6" class="text-right">Total:</td>
                            <td class="text-right text-nowrap">${{ $formatNumber(objLiquidacion.total) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="d-flex">
                <div class="form-control">
                    <label class="form-label">Son:</label>
                    <input type="text" :value="strLetras" readonly>
                </div>
            </div>
        </div>
        <div v-show="strTab == 'retenciones'">
<?php require __DIR__.'/_retenciones.php'; ?>
            <p class="fw-normal m-0 mt-2"><b>Nota:</b> las retenciones que agregue o quite aquí no se guardan; solo salen en el PDF.</p>
        </div>
    </div>
    <p v-else-if="strError" class="text-danger fw-bold">{{ strError }}</p>
<?php footerAdmin($data); ?>
