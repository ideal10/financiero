<?php headerAdmin($data); ?>
    <div class="d-flex flex-wrap mb-3">
        <div class="form-control w-15">
            <label class="form-label">Mes:</label>
            <select v-model="objFiltros.periodo1">
                <option value="">Seleccione...</option>
                <option v-for="mes in arrMeses" :key="mes.number" :value="String(mes.number)">{{ textoOracion(mes.name) }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Año:</label>
            <select v-model="objFiltros.anio">
                <option value="">Seleccione...</option>
                <option v-for="anio in arrAnios" :key="anio" :value="anio">{{ anio }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Ordenar:</label>
            <select v-model="objFiltros.orden">
                <option v-for="orden in arrOrdenes" :key="orden.code" :value="orden.code">{{ orden.code }} - {{ orden.name }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Resumido:</label>
            <label for="checkResumido" class="form-switch">
                <input type="checkbox" id="checkResumido" v-model="objFiltros.resumido">
                <span></span>
            </label>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" @click="generar()" class="btn btn-primary" :disabled="isLoading">Generar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Libro diario<span v-if="objReporte">: {{ objReporte.entries.length }} {{ objReporte.entries.length == 1 ? 'línea' : 'líneas' }}</span></h2>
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
                <template v-for="(linea, index) in arrLineasVisibles" :key="index">
                    <tr v-if="index > 0 && linea.starts_group && objGenerado.orden === '1'" class="fw-bold">
                        <td colspan="8" class="text-right">Acumulado:</td>
                        <td class="text-right">{{ linea.debits_before_formato }}</td>
                        <td class="text-right">{{ linea.credits_before_formato }}</td>
                    </tr>
                    <tr v-if="linea.starts_group" class="fw-bold bg-gray">
                        <td colspan="10">{{ objGenerado.orden === '1' ? fechaDmy(linea.group) : textoOracion(linea.group) }}</td>
                    </tr>
                    <tr class="fila-linea" :class="{ 'cursor-pointer': linea.voucher_category !== '' }" :title="linea.voucher_category !== '' ? 'Doble clic para ver el comprobante' : ''" @dblclick="abrirComprobante(linea)">
                        <td class="text-center text-nowrap">{{ fechaDmy(linea.date) }}</td>
                        <td>{{ textoOracion(linea.voucher_type_name) }}</td>
                        <td class="text-center">{{ linea.voucher_number }}</td>
                        <td>{{ linea.account }}</td>
                        <td>{{ textoOracion(linea.account_name) }}</td>
                        <td class="text-center">{{ linea.cost_center }}</td>
                        <td>{{ textoNombrePropio(linea.third_party_name) }}</td>
                        <td>{{ textoOracion(linea.detail) }}</td>
                        <td class="text-right">{{ linea.debit_formato }}</td>
                        <td class="text-right">{{ linea.credit_formato }}</td>
                    </tr>
                </template>
                <tr v-if="hayMasLineas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="10" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrLineasVisibles.length }} de {{ objReporte.entries.length }} líneas…</td>
                </tr>
                <tr class="fw-bold bg-gray">
                    <td colspan="8" class="text-right">Totales:</td>
                    <td class="text-right">${{ objReporte.total_debits_formato }}</td>
                    <td class="text-right">${{ objReporte.total_credits_formato }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="objReporte && objReporte.entries.length == 0" class="text-center fw-normal">No hay movimientos en el mes.</p>
    </div>
<?php footerAdmin($data); ?>
