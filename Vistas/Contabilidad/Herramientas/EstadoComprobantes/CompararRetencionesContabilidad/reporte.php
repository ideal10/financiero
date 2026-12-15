<?php headerAdmin($data); ?>
    <?php $hasPaymentMethod = $data['modo']->hasPaymentMethod(); ?>
    <input type="hidden" id="modo-comparacion" value="<?= htmlspecialchars($data['modo']->value, ENT_QUOTES, 'UTF-8') ?>" data-url="<?= htmlspecialchars($data['url_reporte'], ENT_QUOTES, 'UTF-8') ?>">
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
        <span><?= htmlspecialchars($data['titulo_pagina'], ENT_QUOTES, 'UTF-8') ?><span v-if="arrDocumentos">: {{ arrDocumentos.length }}</span></span>
        <span class="status-legend" aria-label="Convenciones">
            <?php foreach ($data['modo']->statuses() as $status) { ?>
            <span class="status-<?= $status->colour() ?>"><?= htmlspecialchars($status->label(), ENT_QUOTES, 'UTF-8') ?></span>
            <?php } ?>
        </span>
    </h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th colspan="<?= $hasPaymentMethod ? 4 : 3 ?>"></th>
                    <th colspan="2">Valor total</th>
                    <th colspan="2">Retenciones</th>
                    <th></th>
                </tr>
                <tr class="text-center">
                    <th><?= htmlspecialchars($data['modo']->documentLabel(), ENT_QUOTES, 'UTF-8') ?></th>
                    <th>Fecha</th>
                    <?php if ($hasPaymentMethod) { ?>
                    <th>Medio de pago</th>
                    <?php } ?>
                    <th>Concepto</th>
                    <th>Tesorería</th>
                    <th>Contabilidad</th>
                    <th>Tesorería</th>
                    <th>Contabilidad</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody v-if="arrDocumentos">
                <tr v-for="(fila, index) in arrFilasVisibles" :key="index" class="fila-comparacion"
                    :class="[claseEstado(fila.status), { 'cursor-pointer': fila.voucher_category !== '' }]"
                    :title="fila.voucher_category !== '' ? 'Doble clic para ver el comprobante' : null"
                    @dblclick="abrirComprobante(fila)">
                    <td class="text-center text-nowrap">{{ fila.document_id }}</td>
                    <td class="text-center text-nowrap">{{ fila.date }}</td>
                    <?php if ($hasPaymentMethod) { ?>
                    <td class="text-center">{{ fila.payment_method }}</td>
                    <?php } ?>
                    <td>{{ textoOracion(fila.concept) }}</td>
                    <td class="text-right text-nowrap">${{ fila.treasury_total_formatted }}</td>
                    <td class="text-right text-nowrap">${{ fila.voucher_total_formatted }}</td>
                    <td class="text-right text-nowrap">${{ fila.treasury_withholdings_formatted }}</td>
                    <td class="text-right text-nowrap">${{ fila.voucher_withholdings_formatted }}</td>
                    <td class="text-center text-nowrap">{{ fila.status_label }}</td>
                </tr>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="<?= $hasPaymentMethod ? 9 : 8 ?>" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ arrDocumentos.length }} documentos…</td>
                </tr>
            </tbody>
        </table>
        <p v-if="arrDocumentos && arrDocumentos.length == 0" class="text-center fw-normal"><?= htmlspecialchars($data['modo']->emptyMessage(), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
<?php footerAdmin($data); ?>
