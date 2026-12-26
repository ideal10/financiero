<?php
/**
 * Consignaciones > Buscar. Datos y métodos: assets/js/utils/buscador.js y
 * assets/js/Tesoreria/Traslados/consignaciones.js.
 *
 * @var array<string, mixed> $data  cuentas: las bancarias del filtro
 */
use Modules\Tesoreria\Consignacion\ConsignacionDetail;

headerAdmin(['seccion' => 'Tesorería › Traslados'] + $data);
$busqueda = [
    'numero' => 'N.º de documento',
    'texto' => ['Concepto o banco', 'Concepto, n.º de consignación, cuenta o banco'],
    'valor' => 'Valor',
    'todos' => 'Todas',
    'estados' => ConsignacionDetail::STATUSES,
    'filtros' => [['campo' => 'cuenta', 'nombre' => 'Cuenta bancaria', 'opciones' => $data['cuentas']]],
];
?>
    <p class="nota-ayuda">Abra una consignación con doble clic en la fila. El número del documento busca solo ese, sin los demás filtros; el texto busca en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Consignaciones <span class="panel-formulario__contador">{{ intTotal }}</span> · Activas: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Anuladas: ${{ $formatNumber(objEstados.N?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th>Concepto</th>
                    <th>N.º de consignación</th>
                    <th>Cuenta bancaria</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir la consignación" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.transactions }}</td>
                    <td>{{ data.accounts }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="7" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
