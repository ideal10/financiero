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
                <button type="button" @click="generar()" class="btn btn-primary" :disabled="isLoading">Buscar</button>
            </div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <h2 class="titulos m-0">Comprobantes con cuentas no existentes<span v-if="objReporte">: {{ objReporte.entries.length }}</span></h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Tipo comprobante</th>
                    <th>Comprobante</th>
                    <th>Fecha</th>
                    <th>Cuenta</th>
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
                    <td>{{ fila.account }}</td>
                    <td class="text-center">
                        <img v-if="fila.reflect_page !== ''" src="<?= URL ?>/imagenes/reflejar1.png" class="icoop cursor-pointer" title="Ver" @click="reflejar(fila)">
                    </td>
                </tr>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="5" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ objReporte.entries.length }} filas…</td>
                </tr>
            </tbody>
        </table>
        <p v-if="objReporte && objReporte.entries.length == 0" class="text-center fw-normal">No hay comprobantes con cuentas no existentes en el periodo.</p>
    </div>
<?php footerAdmin($data); ?>
