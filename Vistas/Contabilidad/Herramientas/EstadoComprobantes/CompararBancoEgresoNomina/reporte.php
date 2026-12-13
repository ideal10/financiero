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
            <div class="form-control justify-end" style="width: auto;">
                <button type="button" @click="generar()" class="btn btn-primary" :disabled="isLoading">Comparar</button>
            </div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <h2 class="titulos m-0 d-flex flex-wrap justify-between align-items-center gap-1">
        <span>Compara bancos - neto a pagar<span v-if="arrEgresos">: {{ arrEgresos.length }}</span></span>
        <span class="status-legend" aria-label="Convenciones">
            <span class="status-amber">Diferencias</span>
            <span class="status-purple">Estado distinto</span>
            <span class="status-teal">SSF</span>
            <span class="badge badge-danger">Reversado</span>
        </span>
    </h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th rowspan="2">Id egreso</th>
                    <th rowspan="2">Fecha</th>
                    <th rowspan="2">Medio de pago</th>
                    <th rowspan="2">Concepto</th>
                    <th>Tesorería</th>
                    <th colspan="2">Contabilidad</th>
                </tr>
                <tr class="text-center">
                    <th>Valor total</th>
                    <th>Valor total</th>
                    <th>Diferencia</th>
                </tr>
            </thead>
            <tbody v-if="arrEgresos">
                <tr v-for="(fila, index) in arrFilasVisibles" :key="index" class="fila-egreso"
                    :class="[claseEstado(fila.status), { 'cursor-pointer': fila.voucher_category !== '' }]"
                    :title="fila.voucher_category !== '' ? 'Doble clic para ver el comprobante' : null"
                    @dblclick="abrirComprobante(fila)">
                    <td class="text-center text-nowrap">{{ fila.disbursement_id }}<span v-if="fila.is_reversed_text" class="badge badge-danger ms-1">Reversado</span></td>
                    <td class="text-center text-nowrap">{{ fila.date }}</td>
                    <td class="text-center">{{ fila.payment_method }}</td>
                    <td>{{ textoOracion(fila.concept) }}</td>
                    <td class="text-right text-nowrap">${{ fila.treasury_amount_formatted }}</td>
                    <td class="text-right text-nowrap">${{ fila.accounting_amount_formatted }}</td>
                    <td class="text-right text-nowrap">${{ fila.difference_formatted }}</td>
                </tr>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="7" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ arrEgresos.length }} egresos…</td>
                </tr>
            </tbody>
        </table>
        <p v-if="arrEgresos && arrEgresos.length == 0" class="text-center fw-normal">No hay egresos de nómina en el periodo.</p>
    </div>
<?php footerAdmin($data); ?>
