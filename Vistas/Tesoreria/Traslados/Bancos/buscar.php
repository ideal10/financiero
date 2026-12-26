<?php
/**
 * Traslados bancarios > Buscar. Datos y métodos: assets/js/utils/buscador.js y
 * assets/js/Tesoreria/Traslados/traslados_bancos.js.
 *
 * @var array<string, mixed> $data  cuentas: las bancarias del filtro
 */
use Modules\Tesoreria\TrasladoBancario\TrasladoDetail;
use Modules\Tesoreria\TrasladoBancario\TrasladoSearch;

headerAdmin(['seccion' => 'Tesorería › Traslados'] + $data);
$busqueda = [
    'numero' => 'N.º de traslado',
    'texto' => ['Concepto, transacción o banco', 'Concepto, n.º de transacción, cuenta o banco'],
    'valor' => 'Valor',
    'todos' => 'Todos',
    'estados' => TrasladoDetail::STATUSES,
    'filtros' => [
        ['campo' => 'cuenta', 'nombre' => 'Cuenta bancaria', 'opciones' => $data['cuentas']],
        ['campo' => 'clase', 'nombre' => 'Clase', 'codigos' => false, 'opciones' => array_map(static fn (string $code, string $name): array => ['code' => $code, 'name' => $name], array_keys(TrasladoSearch::KINDS), TrasladoSearch::KINDS)],
    ],
];
?>
    <p class="nota-ayuda">Abra un traslado con doble clic en la fila. El número busca solo ese, sin los demás filtros; el texto busca en todas las fechas; la cuenta, si salió o entró dinero de ella. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Traslados <span class="panel-formulario__contador">{{ intTotal }}</span> · Activos: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Anulados: ${{ $formatNumber(objEstados.N?.amount ?? 0) }} · Reversados: ${{ $formatNumber(objEstados.R?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th>Concepto</th>
                    <th>N.º de transacción</th>
                    <th>Sale de</th>
                    <th>Entra a</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir el traslado" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.concept }}<div v-if="data.movement !== 'Interno'" class="celda-secundaria">{{ data.movement }}</div></td>
                    <td>{{ data.transactions }}</td>
                    <td>{{ data.origin }}</td>
                    <td>{{ data.destination }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="data.is_pending_return ? 'badge-warning' : claseEstado(data.status)">{{ data.is_pending_return ? 'SSF por devolver' : data.status_label }}</span></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="8" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
