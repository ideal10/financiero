<?php
/**
 * Identificar recaudo por clasificar > Buscar. Datos y métodos:
 * assets/js/utils/buscador.js y assets/js/Tesoreria/Recaudos/identificar_recaudo.js.
 *
 * @var array<string, mixed> $data  cuentas: las bancarias del filtro
 */
use Modules\Tesoreria\RecaudoPorClasificar\Identificacion\IdentificacionDetail;

headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
$busqueda = [
    'numero' => 'N.º de ingreso',
    'texto' => ['Contribuyente o concepto', 'Documento, nombre o concepto'],
    'valor' => 'Valor',
    'todos' => 'Todos',
    'estados' => IdentificacionDetail::STATUSES,
    'filtros' => [
        ['campo' => 'recaudo', 'nombre' => 'N.º de recaudo'],
        ['campo' => 'cuenta', 'nombre' => 'Cuenta bancaria', 'opciones' => $data['cuentas']],
    ],
];
?>
    <p class="nota-ayuda">Abra un ingreso con doble clic en la fila. El número busca solo ese ingreso, sin los demás filtros; el texto y el recaudo por clasificar buscan en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Ingresos identificados <span class="panel-formulario__contador">{{ intTotal }}</span> · Activos: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Anulados: ${{ $formatNumber(objEstados.N?.amount ?? 0) }} · Reversados: ${{ $formatNumber(objEstados.R?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Recaudo</th>
                    <th style="width: 1%">Fecha</th>
                    <th>Concepto</th>
                    <th>Contribuyente</th>
                    <th style="width: 1%">Cuenta bancaria</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir el ingreso" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center">{{ data.collection }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.third_party }}<div class="celda-secundaria">{{ data.third_party_name }}</div></td>
                    <td class="text-center">{{ data.bank_account_number }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ nombreEstado(data.status) }}</span></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="8" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
