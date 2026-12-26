<?php
/**
 * Recibo de caja > Buscar. Datos y métodos: assets/js/utils/buscador.js y
 * assets/js/Tesoreria/Recaudos/recibo_caja.js.
 *
 * @var array<string, mixed> $data  cuentas: las del filtro
 */
use Modules\Tesoreria\CambioBanco\TipoRecibo;
use Modules\Tesoreria\ReciboCaja\ReciboCajaDetail;

headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
$busqueda = [
    'numero' => 'N.º de recibo',
    'texto' => ['Contribuyente, concepto o código catastral', 'Documento, nombre, concepto o código'],
    'valor' => 'Valor',
    'todos' => 'Todos',
    'estados' => ReciboCajaDetail::STATUSES,
    'filtros' => [
        ['campo' => 'liquidacion', 'nombre' => 'N.º de liquidación'],
        ['campo' => 'tipo', 'nombre' => 'Tipo de recaudo', 'opciones' => array_map(static fn (TipoRecibo $tipo): array => ['code' => $tipo->value, 'name' => $tipo->label()], TipoRecibo::cases())],
        ['campo' => 'cuenta', 'nombre' => 'Recaudado en', 'opciones' => $data['cuentas']],
    ],
];
?>
    <p class="nota-ayuda">Abra un recibo con doble clic en la fila; desde allí se anula. El número busca solo ese recibo, sin los demás filtros; el texto y la liquidación buscan en todas las fechas. El Excel lleva todas las páginas de la última búsqueda; el CSV, la página que ve.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Recibos de caja <span class="panel-formulario__contador">{{ intTotal }}</span> · Activos: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Anulados: ${{ $formatNumber(objEstados.N?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th style="width: 1%">Recaudo</th>
                    <th style="width: 1%">Liquidación</th>
                    <th>Concepto</th>
                    <th>Contribuyente</th>
                    <th style="width: 1%">Cuenta</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': data.number === strMarcado }" title="Doble clic para abrir el recibo" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-nowrap">{{ data.type_label }}</td>
                    <td class="text-center">{{ data.settlement }}</td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.third_party || '—' }}<div class="celda-secundaria">{{ data.third_party_name }}</div></td>
                    <td class="text-center">{{ data.account || '—' }}</td>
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
