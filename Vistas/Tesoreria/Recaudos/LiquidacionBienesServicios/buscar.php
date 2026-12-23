<?php
/**
 * Liquidación bienes y servicios > Buscar. Datos y métodos:
 * assets/js/utils/buscador.js y
 * assets/js/Tesoreria/Recaudos/liquidacion_bienes_servicios_buscar.js.
 */
use Modules\Tesoreria\BienesServicios\LiquidacionSearch;

headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
$busqueda = [
    'numero' => 'N.º de liquidación',
    'texto' => ['Contribuyente o concepto', 'Documento, nombre o concepto'],
    'valor' => 'Total con IVA',
    'todos' => 'Todas',
    'estados' => LiquidacionSearch::STATUSES,
    'filtros' => [
        ['campo' => 'recaudo', 'nombre' => 'N.º de recaudo'],
    ],
];
?>
    <p class="nota-ayuda">Abra una liquidación con doble clic en la fila. El número busca solo esa liquidación, sin los demás filtros; el texto y el recaudo buscan en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Liquidaciones <span class="panel-formulario__contador">{{ intTotal }}</span> · Pendiente de recaudo: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Recaudado: ${{ $formatNumber(objEstados.P?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th>Concepto</th>
                    <th>Contribuyente</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">IVA</th>
                    <th style="width: 1%">Total</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir la liquidación" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.third_party }}<div class="celda-secundaria">{{ data.third_party_name }}</div></td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.vat) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.total) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status, data.collection)">{{ data.status_label }}</span><div v-if="data.collection" class="celda-secundaria text-nowrap">Recaudo {{ data.collection }}</div></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="8" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
