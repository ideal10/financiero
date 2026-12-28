<?php
/**
 * Notificación de embargo > Buscar. Datos y métodos:
 * assets/js/utils/buscador.js y
 * assets/js/Tesoreria/Herramientas/notificaciones_embargo.js.
 *
 * @var array<string, mixed> $data
 */
use Modules\Tesoreria\NotificacionEmbargo\Embargo;

headerAdmin(['seccion' => 'Tesorería › Herramientas'] + $data);
$busqueda = [
    'numero' => 'N.º de notificación',
    'texto' => ['Tercero, juzgado u oficio', 'Documento, nombre, juzgado, oficio, proceso u observación'],
    'valor' => 'Valor del embargo',
    'todos' => 'Todos',
    'estados' => Embargo::STATUSES,
];
?>
    <p class="nota-ayuda">Abra una notificación con doble clic en la fila. Las activas avisan al obligar y al pagar a ese tercero; las levantadas, no. Sin fecha inicial salen las de todos los años. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Notificaciones <span class="panel-formulario__contador">{{ intTotal }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Notificado</th>
                    <th>Tercero</th>
                    <th>Lo ordena</th>
                    <th>Observación</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Oficio</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir la notificación" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.third_party }}<div class="celda-secundaria">{{ data.third_party_name }}</div></td>
                    <td>{{ data.entity || '—' }}<div v-if="data.process" class="celda-secundaria">Proceso {{ data.process }}</div></td>
                    <td>{{ data.concept }}</td>
                    <td class="text-right text-nowrap">{{ textoValor(data.limit) }}</td>
                    <td class="text-center text-nowrap">{{ data.office || '—' }}<div v-if="data.has_file"><a class="btn btn-white btn-sm" :href="urlArchivo(data.number)" target="_blank" rel="noopener">Ver PDF</a></div></td>
                    <td class="text-center"><span class="badge" :class="claseEstado(data.status)" :title="data.status_reason">{{ data.status_label }}</span></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="8" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
