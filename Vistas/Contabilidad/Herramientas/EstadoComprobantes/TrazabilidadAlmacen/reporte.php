<?php headerAdmin($data); ?>
    <?php
    $report = $data['reporte'];
    $isStockPurchases = $report === Modules\Contabilidad\TrazabilidadAlmacen\WarehouseTraceabilityReport::StockPurchases;
    ?>
    <style>
        .table tbody tr.fila-traza-inicio > td { border-top: 2px solid var(--bs-border-color, #dee2e6); }
        .table tbody tr.fila-traza-total > td { font-weight: 600; }
    </style>
    <input type="hidden" id="reporte-trazabilidad" value="<?= htmlspecialchars($report->value, ENT_QUOTES, 'UTF-8') ?>" data-url="<?= htmlspecialchars($data['url_reporte'], ENT_QUOTES, 'UTF-8') ?>">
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
    <h2 class="titulos m-0">
        <?= htmlspecialchars($data['titulo_pagina'], ENT_QUOTES, 'UTF-8') ?><span v-if="arrDocumentos">: {{ arrDocumentos.length }}</span>
    </h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <?php if ($isStockPurchases) { ?>
            <thead>
                <tr class="text-center">
                    <th colspan="4">Destino compra</th>
                    <th colspan="3">Orden de pago</th>
                    <th colspan="3">Almacén</th>
                </tr>
                <tr class="text-center">
                    <th>Radicado</th>
                    <th>Fecha</th>
                    <th>RP</th>
                    <th>Valor RP</th>
                    <th>Código</th>
                    <th>Fecha</th>
                    <th>Valor</th>
                    <th>Entrada</th>
                    <th>Fecha</th>
                    <th>Valor</th>
                </tr>
            </thead>
            <tbody v-if="arrDocumentos">
                <tr v-for="fila in arrFilasVisibles" :key="fila.key" class="fila-traza" :class="{ 'fila-traza-inicio': fila.traza, 'fila-traza-total': fila.isTotal }">
                    <template v-if="fila.traza">
                        <td class="text-center text-nowrap cursor-pointer" title="Doble clic para ver el radicado" @dblclick="abrirRadicado(fila.traza.filing_id)">{{ fila.traza.filing_id }}</td>
                        <td class="text-center text-nowrap">{{ fila.traza.date_formatted }}</td>
                        <td class="text-center text-nowrap">{{ fila.traza.budget_commitment }}</td>
                        <td class="text-right text-nowrap">${{ fila.traza.amount_formatted }}</td>
                    </template>
                    <template v-else>
                        <td colspan="4"></td>
                    </template>
                    <template v-if="fila.isTotal">
                        <td class="text-center" colspan="2">Total</td>
                        <td class="text-right text-nowrap">${{ fila.totalOrdenes }}</td>
                        <td class="text-center" colspan="2">Total</td>
                        <td class="text-right text-nowrap">${{ fila.totalEntradas }}</td>
                    </template>
                    <template v-else>
                        <template v-if="fila.orden">
                            <td class="text-center text-nowrap">{{ fila.orden.number }}</td>
                            <td class="text-center text-nowrap">{{ fila.orden.date_formatted }}</td>
                            <td class="text-right text-nowrap">${{ fila.orden.amount_formatted }}</td>
                        </template>
                        <td v-else colspan="3"></td>
                        <template v-if="fila.entrada">
                            <td class="text-center text-nowrap">{{ fila.entrada.number }}</td>
                            <td class="text-center text-nowrap">{{ fila.entrada.date_formatted }}</td>
                            <td class="text-right text-nowrap">${{ fila.entrada.amount_formatted }}</td>
                        </template>
                        <td v-else colspan="3"></td>
                    </template>
                </tr>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="10" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ arrFilas.length }} filas…</td>
                </tr>
            </tbody>
            <?php } else { ?>
            <thead>
                <tr class="text-center">
                    <th colspan="5">Almacén</th>
                    <th colspan="3">Destino compra</th>
                </tr>
                <tr class="text-center">
                    <th>Entrada</th>
                    <th>Tipo entrada</th>
                    <th>Fecha</th>
                    <th>RP</th>
                    <th>Valor entrada</th>
                    <th>Radicado</th>
                    <th>Cuenta</th>
                    <th>Destino compra</th>
                </tr>
            </thead>
            <tbody v-if="arrDocumentos">
                <tr v-for="fila in arrFilasVisibles" :key="fila.key" class="fila-traza" :class="{ 'fila-traza-inicio': fila.traza }">
                    <template v-if="fila.traza">
                        <td class="text-center text-nowrap">{{ fila.traza.number }}</td>
                        <td class="text-center">{{ fila.traza.register_type }}</td>
                        <td class="text-center text-nowrap">{{ fila.traza.date_formatted }}</td>
                        <td class="text-center text-nowrap">{{ fila.traza.budget_commitment }}</td>
                        <td class="text-right text-nowrap">${{ fila.traza.amount_formatted }}</td>
                    </template>
                    <template v-else>
                        <td colspan="5"></td>
                    </template>
                    <template v-if="fila.destino">
                        <td class="text-center text-nowrap cursor-pointer" title="Doble clic para ver el radicado" @dblclick="abrirRadicado(fila.destino.filing_id)">{{ fila.destino.filing_id }}</td>
                        <td class="text-center text-nowrap">{{ fila.destino.account }}</td>
                        <td>{{ textoOracion(fila.destino.purchase_destination_name) }}</td>
                    </template>
                    <td v-else colspan="3"></td>
                </tr>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="8" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ arrFilas.length }} filas…</td>
                </tr>
            </tbody>
            <?php } ?>
        </table>
        <p v-if="arrDocumentos && arrDocumentos.length == 0" class="text-center fw-normal"><?= htmlspecialchars($report->emptyMessage(), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
<?php footerAdmin($data); ?>
