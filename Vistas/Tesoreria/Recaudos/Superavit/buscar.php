<?php
/**
 * Superávit fiscal > Buscar. Datos y métodos: assets/js/utils/buscador.js y
 * assets/js/Tesoreria/Recaudos/superavit.js.
 *
 * @var array<string, mixed> $data  fuentes: las del filtro
 */
use Modules\Tesoreria\Superavit\SuperavitDetail;

headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
$busqueda = [
    'numero' => 'N.º de superávit',
    'texto' => ['Concepto o acto', 'Concepto o nombre del acto administrativo'],
    'valor' => 'Valor',
    'todos' => 'Todos',
    'estados' => SuperavitDetail::STATUSES,
    'filtros' => [
        ['campo' => 'acto', 'nombre' => 'N.º del acto'],
        ['campo' => 'fuente', 'nombre' => 'Fuente', 'opciones' => $data['fuentes']],
    ],
];
?>
    <p class="nota-ayuda">Abra un superávit con doble clic en la fila. El número busca solo ese superávit, sin los demás filtros; el texto y el número del acto buscan en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Superávit <span class="panel-formulario__contador">{{ intTotal }}</span> · Activos: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Anulados: ${{ $formatNumber(objEstados.N?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th>Acto administrativo</th>
                    <th>Concepto</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir el superávit" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.agreement_label || '—' }}<div class="celda-secundaria">{{ data.agreement_name }}</div></td>
                    <td>{{ data.concept }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="6" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
