<?php
/**
 * Recaudo por clasificar > Buscar. Datos y métodos:
 * assets/js/utils/buscador.js y
 * assets/js/Tesoreria/Recaudos/recaudo_por_clasificar.js.
 *
 * @var array<string, mixed> $data  cuentas: las bancarias del filtro
 */
use Modules\Tesoreria\RecaudoPorClasificar\RecaudoDetail;

headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
$busqueda = [
    'numero' => 'N.º de recaudo',
    'texto' => ['Contribuyente o concepto', 'Documento, nombre o concepto'],
    'valor' => 'Valor',
    'todos' => 'Todos',
    'estados' => RecaudoDetail::STATUSES,
    'filtros' => [
        ['campo' => 'identificacion', 'nombre' => 'N.º de identificación'],
        ['campo' => 'cuenta', 'nombre' => 'Cuenta bancaria', 'opciones' => $data['cuentas']],
    ],
];
?>
    <p class="nota-ayuda">Abra un recaudo con doble clic en la fila. El número busca solo ese recaudo, sin los demás filtros; el texto y el número de la identificación buscan en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Recaudos por clasificar <span class="panel-formulario__contador">{{ intTotal }}</span> · Pendientes: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Identificados: ${{ $formatNumber(objEstados.I?.amount ?? 0) }} · Anulados: ${{ $formatNumber(objEstados.N?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th>Concepto</th>
                    <th>Contribuyente</th>
                    <th style="width: 1%">Cuenta bancaria</th>
                    <th style="width: 1%">Identificado con</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir el recaudo" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.third_party }}<div class="celda-secundaria">{{ data.third_party_name }}</div></td>
                    <td class="text-center">{{ data.bank_account_number }}</td>
                    <td class="text-center"><a v-if="data.identification" :href="urlIdentificado + data.identification" title="Abrir el ingreso identificado" @dblclick.stop>{{ data.identification }}</a></td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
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
