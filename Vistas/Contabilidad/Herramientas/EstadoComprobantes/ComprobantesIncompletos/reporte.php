<?php headerAdmin($data); ?>
    <div v-show="!isFiltrosOcultos">
        <div class="d-flex flex-wrap">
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
                    <option v-for="(tipo, index) in arrTipos" :key="index" :value="tipo.code">{{ tipo.code }} - {{ textoOracion(tipo.name) }}</option>
                </select>
            </div>
            <div class="form-control justify-end" style="width: auto;">
                <button type="button" @click="generar()" class="btn btn-primary" :disabled="isLoading">Buscar</button>
            </div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <h2 class="titulos m-0">Comprobantes incompletos<span v-if="objReporte">: {{ objReporte.entries.length }}</span></h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Tipo comprobante</th>
                    <th>Comprobante</th>
                    <th>Fecha</th>
                    <th>Concepto</th>
                    <th>Débito</th>
                    <th>Crédito</th>
                    <th>Débito detalle</th>
                    <th>Crédito detalle</th>
                    <th>Reflejar</th>
                </tr>
            </thead>
            <tbody v-if="objReporte">
                <tr v-for="(fila, index) in arrFilasVisibles" :key="index" class="fila-comprobante"
                    :class="{ 'cursor-pointer': fila.voucher_category !== '' }"
                    :title="fila.voucher_category !== '' ? 'Doble clic para ver el comprobante' : null"
                    @dblclick="abrirComprobante(fila)">
                    <td>{{ textoOracion(fila.voucher_type_name) }}</td>
                    <td class="text-center">{{ fila.voucher_number }}</td>
                    <td class="text-center text-nowrap">{{ fila.date }}</td>
                    <td>{{ textoOracion(fila.concept) }}</td>
                    <td class="text-right">${{ fila.header_debit_formato }}</td>
                    <td class="text-right">${{ fila.header_credit_formato }}</td>
                    <?php /* The legacy screen printed the line sums in red when a total was below them and the debit was not zero. */ ?>
                    <td class="text-right" :style="fila.flagged ? 'color: red;' : null">${{ fila.line_debit_formato }}</td>
                    <td class="text-right" :style="fila.flagged ? 'color: red;' : null">${{ fila.line_credit_formato }}</td>
                    <td class="text-center">
                        <img v-if="fila.reflect_page !== ''" src="<?= URL ?>/imagenes/reflejar1.png" class="icoop cursor-pointer" title="Ver" @click="reflejar(fila)">
                    </td>
                </tr>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="9" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ objReporte.entries.length }} comprobantes…</td>
                </tr>
                <tr class="fw-bold bg-gray">
                    <td colspan="4" class="text-right">Total:</td>
                    <td class="text-right">${{ objReporte.header_debit_formato }}</td>
                    <td class="text-right">${{ objReporte.header_credit_formato }}</td>
                    <td class="text-right">${{ objReporte.line_debit_formato }}</td>
                    <td class="text-right">${{ objReporte.line_credit_formato }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
        <p v-if="objReporte && objReporte.entries.length == 0" class="text-center fw-normal">No hay comprobantes incompletos en el periodo.</p>
    </div>
<?php footerAdmin($data); ?>
