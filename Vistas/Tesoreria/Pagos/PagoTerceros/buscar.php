<?php
/**
 * Pago de recaudo a terceros > Buscar; también es la lista de Reflejar
 * documentos. Datos y métodos: assets/js/utils/buscador.js y
 * assets/js/Tesoreria/Pagos/pago_terceros.js.
 *
 * @var array<string, mixed> $data  cuentas y pagados: las opciones de los filtros; reflejar
 */
use Modules\Tesoreria\PagoTerceros\PagoTercerosDetail;

headerAdmin(['seccion' => str_starts_with($data['titulo_pagina'], 'Reflejar') ? 'Contabilidad › Reflejar documentos' : 'Tesorería › Pagos'] + $data);
$columnas = $data['reflejar'] ? 9 : 8;
$busqueda = [
    'numero' => 'N.º de pago',
    'texto' => ['Tercero, concepto o cheque', 'Tercero, concepto, cheque o transferencia'],
    'valor' => 'Valor pagado',
    'todos' => 'Todos',
    'estados' => PagoTercerosDetail::STATUSES,
    'filtros' => [
        ['campo' => 'documento', 'nombre' => 'Orden o liquidación'],
        ['campo' => 'cuenta', 'nombre' => 'Cuenta de la que salió', 'opciones' => $data['cuentas']],
        ['campo' => 'pagado', 'nombre' => 'Retención o ingreso', 'opciones' => $data['pagados'], 'codigos' => false],
    ],
];
?>
    <p class="nota-ayuda">Abra un pago con doble clic en la fila. El número busca solo ese pago, sin los demás filtros; el texto y la orden o liquidación que se pagó buscan en todas las fechas.<?= str_starts_with($data['titulo_pagina'], 'Reflejar') ? '' : ' El Excel lleva todas las páginas de la última búsqueda.' ?></p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Pagos <span class="panel-formulario__contador">{{ intTotal }}</span> · Activos: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Anulados: ${{ $formatNumber(objEstados.N?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th style="width: 1%">Periodo pagado</th>
                    <th>Tercero</th>
                    <th>Concepto</th>
                    <th>Forma de pago</th>
                    <th class="text-nowrap" style="width: 1%">Valor pagado</th>
                    <th style="width: 1%">Estado</th>
<?php if ($data['reflejar']) { ?>
                    <th style="width: 1%">Opciones</th>
<?php } ?>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir el pago" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-center text-nowrap">{{ data.from ? fechaCorta(data.from) : '—' }}<div v-if="data.to" class="celda-secundaria">{{ fechaCorta(data.to) }}</div></td>
                    <td>{{ data.third_party_name || data.third_party }}<div class="celda-secundaria">{{ data.third_party }}</div></td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.payment }} {{ data.document }}<div class="celda-secundaria">{{ data.account }}</div></td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
<?php if ($data['reflejar']) { ?>
                    <td class="text-center"><button v-if="data.status === 'S'" type="button" class="btn btn-sm btn-primary" @click="reflejar(data.number)" @dblclick.stop>Reflejar</button></td>
<?php } ?>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="<?= $columnas ?>" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
