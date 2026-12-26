<?php
/**
 * Cierre de caja > Buscar. Datos y métodos: assets/js/utils/buscador.js y
 * assets/js/Tesoreria/Recaudos/cierre_caja.js.
 *
 * @var array<string, mixed> $data
 */
use Modules\Tesoreria\CierreCaja\CierreCajaDetail;
use Modules\Tesoreria\CierreCaja\CierreCajaSearch;

headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
$conteos = [];
foreach (CierreCajaSearch::BALANCES as $valor => $nombre) {
    $conteos[] = ['code' => (string) $valor, 'name' => $nombre];
}
$busqueda = [
    'numero' => 'N.º de cierre',
    'texto' => ['Observación o ingreso', 'Observación, ingreso o quien lo hizo'],
    'valor' => 'Valor recaudado',
    'todos' => 'Todos',
    'estados' => CierreCajaDetail::STATUSES,
    'filtros' => [['campo' => 'conteo', 'nombre' => 'Conteo', 'opciones' => $conteos, 'codigos' => false]],
];
?>
    <p class="nota-ayuda">Abra un cierre con doble clic en la fila. Las fechas son las del día cerrado. El número busca solo ese cierre, sin los demás filtros; el texto busca en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Cierres de caja <span class="panel-formulario__contador">{{ intTotal }}</span> · Recaudado: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Anulados: ${{ $formatNumber(objEstados.N?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Día cerrado</th>
                    <th>Hecho por</th>
                    <th>Observación</th>
                    <th style="width: 1%">En caja</th>
                    <th style="width: 1%">En bancos</th>
                    <th style="width: 1%">Recaudado</th>
                    <th style="width: 1%">Contado</th>
                    <th style="width: 1%">Diferencia</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir el cierre" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.user || '—' }}<div class="celda-secundaria">{{ fechaCorta(data.recorded_on) }}</div></td>
                    <td>{{ data.observation || '—' }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.cash) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.bank) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.collected) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.counted) }}</td>
                    <td class="text-right text-nowrap" :class="{ 'text-danger': data.difference !== 0 }">${{ $formatNumber(data.difference) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="10" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
