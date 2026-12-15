<?php headerAdmin($data); ?>
    <?php
    $source = $data['fuente'];
    $groups = $source->groups();
    $hasBalances = $source->hasBalances();
    $columnCount = $hasBalances ? 13 : 11;
    ?>
    <style>
        .table tbody tr.fila-resaltada > td { background-color: #fff176; }
    </style>
    <input type="hidden" id="fuente-comparacion" value="<?= htmlspecialchars($source->value, ENT_QUOTES, 'UTF-8') ?>" data-url="<?= htmlspecialchars($data['url_reporte'], ENT_QUOTES, 'UTF-8') ?>" data-primer-tipo="<?= htmlspecialchars((string) (array_key_first($groups) ?? ''), ENT_QUOTES, 'UTF-8') ?>">
    <div v-show="isModalCuentas" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cuentas contables</h5>
                    <button type="button" @click="isModalCuentas = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" placeholder="Código o nombre" v-model="strBuscarCuenta" @input="buscarCuentasAlEscribir()" @keyup.enter="buscarCuentas()" @search="buscarCuentas()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Código</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template v-for="cuenta in arrCuentas" :key="cuenta.code">
                                    <tr v-if="cuenta.type === 'Auxiliar'" class="cursor-pointer" @dblclick="elegirCuenta(cuenta)">
                                        <td>{{ cuenta.code }}</td>
                                        <td>{{ cuenta.name }}</td>
                                    </tr>
                                    <tr v-else class="fw-bold bg-gray" title="Cuenta mayor: elija una de sus auxiliares">
                                        <td>{{ cuenta.code }}</td>
                                        <td>{{ cuenta.name }}</td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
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
            <div class="form-control w-15">
                <label class="form-label">Cuenta:</label>
                <input type="text" class="colordobleclik" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta" inputmode="numeric" maxlength="9" @input="objFiltros.cuenta = soloNumeros(objFiltros.cuenta)" @change="buscarNombreCuenta()" @dblclick="abrirCuentas()">
            </div>
            <div class="form-control w-30">
                <label class="form-label">Nombre de la cuenta:</label>
                <input type="text" :value="strNombreCuenta" readonly>
            </div>
        </div>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Agrupado:</label>
                <label for="checkAgrupado" class="form-switch">
                    <input type="checkbox" id="checkAgrupado" v-model="objFiltros.agrupado">
                    <span></span>
                </label>
            </div>
            <?php if ($groups !== []) { ?>
            <div class="form-control w-30">
                <label class="form-label">Tipo:</label>
                <select v-model="objFiltros.tipoB">
                    <?php foreach ($groups as $value => $group) { ?>
                    <option value="<?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($group['label'], ENT_QUOTES, 'UTF-8') ?></option>
                    <?php } ?>
                </select>
            </div>
            <?php } ?>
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
        <?php if ($source->statuses() !== []) { ?>
        <span class="status-legend" aria-label="Convenciones">
            <?php foreach ($source->statuses() as $status) { ?>
            <span class="status-<?= $status->colour() ?>"><?= htmlspecialchars($status->label(), ENT_QUOTES, 'UTF-8') ?></span>
            <?php } ?>
        </span>
        <?php } ?>
    </h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Fecha</th>
                    <th>Tipo comp.</th>
                    <th>No. comp.</th>
                    <th>CC</th>
                    <th>Tercero</th>
                    <th>Detalle</th>
                    <?php if ($hasBalances) { ?>
                    <th>Saldo anterior</th>
                    <?php } ?>
                    <th>Débito</th>
                    <th>Crédito</th>
                    <?php if ($hasBalances) { ?>
                    <th>Saldo final</th>
                    <?php } ?>
                    <th><?= htmlspecialchars($source->crossedLabel(), ENT_QUOTES, 'UTF-8') ?></th>
                    <th>Valor</th>
                    <th>Diferencia</th>
                </tr>
            </thead>
            <tbody v-if="arrDocumentos">
                <tr v-for="(fila, index) in arrFilasVisibles" :key="index" class="fila-comparacion"
                    :class="[claseEstado(fila.status), { 'fila-resaltada': objResaltadas[index], 'cursor-pointer': fila.voucher_category !== '' }]"
                    :title="fila.voucher_category !== '' ? 'Doble clic para ver el comprobante' : null"
                    @click="alternarCruzados(fila)"
                    @dblclick="abrirComprobante(fila)">
                    <td class="text-center text-nowrap">{{ fila.date_formatted }}</td>
                    <td>{{ textoOracion(fila.voucher_type_label) }}</td>
                    <td class="text-center text-nowrap">{{ fila.voucher_number }}</td>
                    <td class="text-center">{{ fila.cost_center }}</td>
                    <td>{{ fila.third_party_name }}</td>
                    <td>{{ textoOracion(fila.detail) }}</td>
                    <?php if ($hasBalances) { ?>
                    <td class="text-right text-nowrap">${{ fila.balance_before_formatted }}</td>
                    <?php } ?>
                    <td class="text-right text-nowrap">${{ fila.debit_formatted }}</td>
                    <td class="text-right text-nowrap">${{ fila.credit_formatted }}</td>
                    <?php if ($hasBalances) { ?>
                    <td class="text-right text-nowrap">${{ fila.balance_after_formatted }}</td>
                    <?php } ?>
                    <template v-if="fila.is_crossed">
                        <td class="text-center" @mouseover="resaltarCruzados(fila, true)" @mouseout="resaltarCruzados(fila, false)">{{ fila.crossed_numbers }}</td>
                        <td class="text-right text-nowrap">${{ fila.amount_formatted }}</td>
                        <td class="text-right text-nowrap">${{ fila.difference_formatted }}</td>
                    </template>
                    <template v-else>
                        <td class="text-center">-</td>
                        <td class="text-center">-</td>
                        <td class="text-center">-</td>
                    </template>
                </tr>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="<?= $columnCount ?>" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ arrDocumentos.length }} movimientos…</td>
                </tr>
            </tbody>
        </table>
        <p v-if="arrDocumentos && arrDocumentos.length == 0" class="text-center fw-normal"><?= htmlspecialchars($source->emptyMessage(), ENT_QUOTES, 'UTF-8') ?></p>
    </div>
<?php footerAdmin($data); ?>
