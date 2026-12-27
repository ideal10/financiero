<?php
/**
 * Obligaciones > Buscar. Datos y métodos: assets/js/utils/buscador.js y
 * assets/js/Tesoreria/Pagos/obligaciones.js.
 *
 * @var array<string, mixed> $data
 */
use Modules\Tesoreria\Obligacion\ObligacionDetail;
use Modules\Tesoreria\Obligacion\ObligacionSearch;

headerAdmin(['seccion' => 'Tesorería › Pago'] + $data);
$busqueda = [
    'numero' => 'N.º de obligación',
    'texto' => ['Tercero o concepto', 'Documento, nombre o concepto'],
    'valor' => 'Valor o neto',
    'todos' => 'Todas',
    'estados' => ObligacionDetail::STATUSES,
    'filtros' => [
        ['campo' => 'rp', 'nombre' => 'N.º de RP'],
        ['campo' => 'egreso', 'nombre' => 'N.º de egreso'],
        ['campo' => 'clase', 'nombre' => 'Mostrar solo', 'codigos' => false, 'opciones' => array_map(
            static fn (string $code, string $name): array => ['code' => $code, 'name' => $name],
            array_keys(ObligacionSearch::KINDS),
            ObligacionSearch::KINDS,
        )],
    ],
];
?>
    <p class="nota-ayuda">Abra una obligación con doble clic en la fila. El número busca solo esa obligación, sin los demás filtros; el texto, el RP y el egreso buscan en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Obligaciones <span class="panel-formulario__contador">{{ intTotal }}</span> · Pendientes de pago: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Con pago parcial: ${{ $formatNumber(objEstados.A?.amount ?? 0) }} · Pagadas: ${{ $formatNumber(objEstados.P?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th style="width: 1%">RP</th>
                    <th>Tercero</th>
                    <th>Concepto</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Neto a pagar</th>
                    <th style="width: 1%">Egreso</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir la obligación" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-center">{{ data.rp }}</td>
                    <td>{{ data.third_party_name || 'El tercero ya no existe' }}<div class="celda-secundaria">{{ data.third_party }}</div></td>
                    <td>{{ data.concept }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.net) }}<div v-if="data.status === 'A'" class="celda-secundaria">Falta ${{ $formatNumber(data.balance) }}</div></td>
                    <td class="text-center">{{ data.payment }}</td>
                    <td class="text-center text-nowrap"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="9" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
