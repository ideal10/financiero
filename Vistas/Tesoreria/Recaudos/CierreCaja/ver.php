<?php
/**
 * Cierre de caja > Ver: lo contado contra lo recaudado, como se guardó, y los
 * recibos del día como están hoy. Datos y métodos:
 * assets/js/Tesoreria/Recaudos/cierre_caja.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Cierre';
$campoValor = 'collected';
$seccion = 'Tesorería › Recaudo';
$datosPropios = ['Hecho el' => 'fechaCorta(objDocumento.recorded_on)', 'Diferencia' => "'$' + \$formatNumber(objDocumento.difference)"];
require dirname(__DIR__, 2).'/_documento/identidad.php';
$filas = [
    'Billetes' => ['bills', ''],
    'Monedas' => ['coins', ''],
    'Cheques' => ['checks', ''],
    'Total en caja' => ['counted_cash', 'cash'],
    'Consignaciones (bancos)' => ['deposits', 'bank'],
];
?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">{{ objDocumento.status === 'S' ? 'Un cierre no se edita: si está mal, anúlelo y haga otro para ese día.' : 'Solo consulta: está anulado. El día se puede cerrar otra vez.' }}</p>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <p v-if="isDesactualizado" class="nota-ayuda nota-ayuda--alerta" role="alert">Los recibos de ese día suman hoy ${{ $formatNumber(objDia.total) }} y el cierre se guardó con ${{ $formatNumber(objDocumento.collected) }}: se registraron, cambiaron o anularon recibos después del cierre.</p>
                <p v-if="isDetalleIncompleto" class="nota-ayuda nota-ayuda--alerta" role="alert">El recaudo por ingreso que se guardó suma ${{ $formatNumber(objDocumento.incomes_total) }}, no el total del cierre: la pantalla anterior dejaba ingresos por fuera. Los recibos del día sí están completos.</p>
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Lo contado y lo recaudado</h2></header>
                        <div class="overflow-auto">
                            <table class="table fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th>Concepto</th>
                                        <th style="width: 1%">Contado</th>
                                        <th style="width: 1%">Recaudado</th>
                                        <th style="width: 1%">Diferencia</th>
                                    </tr>
                                </thead>
                                <tbody>
<?php foreach ($filas as $nombre => [$contado, $recaudado]) { ?>
                                    <tr<?= $recaudado === '' ? '' : ' class="fw-bold"' ?>>
                                        <td><?= $nombre ?></td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.<?= $contado ?>) }}</td>
<?php if ($recaudado === '') { ?>
                                        <td></td>
                                        <td></td>
<?php } else { ?>
                                        <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.<?= $recaudado ?>) }}</td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.<?= $contado ?> - objDocumento.<?= $recaudado ?>) }}</td>
<?php } ?>
                                    </tr>
<?php } ?>
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td class="text-right">Total:</td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.counted) }}</td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.collected) }}</td>
                                        <td class="text-right text-nowrap" :class="{ 'text-danger': objDocumento.difference !== 0 }">${{ $formatNumber(objDocumento.difference) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </section>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos del cierre</h2></header>
                        <dl class="datos-rubro">
                            <div><dt>Predial</dt><dd>${{ $formatNumber(objDocumento.property_tax) }}</dd></div>
                            <div><dt>Industria y comercio</dt><dd>${{ $formatNumber(objDocumento.industry) }}</dd></div>
                            <div><dt>Otros</dt><dd>${{ $formatNumber(objDocumento.other) }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Hecho por</dt><dd>{{ objDocumento.user || '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Observación</dt><dd>{{ objDocumento.observation || '—' }}</dd></div>
                        </dl>
                    </section>
                </div>
<?php require __DIR__.'/_recaudo.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
