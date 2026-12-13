<?php headerAdmin($data); ?>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label">Número comp:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="goTo(Number(intTraslado) - 1)" :style="{ visibility: hasPrevious ? 'visible' : 'hidden' }">&lt;</button>
                <input type="text" class="text-center" v-model="intTraslado" @change="goTo(intTraslado)">
                <button type="button" class="btn btn-primary" @click="goTo(Number(intTraslado) + 1)" :style="{ visibility: hasNext ? 'visible' : 'hidden' }">&gt;</button>
            </div>
        </div>
        <div class="form-control">
            <label class="form-label">Fecha:</label>
            <input type="text" class="text-center" :value="objTraslado ? formatDate(objTraslado.date) : ''" readonly>
        </div>
        <div class="form-control">
            <label class="form-label">Estado:</label>
            <span v-if="objTraslado" class="badge" :class="objTraslado.status == 'S' ? 'badge-success' : 'badge-danger'">{{ objTraslado.status_label }}</span>
        </div>
        <div class="form-control">
            <label class="form-label">Movimiento:</label>
            <span v-if="objTraslado?.direction" class="badge" :class="objTraslado.direction == 'SALIDA' ? 'badge-warning' : 'badge-primary'">{{ objTraslado.direction }}</span>
        </div>
    </div>
    <template v-if="objTraslado">
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto traslado:</label>
                <input type="text" :value="objTraslado.concept" readonly>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Total:</label>
                <input type="text" class="text-right" :value="formatMoney(objTraslado.total, 2)" readonly>
            </div>
        </div>

        <h2 class="titulos m-0">Detalle traslados</h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Tipo</th>
                        <th>No transacción</th>
                        <th>Origen</th>
                        <th>CC-Origen</th>
                        <th>Cuenta bancaria origen</th>
                        <th>Destino</th>
                        <th>CC-Destino</th>
                        <th>Cuenta bancaria destino</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in objTraslado.lines" :key="index">
                        <td>{{ linea.type_label }}</td>
                        <td>{{ linea.transaction }}</td>
                        <td>{{ linea.origin }}</td>
                        <td>{{ linea.origin_cost_center }}</td>
                        <td>{{ linea.origin_bank }}</td>
                        <td>{{ linea.destination }}</td>
                        <td>{{ linea.destination_cost_center }}</td>
                        <td>{{ linea.destination_bank }}</td>
                        <td class="text-right">{{ formatMoney(linea.value, 0) }}</td>
                    </tr>
                    <tr class="fw-bold">
                        <td colspan="8" class="text-right">Total:</td>
                        <td class="text-right">{{ formatMoney(objTraslado.total, 2) }}</td>
                    </tr>
                    <tr>
                        <td colspan="9">Son: {{ strLetras }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </template>
    <p v-else-if="strError" class="text-danger fw-bold">{{ strError }}</p>
<?php footerAdmin($data); ?>
