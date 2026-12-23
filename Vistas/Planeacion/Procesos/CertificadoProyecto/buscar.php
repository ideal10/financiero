<?php
/**
 * Certificado de proyecto > Buscar. Datos y métodos: assets/js/utils/buscador.js y
 * assets/js/Planeacion/Procesos/certificado_proyecto_buscar.js.
 *
 * @var array<string, mixed> $data  areas y programas: los de los filtros
 */
use Modules\Planeacion\CertificadoProyecto\CertificadoProyecto;

headerAdmin(['seccion' => 'Planeación › Ciclo de proyecto'] + $data);
$busqueda = [
    'numero' => 'N.º de certificado',
    'texto' => ['Objeto o proyecto', 'Objeto, BPIN o nombre del proyecto'],
    'valor' => 'Valor',
    'todos' => 'Todos',
    'estados' => CertificadoProyecto::ESTADOS,
    'filtros' => [
        ['campo' => 'solicitud', 'nombre' => 'N.º de solicitud'],
        ['campo' => 'area', 'nombre' => 'Área', 'opciones' => $data['areas']],
        ['campo' => 'programa', 'nombre' => 'Programa', 'opciones' => $data['programas']],
    ],
];
?>
    <p class="nota-ayuda">Abra un certificado con doble clic en la fila o con el lápiz; allí se anula. El número lo busca en cada vigencia, sin los demás filtros; el texto y la solicitud buscan en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Certificados <span class="panel-formulario__contador">{{ intTotal }}</span> · Vigentes: {{ dinero(objEstados.CE?.amount ?? 0) }} · Anulados: {{ dinero(objEstados.N?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th style="width: 1%">Solicitud</th>
                    <th>Objeto</th>
                    <th>Área</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="documento(data)" class="cursor-pointer" :class="{ 'fw-bold': documento(data) === strMarcado }" title="Doble clic para abrir el certificado" @dblclick="abrir(documento(data))">
                    <td class="text-center text-nowrap">{{ data.number }}<div class="celda-secundaria">{{ data.year }}</div></td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-center text-nowrap">{{ data.request }}</td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.area }}</td>
                    <td class="text-right text-nowrap">{{ dinero(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center gap-1">
                            <app-button size="sm" btn="pdf" title="Imprimir el certificado" aria-label="Imprimir el certificado" @click="imprimir(documento(data))"></app-button>
                            <app-button size="sm" btn="editar" title="Abrir el certificado" aria-label="Abrir el certificado" @click="abrir(documento(data))"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="8" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
