<?php
/**
 * Planeación > Reportes > Reporte SGP: los recursos del Sistema General de
 * Participaciones, resumidos, detallados y por fuente. Datos y métodos:
 * assets/js/Planeacion/Reportes/informe_sgp.js.
 *
 * @var array<string, mixed> $data  vigencias; vigencia: con la que abre; radiografia: URL base, vacía sin permiso
 */
use Modules\Planeacion\MetasPlan\EstadoEjecucion;
use Modules\Planeacion\InformeSgp\ParticipacionSgp;
use Modules\Planeacion\InformeSgp\RecursoSgp;

headerAdmin(['seccion' => 'Planeación › Reportes'] + $data);
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
?>
    <input type="hidden" ref="vigencia" value="<?= $html($data['vigencia']) ?>">
    <input type="hidden" ref="radiografia" value="<?= $html($data['radiografia']) ?>">
    <div v-show="!isFiltrosOcultos">
        <p v-if="!isPorFuente" class="nota-ayuda">Los recursos del SGP de cada proyecto, por meta y fuente, con su presupuesto y su ejecución hasta la fecha de corte. Detallado muestra la clasificación completa en columnas. El cumplimiento es lo certificado de lo programado para la meta.<template v-if="strRadiografia"> Doble clic en un proyecto abre su radiografía.</template></p>
        <p v-else class="nota-ayuda">Lo que entró y lo que se gastó de cada fuente del SGP, en inversión y funcionamiento, hasta la fecha de corte. En rojo, lo comprometido que todavía no se ha recaudado.</p>
        <div class="formulario-fila">
            <div class="form-control campo-md">
                <span class="form-label">Modo</span>
                <div class="segmentado" role="radiogroup" aria-label="Modo del reporte">
                    <button v-for="(nombre, clave) in modos" :key="clave" type="button" role="radio" :aria-checked="String(strModo === clave)" :class="{ 'segmentado--activo': strModo === clave }" @click="strModo = clave">{{ nombre }}</button>
                </div>
            </div>
            <div class="form-control campo-xs">
                <label class="form-label" for="sgp-vigencia">Vigencia</label>
                <select id="sgp-vigencia" v-model="objFiltros.vigencia" @change="limpiar()">
<?php foreach ($data['vigencias'] as $vigencia) { ?>
                    <option value="<?= $html($vigencia) ?>"><?= $html($vigencia) ?></option>
<?php } ?>
                </select>
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="sgp-corte">Fecha de corte</label>
                <input type="date" id="sgp-corte" :min="objFiltros.vigencia + '-01-01'" :max="objFiltros.vigencia + '-12-31'" v-model="objFiltros.corte" @change="generar()">
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="sgp-participacion">Participación</label>
                <select id="sgp-participacion" v-model="objFiltros.participacion" @change="generar()">
                    <option value="">Todas</option>
<?php foreach (ParticipacionSgp::nombres() as $valor => $nombre) { ?>
                    <option value="<?= $valor ?>"><?= $html($nombre) ?></option>
<?php } ?>
                </select>
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="sgp-recurso">Recursos</label>
                <select id="sgp-recurso" v-model="objFiltros.recurso" @change="generar()">
                    <option value="">Todos</option>
<?php foreach (RecursoSgp::nombres() as $valor => $nombre) { ?>
                    <option value="<?= $valor ?>"><?= $html($nombre) ?></option>
<?php } ?>
                </select>
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-white" title="Volver a los filtros iniciales" @click="limpiar()">Limpiar</button>
            </div>
        </div>
        <template v-if="!isPorFuente">
            <div class="formulario-fila">
                <div class="form-control campo-lg">
                    <label class="form-label" for="sgp-texto">Buscar</label>
                    <input type="search" id="sgp-texto" placeholder="BPIN, proyecto, meta, indicador o fuente" v-model="objFiltros.texto" @change="generar()">
                </div>
                <div v-for="lista in listas" :key="lista.campo" class="form-control campo-md">
                    <label class="form-label" :for="'sgp-' + lista.campo">{{ lista.nombre }}</label>
                    <select :id="'sgp-' + lista.campo" v-model="objFiltros[lista.campo]" @change="generar()">
                        <option value="">{{ lista.todos }}</option>
                        <option v-for="opcion in objOpciones[lista.opciones]" :key="opcion.codigo" :value="opcion.codigo">{{ opcion.nombre }}</option>
                    </select>
                </div>
            </div>
            <div class="formulario-fila">
                <div class="form-control campo-xl">
                    <span class="form-label">Estado</span>
                    <div class="segmentado" role="radiogroup" aria-label="Estado">
                        <button type="button" role="radio" :aria-checked="String(objFiltros.estado === '')" :class="{ 'segmentado--activo': objFiltros.estado === '' }" @click="elegirEstado('')">Todos ({{ intTodos }})</button>
