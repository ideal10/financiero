<?php headerAdmin(['seccion' => true] + $data); ?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea m-0" :class="{ 'nota-ayuda--alerta': isDesactualizado }" role="status">{{ strAviso }}</p>
    </div>
    <div v-show="!isFiltrosOcultos">
        <div class="formulario-fila">
            <div class="form-control campo-md">
                <label class="form-label" for="fecha">Fecha inicial<span class="text-danger">*</span></label>
                <input type="date" id="fecha" v-model="objFiltros.fecha">
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="fecha2">Fecha final<span class="text-danger">*</span></label>
                <input type="date" id="fecha2" v-model="objFiltros.fecha2">
            </div>
            <div class="form-control campo-xl">
                <label class="form-label" for="tipocomprobante">Tipo de comprobante</label>
                <select id="tipocomprobante" v-model="objFiltros.tipocomprobante">
                    <option value="">Todos</option>
                    <option v-for="(tipo, index) in arrTipos" :key="index" :value="tipo.code">{{ textoOracion(tipo.name) }}</option>
                </select>
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-md btn-primary" :disabled="isLoading" @click="generarConValidacion()">Generar</button>
            </div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <div v-if="objReporte" class="resumen-busqueda">
        <span aria-live="polite">{{ objReporte.entries.length }} {{ objReporte.entries.length === 1 ? 'movimiento' : 'movimientos' }} · {{ fechaDmy(objGenerado.fecha) }} a {{ fechaDmy(objGenerado.fecha2) }}</span>
    </div>
    <div class="table-responsive" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Fecha</th>
                    <th>Tipo comp.</th>
                    <th style="width: 1%">No. comp.</th>
                    <th>Cuenta</th>
                    <th>Nombre cuenta</th>
                    <th style="width: 1%">CC</th>
                    <th>Tercero</th>
                    <th>Detalle</th>
                    <th>Débito</th>
                    <th>Crédito</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="!objReporte?.entries.length">
                    <td colspan="10" class="text-center">{{ objGenerado ? 'No hay movimientos en el periodo.' : 'Genere el auxiliar para ver los movimientos.' }}</td>
                </tr>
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
                        <td class="text-right text-nowrap">{{ movimiento.debit_formato }}</td>
                        <td class="text-right text-nowrap">{{ movimiento.credit_formato }}</td>
                    </tr>
                </template>
                <tr v-if="hayMasMovimientos" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="10" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrMovimientosVisibles.length }} de {{ objReporte.entries.length }} movimientos…</td>
                </tr>
            </tbody>
            <tfoot v-if="objReporte" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold bg-gray">
                    <td colspan="8" class="p-1 text-right">Totales:</td>
                    <td class="p-1 text-right text-nowrap">${{ objReporte.total_debits_formato }}</td>
                    <td class="p-1 text-right text-nowrap">${{ objReporte.total_credits_formato }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
