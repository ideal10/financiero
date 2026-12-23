<?php
/**
 * Solicitud de proyecto > Buscar. Datos y métodos: assets/js/utils/buscador.js y
 * assets/js/Planeacion/Procesos/solicitud_proyecto_buscar.js.
 *
 * @var array<string, mixed> $data  areas y programas: los de los filtros
 */
use Modules\Planeacion\SolicitudProyecto\EstadoSolicitud;

headerAdmin(['seccion' => 'Planeación › Ciclo de proyecto'] + $data);
$busqueda = [
    'numero' => 'N.º de solicitud',
    'texto' => ['Objeto o proyecto', 'Objeto, BPIN o nombre del proyecto'],
    'valor' => 'Valor',
    'todos' => 'Todas',
    'estados' => EstadoSolicitud::nombres(),
    'filtros' => [
        ['campo' => 'certificado', 'nombre' => 'N.º de certificado'],
        ['campo' => 'area', 'nombre' => 'Área', 'opciones' => $data['areas']],
        ['campo' => 'programa', 'nombre' => 'Programa', 'opciones' => $data['programas']],
    ],
];
?>
    <p class="nota-ayuda">Abra una solicitud con doble clic en la fila o con el lápiz; allí se anula. El número busca solo esa solicitud, sin los demás filtros; el texto y el certificado buscan en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Solicitudes <span class="panel-formulario__contador">{{ intTotal }}</span> · Por certificar: {{ dinero(objEstados.S?.amount ?? 0) }} · Certificadas: {{ dinero(objEstados.A?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th style="width: 1%">Vence</th>
                    <th>Objeto</th>
                    <th>Área</th>
                    <th style="width: 1%">Certificado</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir la solicitud" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.due_date) }}</td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.area }}</td>
                    <td class="text-center text-nowrap">{{ data.certificate === null ? '—' : data.certificate + ' de ' + data.certificate_year }}</td>
                    <td class="text-right text-nowrap">{{ dinero(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center gap-1">
                            <app-button size="sm" btn="pdf" title="Imprimir la solicitud" aria-label="Imprimir la solicitud" @click="imprimir(data.number)"></app-button>
                            <app-button size="sm" btn="editar" title="Abrir la solicitud" aria-label="Abrir la solicitud" @click="abrir(data.number)"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="9" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
