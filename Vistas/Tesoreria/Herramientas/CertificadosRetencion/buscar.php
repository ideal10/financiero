<?php
/**
 * Certificados de retención > Buscar: el historial de los expedidos. Datos y
 * métodos: assets/js/utils/buscador.js y
 * assets/js/Tesoreria/Herramientas/certificados_retencion.js.
 *
 * @var array<string, mixed> $data
 */
use Modules\Tesoreria\CertificadoRetencion\CertificadoRetencionDetail;
use Modules\Tesoreria\CertificadoRetencion\TipoRetencion;

headerAdmin(['seccion' => 'Tesorería › Herramientas'] + $data);
$tipos = [];
foreach (TipoRetencion::options() as $valor => $nombre) {
    $tipos[] = ['code' => $valor, 'name' => $nombre];
}
$busqueda = [
    'numero' => 'N.º de certificado',
    'texto' => ['Tercero o retención', 'Documento, nombre, retención o quien lo expidió'],
    'valor' => 'Total retenido',
    'todos' => 'Todos',
    'estados' => CertificadoRetencionDetail::STATUSES,
    'filtros' => [
        ['campo' => 'obligacion', 'nombre' => 'N.º de obligación'],
        ['campo' => 'tipo', 'nombre' => 'Tipo', 'opciones' => $tipos, 'codigos' => false],
    ],
];
?>
    <p class="nota-ayuda">Abra un certificado con doble clic en la fila para verlo o imprimirlo otra vez. Las fechas son las de expedición. El número busca solo ese certificado; el texto y la obligación buscan en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Certificados <span class="panel-formulario__contador">{{ intTotal }}</span> · Retenido en los vigentes: ${{ $formatNumber(objEstados.S?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th>Tercero</th>
                    <th style="width: 1%">Tipo</th>
                    <th style="width: 1%">Periodo</th>
                    <th style="width: 1%">Total retenido</th>
                    <th>Expedido por</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir el certificado" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.third_party }}<div class="celda-secundaria">{{ data.third_party_name }}</div></td>
                    <td class="text-center">{{ data.type_label }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.from) }} al {{ fechaCorta(data.until) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td>{{ data.user || '—' }}</td>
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
