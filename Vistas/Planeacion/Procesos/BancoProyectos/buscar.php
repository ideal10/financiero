<?php
/**
 * Banco de proyectos > Buscar. Datos y métodos: assets/js/utils/buscador.js y
 * assets/js/Planeacion/Procesos/banco_proyectos_buscar.js.
 *
 * @var array<string, mixed> $data  programas y dependencias: los de los filtros
 */
use Modules\Planeacion\BancoProyectos\EstadoProyecto;
use Modules\Planeacion\BancoProyectos\Viabilidad;

headerAdmin(['seccion' => 'Parametrización › Planeación'] + $data);
$busqueda = [
    'numero' => 'Código',
    'texto' => ['Proyecto', 'BPIN o nombre del proyecto'],
    'valor' => 'Valor vigente',
    'todos' => 'Todos',
    'estados' => EstadoProyecto::nombres(),
    'filtros' => [
        ['campo' => 'solicitud', 'nombre' => 'N.º de solicitud'],
        ['campo' => 'programa', 'nombre' => 'Programa', 'opciones' => $data['programas']],
        ['campo' => 'dependencia', 'nombre' => 'Dependencia', 'opciones' => $data['dependencias']],
        ['campo' => 'viabilidad', 'nombre' => 'Estado del proyecto', 'opciones' => Viabilidad::opciones(), 'codigos' => false],
    ],
];
?>
    <p class="nota-ayuda">Abra un proyecto con doble clic en la fila o con el lápiz; allí se edita o se anula. El código busca solo ese proyecto, sin los demás filtros; el texto y la solicitud buscan en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Proyectos <span class="panel-formulario__contador">{{ intTotal }}</span> · Inscritos: {{ dinero(objEstados.I?.amount ?? 0) }} · Por inscribir: {{ dinero(objEstados.P?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th style="width: 1%">Registro</th>
                    <th>Proyecto</th>
                    <th>Programa</th>
                    <th>Dependencia</th>
                    <th>Responsable</th>
                    <th style="width: 1%">Estado del proyecto</th>
                    <th style="width: 1%">Valor vigente</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir el proyecto" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.bpin }}<div class="celda-secundaria">{{ data.name }}</div></td>
                    <td>{{ data.program }}<div class="celda-secundaria">{{ data.program_name }}</div></td>
                    <td>{{ data.dependency }}<div class="celda-secundaria">{{ data.dependency_name }}</div></td>
                    <td>{{ data.area }}</td>
                    <td class="text-center">{{ data.viability }}</td>
                    <td class="text-right text-nowrap">{{ dinero(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
                    <td class="text-center" @dblclick.stop><app-button size="sm" btn="editar" title="Abrir el proyecto" aria-label="Abrir el proyecto" @click="abrir(data.number)"></app-button></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="10" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
