<?php
/**
 * Recaudo de ingresos internos > Buscar, también para Reflejar documentos.
 * Datos y métodos: assets/js/utils/buscador.js y
 * assets/js/Tesoreria/Recaudos/recaudo_ingresos_internos.js.
 *
 * @var array<string, mixed> $data  reflejar: si cada fila lleva el botón Reflejar; cuentas: las del filtro
 */
use Modules\Tesoreria\IngresosInternos\Recaudo;

headerAdmin(['seccion' => ($data['reflejar'] ?? false) ? 'Contabilidad › Reflejar documentos' : 'Tesorería › Recaudo'] + $data);
$busqueda = [
    'numero' => 'N.º de recaudo',
    'texto' => ['Tercero o concepto', 'Documento, nombre o concepto'],
    'valor' => 'Valor',
    'todos' => 'Todos',
    'estados' => Recaudo::STATUSES,
    'filtros' => [
        ['campo' => 'liquidacion', 'nombre' => 'N.º de liquidación'],
        ['campo' => 'cuenta', 'nombre' => 'Recaudado en', 'opciones' => $data['cuentas']],
    ],
];
$columnas = $data['reflejar'] ? 9 : 8;
?>
    <p class="nota-ayuda">Abra un recaudo con doble clic en la fila. El número busca solo ese recaudo, sin los demás filtros; el texto y la liquidación buscan en todas las fechas.<?= $data['reflejar'] ? '' : ' El Excel lleva todas las páginas de la última búsqueda.' ?></p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Recaudos <span class="panel-formulario__contador">{{ intTotal }}</span> · Activos: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Anulados: ${{ $formatNumber(objEstados.N?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th style="width: 1%">Liquidación</th>
                    <th>Concepto</th>
                    <th>Tercero</th>
                    <th class="text-nowrap" style="width: 1%">Medio de pago</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Estado</th>
<?php if ($data['reflejar']) { ?>
                    <th style="width: 1%">Opciones</th>
<?php } ?>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir el recaudo" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-center">{{ data.settlement }}</td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.third_party }}<div class="celda-secundaria">{{ data.third_party_name }}</div></td>
                    <td class="text-center">{{ data.payment }}<div class="celda-secundaria text-nowrap">Cuenta {{ data.account }}</div></td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
<?php if ($data['reflejar']) { ?>
                    <td class="text-center"><button v-if="data.status !== 'N'" type="button" class="btn btn-sm btn-primary" @click="reflejar(data.number)" @dblclick.stop>Reflejar</button></td>
<?php } ?>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="<?= $columnas ?>" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