<?php foreach (EstadoEjecucion::nombres() as $estado => $nombre) { ?>
                        <button type="button" role="radio" :aria-checked="String(objFiltros.estado === '<?= $estado ?>')" :class="{ 'segmentado--activo': objFiltros.estado === '<?= $estado ?>' }" @click="elegirEstado('<?= $estado ?>')"><?= $html($nombre) ?> ({{ objEstados.<?= $estado ?> ?? 0 }})</button>
<?php } ?>
                    </div>
                </div>
            </div>
        </template>
        <div v-if="arrAvisos.length" class="nota-ayuda nota-ayuda--alerta">
            <strong>Por revisar en toda la vigencia</strong>
            <div v-for="aviso in arrAvisos" :key="aviso">{{ aviso }}</div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <h2 v-if="!isPorFuente" class="titulos m-0">Proyectos <span class="panel-formulario__contador">{{ arrProyectos.length }}</span></h2>
    <h2 v-else class="titulos m-0">Fuentes <span class="panel-formulario__contador">{{ intFuentes }}</span></h2>
    <div class="table-responsive">
        <table v-if="strModo === 'resumido'" class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="min-width: 16rem">Meta</th>
                    <th style="width: 1%" title="Cantidad de la meta para la vigencia">Programado</th>
                    <th style="width: 1%" title="Cantidad certificada de lo programado, de todos los proyectos y fuentes de la meta">Cumplimiento</th>
                    <th style="min-width: 13rem">Fuente</th>
                    <th v-for="columna in columnasMetas" :key="columna.campo" style="width: 1%" :title="columna.ayuda">{{ columna.nombre }}</th>
                    <th style="width: 1%" title="Lo obligado del presupuesto">Ejecución</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <template v-for="proyecto in arrProyectos" :key="proyecto.bpin">
                    <tr class="bg-secondary" :class="{ 'cursor-pointer': strRadiografia }" @dblclick="abrir(proyecto.bpin)">
                        <td colspan="4">
                            <a v-if="strRadiografia" class="fw-bold" :href="urlProyecto(proyecto.bpin)" target="_blank" rel="noopener" title="Abrir la radiografía del proyecto">{{ proyecto.bpin }} - {{ proyecto.nombre }}</a>
                            <strong v-else>{{ proyecto.bpin }} - {{ proyecto.nombre }}</strong>
                            <div class="celda-secundaria"><template v-if="proyecto.responsable">{{ proyecto.responsable }} · </template><template v-if="proyecto.linea">Línea: {{ proyecto.linea }} · </template>Sector: {{ proyecto.sector }} · Programa: {{ proyecto.programa }}</div>
                        </td>
                        <td v-for="columna in columnasMetas" :key="columna.campo" class="text-right text-nowrap fw-bold">{{ dinero(proyecto.totales[columna.campo]) }}</td>
                        <td class="text-right text-nowrap fw-bold">{{ porcentaje(proyecto.totales.ejecucion) }}</td>
                        <td></td>
                    </tr>
                    <tr v-for="(recurso, indice) in proyecto.recursos" :key="proyecto.bpin + '-' + indice">
                        <td>
                            <template v-if="recurso.meta">{{ recurso.meta }}<div class="celda-secundaria">{{ recurso.nombre_meta || 'Meta fuera del plan indicativo' }}</div></template>
                            <span v-else class="text-danger">No está en el banco de proyectos</span>
                            <div class="celda-secundaria">{{ recurso.indicador }} - {{ recurso.nombre_indicador }}</div>
                        </td>
                        <td class="text-right">{{ recurso.programado }}<div class="celda-secundaria">{{ recurso.unidad }}</div></td>
                        <td class="text-right text-nowrap">{{ porcentaje(recurso.avance) }}<div v-if="recurso.meta" class="celda-secundaria">{{ recurso.certificada }}</div></td>
                        <td>{{ recurso.fuente }} ({{ recurso.medio_pago }})<div class="celda-secundaria">{{ recurso.nombre_fuente }}</div><div v-if="recurso.repartido" class="celda-secundaria" title="Presupuesto no separa por meta: este recurso es de varias metas y se repartió según lo que cada una tiene en el banco">Repartido entre metas</div></td>
                        <td v-for="columna in columnasMetas" :key="columna.campo" class="text-right text-nowrap" :class="{ 'text-danger': columna.campo === 'definitivo' && recurso.diferencia !== 0 }" :title="columna.campo === 'definitivo' && recurso.diferencia !== 0 ? 'El banco menos el presupuesto: ' + dinero(recurso.diferencia) : ''">{{ dinero(recurso[columna.campo]) }}</td>
                        <td class="text-right text-nowrap">{{ porcentaje(recurso.ejecucion) }}</td>
                        <td class="text-center"><span class="badge" :class="clases[recurso.estado]">{{ recurso.nombre_estado }}</span></td>
                    </tr>
                </template>
                <tr v-if="!arrProyectos.length">
                    <td :colspan="columnasMetas.length + 6" class="text-center">{{ isLoading ? 'Cargando…' : strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrProyectos.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="bg-secondary fw-bold">
                    <td colspan="4" class="text-right">Total</td>
                    <td v-for="columna in columnasMetas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(objTotales[columna.campo]) }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(objTotales.ejecucion) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
        <table v-else-if="strModo === 'detallado'" class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="min-width: 10rem">Línea estratégica</th>
                    <th style="min-width: 10rem">Sector</th>
                    <th style="min-width: 12rem">Programa</th>
                    <th>BPIN</th>
                    <th style="min-width: 18rem">Proyecto</th>
                    <th style="min-width: 18rem">Meta</th>
                    <th style="min-width: 14rem">Indicador de producto</th>
                    <th>Unidad</th>
                    <th title="Cantidad de la meta para la vigencia">Programado</th>
                    <th title="Cantidad certificada, de todos los proyectos y fuentes de la meta">Certificado</th>
                    <th title="Cantidad certificada de lo programado">Cumplimiento</th>
                    <th style="min-width: 12rem">Responsable</th>
                    <th style="min-width: 16rem">Fuente</th>
                    <th v-for="columna in columnasMetas" :key="columna.campo" :title="columna.ayuda">{{ columna.nombre }}</th>
                    <th title="Lo obligado del presupuesto">Ejecución</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrRecursos" :key="fila.clave" :class="{ 'cursor-pointer': strRadiografia }" @dblclick="abrir(fila.proyecto.bpin)">
                    <td>{{ fila.proyecto.linea }}</td>
                    <td>{{ fila.proyecto.sector }}</td>
                    <td>{{ fila.proyecto.programa }}</td>
                    <td class="text-center text-nowrap">{{ fila.proyecto.bpin }}</td>
                    <td>{{ fila.proyecto.nombre }}</td>
                    <td><template v-if="fila.recurso.meta">{{ fila.recurso.meta }} - {{ fila.recurso.nombre_meta || 'Meta fuera del plan indicativo' }}</template><span v-else class="text-danger">No está en el banco de proyectos</span></td>
                    <td>{{ fila.recurso.indicador }} - {{ fila.recurso.nombre_indicador }}</td>
                    <td class="text-center">{{ fila.recurso.unidad }}</td>
                    <td class="text-right text-nowrap">{{ fila.recurso.programado }}</td>
                    <td class="text-right text-nowrap">{{ fila.recurso.meta ? fila.recurso.certificada : '' }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(fila.recurso.avance) }}</td>
                    <td>{{ fila.proyecto.responsable }}</td>
                    <td>{{ fila.recurso.fuente }} - {{ fila.recurso.nombre_fuente }} ({{ fila.recurso.medio_pago }})</td>
                    <td v-for="columna in columnasMetas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(fila.recurso[columna.campo]) }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(fila.recurso.ejecucion) }}</td>
                    <td class="text-center"><span class="badge" :class="clases[fila.recurso.estado]">{{ fila.recurso.nombre_estado }}</span></td>
                </tr>
                <tr v-if="!arrRecursos.length">
                    <td :colspan="columnasMetas.length + 15" class="text-center">{{ isLoading ? 'Cargando…' : strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrProyectos.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="bg-secondary fw-bold">
                    <td colspan="13" class="text-right">Total</td>
                    <td v-for="columna in columnasMetas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(objTotales[columna.campo]) }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(objTotales.ejecucion) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
        <table v-else class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="min-width: 13rem">Fuente</th>
                    <th v-for="columna in columnasFuentes" :key="columna.campo" style="width: 1%" :title="columna.ayuda">{{ columna.nombre }}</th>
                </tr>
            </thead>
            <tbody>
                <template v-for="participacion in arrParticipaciones" :key="participacion.nombre">
                    <tr class="bg-secondary fw-bold">
                        <td>{{ participacion.nombre }}</td>
                        <td v-for="columna in columnasFuentes" :key="columna.campo" class="text-right text-nowrap">{{ dinero(participacion.totales[columna.campo]) }}</td>
                    </tr>
                    <tr v-for="fuente in participacion.fuentes" :key="fuente.codigo">
                        <td>{{ fuente.codigo }}<div class="celda-secundaria">{{ fuente.nombre }}</div></td>
                        <td v-for="columna in columnasFuentes" :key="columna.campo" class="text-right text-nowrap" :class="{ 'text-danger': fuente[columna.campo] < 0 }">{{ dinero(fuente[columna.campo]) }}</td>
                    </tr>
                </template>
                <tr v-if="!arrParticipaciones.length">
                    <td :colspan="columnasFuentes.length + 1" class="text-center">{{ isLoading ? 'Cargando…' : strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrParticipaciones.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="bg-secondary fw-bold">
                    <td class="text-right">Total</td>
                    <td v-for="columna in columnasFuentes" :key="columna.campo" class="text-right text-nowrap">{{ dinero(objTotalesFuentes[columna.campo]) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
