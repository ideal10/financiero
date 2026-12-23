<?php
/**
 * Modificación al proyecto > Buscar. Datos y métodos: assets/js/utils/buscador.js
 * y assets/js/Planeacion/Procesos/modificacion_proyecto_buscar.js.
 *
 * @var array<string, mixed> $data  tipos: los del filtro
 */
use Modules\Planeacion\ModificacionProyecto\ModificacionProyectoSearch;

headerAdmin(['seccion' => 'Planeación › Modificaciones al proyecto'] + $data);
$busqueda = [
    'numero' => 'N.º del acto',
    'texto' => ['Descripción del acto', 'Parte de la descripción'],
    'valor' => 'Valor autorizado',
    'todos' => 'Todas',
    'estados' => ModificacionProyectoSearch::ESTADOS,
    'filtros' => [
        ['campo' => 'modificacion', 'nombre' => 'Modificación', 'opciones' => $data['tipos']],
    ],
];
?>
    <p class="nota-ayuda">Cada acto sale una vez por cada modificación que autoriza; los anulados no salen. Ábrala con doble clic en la fila o con el lápiz. El número y el texto buscan en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Modificaciones <span class="panel-formulario__contador">{{ intTotal }}</span> · Pendientes: {{ dinero((objEstados.S?.amount ?? 0) + (objEstados.C?.amount ?? 0)) }} · Finalizadas: {{ dinero(objEstados.F?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Acto</th>
                    <th style="width: 1%">Fecha</th>
                    <th style="width: 1%">Modificación</th>
                    <th>Descripción</th>
                    <th style="width: 1%">Autorizado</th>
                    <th style="width: 1%">Registrado</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.id" class="cursor-pointer" :class="{ 'fw-bold': data.id === strMarcado }" title="Doble clic para abrir la modificación" @dblclick="abrir(data.id)">
                    <td class="text-center text-nowrap">{{ data.number }}<div class="celda-secundaria">{{ data.year }}</div></td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-center">{{ data.kind }}</td>
                    <td>{{ data.concept }}</td>
                    <td class="text-right text-nowrap">{{ dinero(data.value) }}</td>
                    <td class="text-right text-nowrap">{{ dinero(data.registered) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center gap-1">
                            <app-button size="sm" btn="pdf" title="Imprimir la modificación" aria-label="Imprimir la modificación" @click="imprimir(data.id)"></app-button>
                            <app-button size="sm" btn="editar" title="Abrir la modificación" aria-label="Abrir la modificación" @click="abrir(data.id)"></app-button>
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
