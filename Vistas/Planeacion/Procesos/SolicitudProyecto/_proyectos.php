<?php
/**
 * La ventana para agregar uno o varios proyectos: los inscritos con recursos en
 * el año de la solicitud, con su disponible. Va antes de page-scroll-body.
 */
$filtros = [
    'programa' => ['Programa', 'Todos', 'programas'],
    'indicador' => ['Indicador', 'Todos', 'indicadores'],
    'fuente' => ['Fuente', 'Todas', 'fuentes'],
];
?>
    <div v-if="strModal === 'proyectos'" class="modal" style="display: flex;" role="dialog" aria-modal="true" aria-labelledby="tituloProyectos" @keydown.esc="strModal = ''">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="tituloProyectos">Agregar proyectos · inscritos con recursos en {{ strFecha.slice(0, 4) }}</h5>
                    <button type="button" aria-label="Cerrar" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <p class="nota-ayuda">Marque <strong>uno o varios proyectos</strong> y oprima Agregar. Lo marcado se conserva aunque cambie la búsqueda.</p>
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="textoModal">Buscar</label>
                            <input type="search" id="textoModal" ref="buscarModal" autocomplete="off" placeholder="BPIN, nombre, programa, indicador, meta o fuente" v-model="strBuscarModal">
                        </div>
                        <div class="form-control campo-xl">
                            <span class="form-label">Disponible para solicitar</span>
                            <div class="segmentado" role="radiogroup" aria-label="Disponible para solicitar">
                                <button v-for="opcion in opcionesDisponible" :key="opcion.valor" type="button" role="radio" :aria-checked="objFiltros.disponible === opcion.valor" :class="{ 'segmentado--activo': objFiltros.disponible === opcion.valor }" @click="objFiltros.disponible = opcion.valor">{{ opcion.nombre }} ({{ opcion.cantidad }})</button>
                            </div>
                        </div>
                    </div>
                    <div class="formulario-fila">
<?php foreach ($filtros as $campo => [$nombre, $todos, $lista]) { ?>
                        <div class="form-control campo-lg">
                            <label class="form-label" for="filtro-<?= $campo ?>"><?= $nombre ?></label>
                            <select id="filtro-<?= $campo ?>" v-model="objFiltros.<?= $campo ?>">
                                <option value=""><?= $todos ?></option>
                                <option v-for="opcion in opcionesFiltro.<?= $lista ?>" :key="opcion.code" :value="opcion.code">{{ opcion.code }} - {{ opcion.name }}</option>
                            </select>
                        </div>
<?php } ?>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Proyectos: <strong>{{ proyectosFiltrados.length }}</strong> de {{ arrModal.length }}</span>
                        <button v-if="hayFiltros" type="button" class="btn btn-sm btn-white" @click="limpiarFiltros()">Limpiar filtros</button>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Agregar</th>
                                    <th>Proyecto</th>
                                    <th>Programa</th>
                                    <th style="width: 1%">Recursos</th>
                                    <th style="width: 1%">Disponible</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="fila in proyectosFiltrados" :key="fila.id" :class="{ 'cursor-pointer': !estaEnSolicitud(fila), 'fila-agregada': estaEnSolicitud(fila), 'fila-seleccionada': arrMarcados.includes(fila.id) }" @click="marcarProyecto(fila)">
                                    <td class="text-center"><input type="checkbox" :checked="estaEnSolicitud(fila) || arrMarcados.includes(fila.id)" :disabled="estaEnSolicitud(fila)" :aria-label="'Marcar el proyecto ' + fila.bpin" @click.stop @change="marcarProyecto(fila)"></td>
                                    <td><strong>{{ fila.bpin }}</strong> <span v-if="estaEnSolicitud(fila)" class="badge badge-info text-nowrap">Ya está en la solicitud</span><div>{{ fila.objeto }}</div></td>
                                    <td>{{ fila.programa }}</td>
                                    <td class="text-center" :title="fila.fuentes.map((fuente) => fuente.code + ' - ' + fuente.name).join('\n')">{{ fila.recursos }}<div class="celda-secundaria text-nowrap">{{ fila.fuentes.length === 1 ? '1 fuente' : fila.fuentes.length + ' fuentes' }}</div></td>
                                    <td class="text-right text-nowrap"><template v-if="fila.disponible > 0">{{ dinero(fila.disponible) }}</template><span v-else class="badge badge-warning">Sin disponible</span></td>
                                </tr>
                                <tr v-if="!proyectosFiltrados.length">
                                    <td colspan="5" class="text-center">{{ textoSinProyectos }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer align-items-center gap-2">
                    <span role="status">{{ textoMarcados }}</span>
                    <button v-if="arrMarcados.length" type="button" class="btn btn-white" @click="arrMarcados = []">Desmarcar</button>
                    <button type="button" class="btn btn-primary" :disabled="isLoading || !arrMarcados.length" @click="agregarProyectos()">{{ arrMarcados.length > 1 ? 'Agregar ' + arrMarcados.length + ' proyectos' : 'Agregar proyecto' }}</button>
                </div>
            </div>
        </div>
    </div>
