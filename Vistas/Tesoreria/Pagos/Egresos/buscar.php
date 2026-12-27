<?php
/**
 * Egresos > Buscar. Datos y métodos: assets/js/utils/buscador.js y
 * assets/js/Tesoreria/Pagos/egresos.js.
 *
 * @var array<string, mixed> $data  cuentas: las del filtro
 */
use Modules\Tesoreria\Egreso\EgresoDetail;
use Modules\Tesoreria\Egreso\FormaPago;

headerAdmin(['seccion' => 'Tesorería › Pago'] + $data);
$busqueda = [
    'numero' => 'N.º de egreso',
    'texto' => ['Beneficiario o concepto', 'Documento, nombre o concepto'],
    'valor' => 'Valor o neto',
    'todos' => 'Todos',
    'estados' => EgresoDetail::STATUSES,
    'filtros' => [
        ['campo' => 'orden', 'nombre' => 'N.º de obligación'],
        ['campo' => 'documento', 'nombre' => 'Cheque o transf.'],
        ['campo' => 'forma', 'nombre' => 'Forma de pago', 'codigos' => false, 'opciones' => array_map(
            static fn (string $code, string $name): array => ['code' => $code, 'name' => $name],
            array_keys(FormaPago::LABELS),
            FormaPago::LABELS,
        )],
        ['campo' => 'cuenta', 'nombre' => 'Cuenta de donde salió', 'opciones' => $data['cuentas']],
    ],
];
?>
    <p class="nota-ayuda">Abra un egreso con doble clic en la fila. El número busca solo ese egreso, sin los demás filtros; el texto, la obligación y el cheque o transferencia buscan en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Egresos <span class="panel-formulario__contador">{{ intTotal }}</span> · Neto de los activos: ${{ $formatNumber(objEstados.S?.amount ?? 0) }} · Anulados: ${{ $formatNumber(objEstados.N?.amount ?? 0) }} · Reversados: ${{ $formatNumber(objEstados.R?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th style="width: 1%">Obligación</th>
                    <th>Beneficiario</th>
                    <th>Concepto</th>
                    <th style="width: 1%">Forma de pago</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Neto pagado</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir el egreso" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-center">{{ data.order }}<div v-if="data.is_partial" class="celda-secundaria">Pago parcial</div></td>
                    <td>{{ data.third_party_name || 'El tercero ya no existe' }}<div class="celda-secundaria">{{ data.third_party }}</div></td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.payment }}<div class="celda-secundaria">{{ data.document }}</div></td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.gross) }}</td>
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
