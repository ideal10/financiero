<?php
/**
 * Legalización de comisión > Buscar. Datos y métodos: assets/js/utils/buscador.js
 * y assets/js/Tesoreria/Pagos/legalizacion_comision.js.
 *
 * @var array<string, mixed> $data  conceptos: los del filtro
 */
use Modules\Tesoreria\LegalizacionComision\LegalizacionComisionDetail;

headerAdmin(['seccion' => 'Tesorería › Pagos'] + $data);
$busqueda = [
    'numero' => 'N.º de legalización',
    'texto' => ['Beneficiario, tercero o detalle', 'Documento, nombre o detalle'],
    'valor' => 'Valor legalizado',
    'todos' => 'Todas',
    'estados' => LegalizacionComisionDetail::STATUSES,
    'filtros' => [
        ['campo' => 'obligacion', 'nombre' => 'N.º de obligación'],
        ['campo' => 'concepto', 'nombre' => 'Concepto', 'opciones' => $data['conceptos']],
    ],
];
?>
    <p class="nota-ayuda">Abra una legalización con doble clic en la fila. El número busca solo esa, sin los demás filtros; el texto y la obligación buscan en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Legalizaciones <span class="panel-formulario__contador">{{ intTotal }}</span> · Activas: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Anuladas: ${{ $formatNumber(objEstados.N?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th style="width: 1%">Obligación</th>
                    <th>Beneficiario</th>
                    <th>Detalle</th>
                    <th style="width: 1%">Anexos</th>
                    <th class="text-nowrap" style="width: 1%">Por legalizar</th>
                    <th style="width: 1%">Legalizado</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir la legalización" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-center">{{ data.obligation }}</td>
                    <td>{{ data.third_party_name || data.third_party }}<div class="celda-secundaria">{{ data.third_party }}</div></td>
                    <td>{{ data.detail }}</td>
                    <td class="text-center">{{ data.attachments || '—' }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.settleable) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ nombreEstado(data.status) }}</span></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="9" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
