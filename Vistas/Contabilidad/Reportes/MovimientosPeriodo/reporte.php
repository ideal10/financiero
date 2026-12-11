<?php headerAdmin($data); ?>
    <div class="d-flex flex-wrap mb-3">
        <div class="form-control w-15">
            <label class="form-label">Fecha inicial:</label>
            <input type="date" v-model="objFiltros.fecha">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha final:</label>
            <input type="date" v-model="objFiltros.fecha2">
        </div>
        <div class="form-control w-30">
            <label class="form-label">Tipo de comprobante:</label>
            <select v-model="objFiltros.tipocomprobante">
                <option value="">Todos</option>
                <option v-for="(tipo, index) in arrTipos" :key="index" :value="tipo.code">{{ textoOracion(tipo.name) }}</option>
            </select>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" @click="generarConValidacion()" class="btn btn-primary">Generar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Auxiliar movimientos</h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Fecha</th>
                    <th>Tipo comp.</th>
                    <th>No. comp.</th>
                    <th>Cuenta</th>
                    <th>Nombre cuenta</th>
                    <th>CC</th>
                    <th>Tercero</th>
                    <th>Detalle</th>
                    <th>Débito</th>
                    <th>Crédito</th>
                </tr>
            </thead>
            <tbody v-if="objReporte">
                <template v-for="(movimiento, index) in arrMovimientosVisibles" :key="index">
                    <tr v-if="movimiento.starts_voucher" class="fw-bold bg-gray">
                        <td class="text-center text-nowrap">{{ movimiento.date }}</td>
                        <td>{{ textoOracion(movimiento.voucher_type_name) }}</td>
                        <td v-if="movimiento.voucher_category !== ''" colspan="8" class="cursor-pointer text-primary" title="Doble clic para ver el comprobante" @dblclick="abrirComprobante(movimiento)">{{ movimiento.voucher_number }}</td>
                        <td v-else colspan="8">{{ movimiento.voucher_number }}</td>
                    </tr>
                    <tr class="fila-movimiento">
                        <td class="text-center text-nowrap">{{ movimiento.date }}</td>
                        <td>{{ textoOracion(movimiento.voucher_type_name) }}</td>
                        <td class="text-center">{{ movimiento.voucher_number }}</td>
                        <td>{{ movimiento.account }}</td>
                        <td>{{ textoOracion(movimiento.account_name) }}</td>
                        <td class="text-center">{{ movimiento.cost_center }}</td>
                        <td>{{ textoNombrePropio(movimiento.third_party_name) }}</td>
                        <td>{{ textoOracion(movimiento.detail) }}</td>
                        <td class="text-right">{{ movimiento.debit_formato }}</td>
                        <td class="text-right">{{ movimiento.credit_formato }}</td>
                    </tr>
                </template>
                <tr v-if="hayMasMovimientos" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="10" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrMovimientosVisibles.length }} de {{ objReporte.entries.length }} movimientos…</td>
                </tr>
                <tr class="fw-bold bg-gray">
                    <td colspan="8" class="text-right">Totales:</td>
                    <td class="text-right">${{ objReporte.total_debits_formato }}</td>
                    <td class="text-right">${{ objReporte.total_credits_formato }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="objReporte && objReporte.entries.length == 0" class="text-center fw-normal">No hay movimientos en el periodo.</p>
    </div>
<?php footerAdmin($data); ?>
