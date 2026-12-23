<?php
/**
 * Acto administrativo de Planeación > Buscar. Datos y métodos:
 * assets/js/utils/buscador.js y assets/js/Planeacion/Procesos/acto_administrativo_buscar.js.
 *
 * @var array<string, mixed> $data  modificaciones: las del filtro
 */
use Modules\Planeacion\ActoAdministrativo\ActoPlaneacionSearch;

headerAdmin(['seccion' => 'Planeación › Modificaciones al proyecto'] + $data);
$busqueda = [
    'numero' => 'N.º del acto',
    'texto' => ['Descripción', 'Parte de la descripción'],
    'valor' => 'Valor total',
    'todos' => 'Todos',
    'estados' => ActoPlaneacionSearch::ESTADOS,
    'filtros' => [
        ['campo' => 'modificacion', 'nombre' => 'Modificación', 'opciones' => $data['modificaciones']],
    ],
];
?>
    <p class="nota-ayuda">Abra un acto con doble clic en la fila o con el lápiz; allí se anula. El número lo busca en cada vigencia, sin los demás filtros; el texto busca en todas las fechas. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Actos <span class="panel-formulario__contador">{{ intTotal }}</span> · Por finalizar: {{ dinero(objEstados.S?.amount ?? 0) }} · Finalizados: {{ dinero(objEstados.F?.amount ?? 0) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Id</th>
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Vigencia</th>
                    <th style="width: 1%">Fecha</th>
                    <th style="width: 1%">Tipo de acto</th>
                    <th>Descripción</th>
                    <th style="width: 1%">Adición</th>
                    <th style="width: 1%">Reducción</th>
                    <th style="width: 1%">Traslado</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Documento</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.id" class="cursor-pointer" :class="{ 'fw-bold': String(data.id) === strMarcado }" title="Doble clic para abrir el acto" @dblclick="abrir(data.id)">
                    <td class="text-center">{{ data.id }}</td>
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center">{{ data.year }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-center text-nowrap">{{ data.act_type }}</td>
                    <td>{{ data.concept }}</td>
                    <td class="text-right text-nowrap">{{ dinero(data.addition) }}</td>
                    <td class="text-right text-nowrap">{{ dinero(data.reduction) }}</td>
                    <td class="text-right text-nowrap">{{ dinero(data.transfer) }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
                    <td class="text-center" @dblclick.stop><a v-if="data.file_url" :href="data.file_url" target="_blank" rel="noopener" title="Abrir el documento">Ver</a></td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center gap-1">
                            <app-button size="sm" btn="pdf" title="Imprimir el acto" aria-label="Imprimir el acto" @click="imprimir(data.id)"></app-button>
                            <app-button size="sm" btn="editar" title="Abrir el acto" aria-label="Abrir el acto" @click="abrir(data.id)"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="12" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
