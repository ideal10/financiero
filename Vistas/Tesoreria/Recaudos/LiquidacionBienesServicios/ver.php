<?php headerAdmin($data); ?>
    <div v-if="objLiquidacion">
        <div class="nav-tabs p-1">
            <div class="nav-item" :class="{ active: strTab == 'orden' }" @click="strTab = 'orden'">Orden de pago</div>
            <div class="nav-item" :class="{ active: strTab == 'retenciones' }" @click="strTab = 'retenciones'">Retenciones</div>
        </div>
        <div v-show="strTab == 'orden'">
            <div class="d-flex">
                <div class="form-control w-15">
                    <label class="form-label">Número liquidación:</label>
                    <input type="text" class="text-center" :value="objLiquidacion.number" readonly>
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
                <div class="form-control w-15">
                    <label class="form-label">Estado:</label>
                    <span class="badge" :class="objLiquidacion.status == 'S' ? 'badge-success' : 'badge-danger'">{{ objLiquidacion.status == 'S' ? 'Activa' : 'Anulada' }}</span>
                </div>
            </div>
            <div class="d-flex">
                <div class="form-control">
                    <label class="form-label">Concepto liquidación:</label>
                    <input type="text" :value="objLiquidacion.concept" readonly>
                </div>
            </div>
            <div class="d-flex">
                <div class="form-control">
                    <label class="form-label">Contribuyente:</label>
                    <div class="d-flex">
                        <input type="text" class="w-25" :value="objLiquidacion.third_party" readonly>
                        <input type="text" :value="objLiquidacion.third_party_name" readonly>
                    </div>
                </div>
            </div>
            <h2 class="titulos m-0">Detalle liquidación recaudos</h2>
            <div class="table-responsive" style="height: auto">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th>Código</th>
                            <th>Ingreso</th>
                            <th>Centro costo</th>
                            <th>Fuente</th>
                            <th>Valor</th>
                            <th>IVA</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(linea, index) in objLiquidacion.lines" :key="index">
                            <td class="text-center">{{ linea.income_code }}</td>
                            <td>{{ linea.income_name }}</td>
                            <td>{{ linea.cost_center }}</td>
                            <td class="text-center">{{ linea.source }}</td>
                            <td class="text-right">{{ $formatNumber(linea.value) }}</td>
                            <td class="text-right">{{ $formatNumber(linea.vat) }}</td>
                            <td class="text-right">{{ $formatNumber(linea.total) }}</td>
                        </tr>
                        <tr class="fw-bold">
                            <td colspan="6" class="text-right">Total:</td>
                            <td class="text-right">{{ $formatNumber(objLiquidacion.total) }}</td>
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
            <p class="fw-normal m-0 mb-2">Las retenciones que agregue o quite aquí no se guardan: solo salen en el PDF.</p>
<?php require __DIR__.'/_retenciones.php'; ?>
        </div>
    </div>
    <p v-else-if="strError" class="text-danger fw-bold">{{ strError }}</p>
<?php footerAdmin($data); ?>
