<?php
/**
 * Reporte de actividad ICA > Declaraciones > Buscar. Datos y métodos:
 * assets/js/utils/buscador.js y assets/js/Tesoreria/Informes/declaraciones_ica.js.
 *
 * @var array<string, mixed> $data  actividades y anios
 */
use Modules\Tesoreria\DeclaracionIca\EstadoDeclaracion;

headerAdmin(['seccion' => 'Tesorería › Informes'] + $data);
$busqueda = [
    'numero' => 'N.º de declaración',
    'texto' => ['Contribuyente', 'Documento o nombre'],
    'valor' => 'Valor a pagar',
    'todos' => 'Todas',
    'estados' => EstadoDeclaracion::labels(),
    'filtros' => [
        ['campo' => 'recibo', 'nombre' => 'N.º de recibo de caja'],
        ['campo' => 'anio', 'nombre' => 'Año gravable', 'opciones' => array_map(static fn (string $anio): array => ['code' => $anio, 'name' => ''], $data['anios'])],
        ['campo' => 'actividad', 'nombre' => 'Actividad', 'codigos' => false, 'opciones' => array_map(static fn (int|string $codigo, string $nombre): array => ['code' => (string) $codigo, 'name' => $nombre], array_keys($data['actividades']), $data['actividades'])],
    ],
];
?>
    <p class="nota-ayuda">Abra una declaración con doble clic en la fila. Las fechas son las de la declaración, no las del pago; el contribuyente y el recibo se buscan en todos los años. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Declaraciones <span class="panel-formulario__contador">{{ intTotal }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th style="width: 1%">Año gravable</th>
                    <th>Contribuyente</th>
                    <th style="width: 1%">Actividades (CIIU)</th>
                    <th style="width: 1%">Recibo de caja</th>
                    <th style="width: 1%">Valor a pagar</th>
                    <th style="width: 1%">Recibido</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir la declaración" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-center">{{ data.tax_year || '—' }}</td>
                    <td>{{ data.third_party }}<div class="celda-secundaria">{{ data.third_party_name || 'No está en Terceros' }}</div></td>
                    <td class="text-center">{{ data.activities || '—' }}</td>
                    <td class="text-center">{{ data.receipts || '—' }}<div v-if="data.installments > 1" class="celda-secundaria">{{ data.installments }} cuotas</div></td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.received) }}</td>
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
