<?php
/**
 * Recaudo transferencia SGR > Buscar. Datos y métodos:
 * assets/js/utils/buscador.js y
 * assets/js/Tesoreria/Recaudos/recaudo_transferencia_sgr.js.
 *
 * @var array<string, mixed> $data  cuentas: las bancarias del filtro
 */
use Modules\Tesoreria\RecaudoTransferenciaSgr\NuevoRecaudoSgr;
use Modules\Tesoreria\RecaudoTransferenciaSgr\RecaudoSgrSearch;

headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
$busqueda = [
    'numero' => 'N.º de recaudo',
    'texto' => ['Contribuyente o concepto', 'Documento, nombre o concepto'],
    'valor' => 'Valor',
    'todos' => 'Todos',
    'estados' => RecaudoSgrSearch::STATUSES,
    'filtros' => [
        ['campo' => 'destino', 'nombre' => 'Destino', 'opciones' => array_map(static fn (string $codigo, string $nombre): array => ['code' => $codigo, 'name' => $nombre], array_keys(NuevoRecaudoSgr::DESTINATIONS), NuevoRecaudoSgr::DESTINATIONS)],
        ['campo' => 'cuenta', 'nombre' => 'Cuenta bancaria', 'opciones' => $data['cuentas']],
    ],
];
?>
    <p class="nota-ayuda">Abra un recaudo con doble clic en la fila. El número busca solo ese recaudo, sin los demás filtros; el texto busca en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Recaudos transferencia SGR <span class="panel-formulario__contador">{{ intTotal }}</span> · Activos: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Anulados: ${{ $formatNumber(objEstados.N?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th>Concepto</th>
                    <th>Contribuyente</th>
                    <th style="width: 1%">Destino</th>
                    <th style="width: 1%">Cuenta bancaria</th>
                    <th style="width: 1%">Retenciones</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir el recaudo" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.third_party || 'Sin contribuyente' }}<div class="celda-secundaria">{{ data.third_party_name }}</div></td>
                    <td class="text-center">{{ data.destination_label || '—' }}</td>
                    <td class="text-center">{{ data.bank_account_number }}</td>
                    <td class="text-right text-nowrap">{{ data.withheld ? '$' + $formatNumber(data.withheld) : '—' }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="9" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
