<?php headerAdmin(['seccion' => true] + $data); ?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea m-0" :class="{ 'nota-ayuda--alerta': isDesactualizado }" role="status">{{ strAviso }}</p>
    </div>
    <div v-show="!isFiltrosOcultos">
        <div class="formulario-fila">
            <div class="form-control campo-md">
                <label class="form-label" for="periodo1">Mes<span class="text-danger">*</span></label>
                <select id="periodo1" v-model="objFiltros.periodo1">
                    <option value="">Seleccione...</option>
                    <option v-for="mes in arrMeses" :key="mes.number" :value="String(mes.number)">{{ textoOracion(mes.name) }}</option>
                </select>
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="anio">Año<span class="text-danger">*</span></label>
                <select id="anio" v-model="objFiltros.anio">
                    <option value="">Seleccione...</option>
                    <option v-for="anio in arrAnios" :key="anio" :value="anio">{{ anio }}</option>
                </select>
            </div>
            <div class="form-control campo-xl">
                <span class="form-label">Ordenar por</span>
                <div class="segmentado" role="group" aria-label="Ordenar por">
                    <button v-for="orden in arrOrdenes" :key="orden.code" type="button" :class="{ 'segmentado--activo': objFiltros.orden === orden.code }" :aria-pressed="String(objFiltros.orden === orden.code)" @click="objFiltros.orden = orden.code">{{ textoOracion(orden.name) }}</button>
                </div>
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="checkResumido">Resumido</label>
                <div class="campo-lectura">
                    <label for="checkResumido" class="form-switch">
                        <input type="checkbox" id="checkResumido" v-model="objFiltros.resumido">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-md btn-primary" :disabled="isLoading" @click="generar()">Generar</button>
            </div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <div v-if="objReporte" class="resumen-busqueda">
        <span aria-live="polite">{{ objReporte.entries.length }} {{ objReporte.entries.length === 1 ? 'línea' : 'líneas' }} · {{ strPeriodo }}</span>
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
                    <td colspan="10" class="text-center">{{ objGenerado ? 'No hay movimientos en el mes.' : 'Genere el libro para ver las líneas.' }}</td>
                </tr>
                <template v-for="(linea, index) in arrLineasVisibles" :key="index">
                    <tr v-if="index > 0 && linea.starts_group && objGenerado.orden === '1'" class="fw-bold">
                        <td colspan="8" class="text-right">Acumulado:</td>
                        <td class="text-right text-nowrap">{{ linea.debits_before_formato }}</td>
                        <td class="text-right text-nowrap">{{ linea.credits_before_formato }}</td>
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
                        <td class="text-right text-nowrap">{{ linea.debit_formato }}</td>
                        <td class="text-right text-nowrap">{{ linea.credit_formato }}</td>
                    </tr>
                </template>
                <tr v-if="hayMasLineas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="10" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrLineasVisibles.length }} de {{ objReporte.entries.length }} líneas…</td>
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
