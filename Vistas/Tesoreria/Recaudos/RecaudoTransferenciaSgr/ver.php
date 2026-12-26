<?php
/**
 * Recaudo transferencia SGR > Ver, de solo consulta (se puede anular). Datos y
 * métodos: assets/js/Tesoreria/Recaudos/recaudo_transferencia_sgr.js.
 *
 * @var array<string, mixed> $data  periodo_abierto, entre otros
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Recaudo';
$campoValor = 'total';
$seccion = 'Tesorería › Recaudo';
$datosPropios = ['Destino' => "objDocumento.destination_label || '—'"];
require dirname(__DIR__, 2).'/_documento/identidad.php';

$tabla = static function (string $titulo, string $campo, string $total, string $columna, string $sinNombre, string $vacio): void { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2><?= $titulo ?> <span class="panel-formulario__contador">{{ objDocumento.<?= $campo ?>.length }}</span></h2>
                    </header>
                    <p v-if="!objDocumento.<?= $campo ?>.length" class="panel-formulario__vacio"><?= $vacio ?></p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th><?= $columna ?></th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in objDocumento.<?= $campo ?>" :key="index">
                                    <td>{{ linea.code ?? linea.account }}<div class="celda-secundaria">{{ linea.name || '<?= $sinNombre ?>' }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.<?= $total ?>) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
<?php };
?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta{{ objDocumento.status !== 'S' ? ': está ' + objDocumento.status_label.toLowerCase() : '<?= $data['periodo_abierto'] ? ': si tiene un error, anúlelo y regístrelo otra vez' : ': su fecha está en un periodo cerrado' ?>' }}.</p>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del recaudo</h2></header>
                    <dl class="datos-rubro">
                        <div class="datos-rubro__completo"><dt>Contribuyente</dt><dd><strong>{{ objDocumento.third_party_name || '—' }}</strong><div v-if="objDocumento.third_party" class="celda-secundaria">CC/NIT {{ objDocumento.third_party }}</div></dd></div>
                        <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Cuenta bancaria</dt><dd>{{ objDocumento.bank.number || '—' }}<div class="celda-secundaria">{{ objDocumento.bank.holder_name }}{{ objDocumento.bank.account ? ' · Cuenta contable ' + objDocumento.bank.account : '' }}</div></dd></div>
                    </dl>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div><dt>Vigencia</dt><dd>{{ objDocumento.fiscal_year }}</dd></div>
                        <div><dt>Centro de costo</dt><dd>{{ conNombre(objDocumento.cost_center, objDocumento.cost_center_name) }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
                </section>
                <div class="paneles-formulario">
<?php
$tabla('Ingresos', 'lines', 'total', 'Fuente de recurso', 'Ya no está en el catálogo de fuentes', 'El recaudo no tiene ingresos.');
$tabla('Retenciones de ingresos propios', 'discounts', 'discounts_total', 'Retención', 'Ya no está en el catálogo de retenciones', 'No lleva retenciones.');
?>
                </div>
                <template v-if="objDocumento.budget.length">
<?php $tabla('Afectación presupuestal', 'budget', 'budget_total', 'Rubro', 'No está en el presupuesto de su vigencia', ''); ?>
                </template>
<?php require dirname(__DIR__, 2).'/_documento/contabilidad.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
