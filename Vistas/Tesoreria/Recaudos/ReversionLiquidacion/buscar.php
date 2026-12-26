<?php
/**
 * Reversión de liquidación > Buscar. Datos y métodos:
 * assets/js/utils/buscador.js y assets/js/Tesoreria/Recaudos/reversion_liquidacion.js.
 *
 * @var array<string, mixed> $data  vigencias: los años de las liquidaciones reversadas
 */
headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
require __DIR__.'/_rutas.php';
$busqueda = [
    'numero' => 'N.º de liquidación',
    'texto' => ['Tercero o concepto', 'Documento, nombre, concepto o motivo'],
    'valor' => 'Valor',
    'estados' => [],
    'filtros' => [
        ['campo' => 'vigencia', 'nombre' => 'Vigencia liquidación', 'opciones' => $data['vigencias']],
    ],
];
?>
    <p class="nota-ayuda">Abra una reversión con doble clic en la fila. El número busca solo esa liquidación, sin los demás filtros; el texto busca en todas las fechas. Las fechas son las de la reversión. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Liquidaciones reversadas <span class="panel-formulario__contador">{{ intTotal }}</span> · Total: ${{ $formatNumber(fltTotal) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Liquidación</th>
                    <th style="width: 1%">Liquidada</th>
                    <th style="width: 1%">Reversada</th>
                    <th>Motivo de la reversión</th>
                    <th>Concepto de la liquidación</th>
                    <th>Tercero</th>
                    <th style="width: 1%">Valor</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir la reversión" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.reversal_date) }}</td>
                    <td>{{ data.reversal_concept }}</td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.third_party }}<div class="celda-secundaria">{{ data.third_party_name }}</div></td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="7" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
