<?php
/**
 * Clasificadores de ingresos y de gastos > Buscar. Datos y métodos:
 * assets/js/utils/buscador.js y
 * assets/js/Presupuesto/Herramientas/clasificadores.js.
 *
 * @var array<string, mixed> $data
 */
use Modules\Presupuesto\Clasificador\ClasificadorSearch;

headerAdmin(['seccion' => 'Presupuesto › Clasificadores presupuestales'] + $data);
$busqueda = [
    'numero' => 'Número',
    'texto' => ['Nombre o rubro', 'Parte del nombre, del código de un rubro o de su cuenta'],
    'todos' => 'Todos',
    'estados' => ClasificadorSearch::ESTADOS,
];
?>
    <input type="hidden" id="clasificador" value="<?= htmlspecialchars((string) json_encode($data['clasificador'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
    <p class="nota-ayuda">Ábralo con doble clic en la fila o con el lápiz; se edita y se anula desde su vista. El número y el texto buscan en todas las fechas.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Clasificadores <span class="panel-formulario__contador">{{ intTotal }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Creado</th>
                    <th>Nombre</th>
                    <th style="width: 1%">Rubros</th>
                    <th style="width: 1%">Usuario</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir el clasificador" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.name }}</td>
                    <td class="text-center">{{ data.items }}</td>
                    <td class="text-center text-nowrap">{{ data.created_by }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center">
                            <app-button size="sm" btn="editar" title="Abrir el clasificador" aria-label="Abrir el clasificador" @click="abrir(data.number)"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="7" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
