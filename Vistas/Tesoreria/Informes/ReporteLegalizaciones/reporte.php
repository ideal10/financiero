<?php
/**
 * Reporte de legalizaciones de comisión. Datos y métodos: assets/js/utils/buscador.js
 * y assets/js/Tesoreria/Informes/reporte_legalizaciones.js.
 */
use Modules\Tesoreria\ReporteLegalizaciones\Comision;

headerAdmin(['seccion' => true] + $data);
$busqueda = [
    'numero' => 'N.º de obligación',
    'texto' => ['Beneficiario o concepto', 'Documento, nombre o concepto'],
    'valor' => 'Valor neto',
    'todos' => 'Todas',
    'estados' => Comision::STATUSES,
    'filtros' => [
        ['campo' => 'legalizacion', 'nombre' => 'N.º de legalización'],
        ['campo' => 'devolucion', 'nombre' => 'N.º de devolución'],
    ],
];
?>
    <p class="nota-ayuda">Saldo = valor neto de la obligación (sin retenciones) − legalizado − devuelto. Las fechas son las de la obligación; los números y el texto buscan en todas. Doble clic en la fila abre la obligación.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Comisiones <span class="panel-formulario__contador">{{ intTotal }}</span> · Saldo: ${{ $formatNumber(objTotales.balance) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Obligación</th>
                    <th style="width: 1%">Fecha</th>
                    <th>Beneficiario</th>
                    <th>Concepto</th>
                    <th class="text-nowrap" style="width: 1%">Valor neto</th>
                    <th style="width: 1%">Legalizado</th>
                    <th style="width: 1%">Devuelto</th>
                    <th style="width: 1%">Saldo</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" title="Doble clic para abrir la obligación" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.third_party_name || data.third_party }}<div class="celda-secundaria">{{ data.third_party }}</div></td>
                    <td>{{ data.purpose }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.net) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.settled) }}
                        <div v-for="documento in data.settlements" :key="documento.number" class="celda-secundaria"><a :href="urlLegalizacion + documento.number" target="_blank" :title="'Abrir la legalización: $' + $formatNumber(documento.value)">N.º {{ documento.number }}</a> · {{ fechaCorta(documento.date) }}</div>
                    </td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.refunded) }}
                        <div v-for="documento in data.refunds" :key="documento.number" class="celda-secundaria"><a :href="urlDevolucion + documento.number" target="_blank" :title="'Abrir la devolución: $' + $formatNumber(documento.value)">N.º {{ documento.number }}</a> · {{ fechaCorta(documento.date) }}</div>
                    </td>
                    <td class="text-right text-nowrap fw-bold">${{ $formatNumber(data.balance) }}</td>
                    <td class="text-center text-nowrap"><span class="badge" :class="estados[data.status].clase">{{ estados[data.status].texto }}</span></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="9" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrData.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold">
                    <td colspan="4" class="text-right">Totales de la búsqueda:</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(objTotales.net) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(objTotales.settled) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(objTotales.refunded) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(objTotales.balance) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
