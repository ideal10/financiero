<?php
/**
 * Egreso no presupuestal > Buscar. Datos y métodos: assets/js/utils/buscador.js
 * y assets/js/Tesoreria/Pagos/egreso_no_presupuestal.js.
 *
 * @var array<string, mixed> $data  cuentas y pagados: las opciones de los filtros
 */
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestalDetail;

headerAdmin(['seccion' => 'Tesorería › Pagos'] + $data);
$busqueda = [
    'numero' => 'N.º de egreso',
    'texto' => ['Tercero, concepto o cheque', 'Tercero, concepto, cheque, transferencia o resolución'],
    'valor' => 'Valor',
    'todos' => 'Todos',
    'estados' => EgresoNoPresupuestalDetail::STATUSES,
    'filtros' => [
        ['campo' => 'cuenta', 'nombre' => 'Cuenta de la que salió', 'opciones' => $data['cuentas']],
        ['campo' => 'pagado', 'nombre' => 'Retención o ingreso', 'opciones' => $data['pagados']],
    ],
];
?>
    <p class="nota-ayuda">Abra un egreso con doble clic en la fila. El número busca solo ese, sin los demás filtros; el texto busca en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Egresos <span class="panel-formulario__contador">{{ intTotal }}</span> · Activos: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Anulados: ${{ $formatNumber(objEstados.N?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th>Tercero</th>
                    <th>Concepto</th>
                    <th>Forma de pago</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Neto pagado</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir el egreso" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.third_party_name || data.third_party }}<div class="celda-secundaria">{{ data.third_party }}</div></td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.payment }} {{ data.document }}<div class="celda-secundaria">{{ data.account }}</div></td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.net) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="8" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
