<?php
/**
 * Planeación > Reportes > POAI: lo que cada proyecto invierte en la vigencia,
 * por meta y fuente. Datos y métodos: assets/js/Planeacion/Reportes/poai.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['seccion' => 'Planeación › Reportes'] + $data);
?>
    <div v-show="!isFiltrosOcultos">
        <p class="nota-ayuda">Los recursos que cada proyecto inscrito tiene en el banco para la vigencia, por meta y fuente, con el subtotal de cada proyecto. Detallado muestra la clasificación completa en columnas. El PDF y el Excel salen con los filtros y el modo elegidos.</p>
        <div class="formulario-fila">
            <div class="form-control campo-md">
                <span class="form-label">Modo</span>
                <div class="segmentado" role="radiogroup" aria-label="Modo del reporte">
                    <button v-for="(nombre, clave) in modos" :key="clave" type="button" role="radio" :aria-checked="strModo === clave" :class="{ 'segmentado--activo': strModo === clave }" @click="strModo = clave">{{ nombre }}</button>
                </div>
            </div>
            <div class="form-control campo-lg">
                <label class="form-label" for="poai-plan">Plan de desarrollo<span class="text-danger">*</span></label>
                <select id="poai-plan" v-model="objFiltros.plan" @change="cambiarPlan()">
                    <option v-for="plan in arrPlanes" :key="plan.id" :value="String(plan.id)">{{ plan.nombre }}</option>
                </select>
            </div>
            <div class="form-control campo-xs">
                <label class="form-label" for="poai-vigencia">Vigencia<span class="text-danger">*</span></label>
                <select id="poai-vigencia" v-model="objFiltros.vigencia" @change="limpiar()">
                    <option v-for="vigencia in arrVigencias" :key="vigencia" :value="String(vigencia)">{{ vigencia }}</option>
                </select>
            </div>
            <div v-for="lista in listas" :key="lista.campo" class="form-control campo-md">
                <label class="form-label" :for="'poai-' + lista.campo">{{ lista.nombre }}</label>
                <select :id="'poai-' + lista.campo" v-model="objFiltros[lista.campo]" @change="generar()">
                    <option value="">Todas</option>
                    <option v-for="opcion in objOpciones[lista.opciones]" :key="opcion.codigo" :value="opcion.codigo">{{ opcion.nombre }}</option>
                </select>
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-primary" :disabled="isLoading" @click="limpiar()">Limpiar</button>
            </div>
        </div>
        <div v-if="arrAvisos.length" class="nota-ayuda nota-ayuda--alerta">
            <strong>Por revisar en el plan completo</strong>
            <div v-for="aviso in arrAvisos" :key="aviso">{{ aviso }}</div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <h2 class="titulos m-0">Proyectos <span class="panel-formulario__contador">{{ arrProyectos.length }}</span> · Metas: {{ intMetas }} · Total: {{ dinero(dblTotal) }}</h2>
    <div class="table-responsive">
        <table v-if="strModo === 'resumido'" class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Meta</th>
                    <th>Indicador de producto</th>
                    <th style="width: 1%">Unidad</th>
                    <th style="width: 1%">Línea base</th>
                    <th style="width: 1%">Meta cuatrienio</th>
                    <th style="width: 1%">Meta {{ objFiltros.vigencia }}</th>
                    <th>Fuente</th>
                    <th style="width: 1%">Valor</th>
                </tr>
            </thead>
            <tbody>
                <template v-for="proyecto in arrProyectos" :key="proyecto.id">
                    <tr class="bg-secondary">
                        <td colspan="7">
                            <strong>{{ proyecto.bpin }} - {{ proyecto.objeto }}</strong>
                            <div class="celda-secundaria">{{ proyecto.dependencia }}<template v-if="proyecto.linea"> · Línea: {{ proyecto.linea }}</template> · Sector: {{ proyecto.sector }} · Programa: {{ proyecto.programa }}</div>
                        </td>
                        <td class="text-right text-nowrap fw-bold" title="Subtotal del proyecto">{{ dinero(proyecto.total) }}</td>
                    </tr>
                    <tr v-for="(renglon, indice) in proyecto.renglones" :key="proyecto.id + '-' + indice">
                        <td>{{ renglon.meta }}<div class="celda-secundaria">{{ renglon.nombre_meta }}</div></td>
                        <td>{{ renglon.indicador }}<div class="celda-secundaria">{{ renglon.nombre_indicador }}</div></td>
                        <td class="text-center">{{ renglon.unidad }}</td>
                        <td class="text-right text-nowrap">{{ renglon.linea_base }}</td>
                        <td class="text-right text-nowrap">{{ renglon.cuatrienio }}</td>
                        <td class="text-right text-nowrap">{{ renglon.programado }}</td>
                        <td>{{ renglon.fuente }}<div class="celda-secundaria">{{ renglon.nombre_fuente }} ({{ renglon.medio_pago }})</div></td>
                        <td class="text-right text-nowrap">{{ dinero(renglon.valor) }}</td>
                    </tr>
                </template>
                <tr v-if="!arrProyectos.length">
                    <td colspan="8" class="text-center">{{ isLoading ? 'Cargando…' : strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrProyectos.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold">
                    <td colspan="7" class="text-right bg-gray p-1">Total</td>
                    <td class="text-right text-nowrap bg-gray p-1">{{ dinero(dblTotal) }}</td>
                </tr>
            </tfoot>
        </table>
        <table v-else class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="min-width: 10rem">Línea estratégica</th>
                    <th style="min-width: 10rem">Sector</th>
                    <th style="min-width: 12rem">Programa</th>
                    <th style="min-width: 12rem">Subprograma</th>
                    <th style="min-width: 12rem">Producto</th>
                    <th style="min-width: 15rem">Actividades</th>
                    <th style="min-width: 14rem">Indicador de producto</th>
                    <th>Unidad</th>
                    <th>BPIN</th>
                    <th style="min-width: 18rem">Proyecto</th>
                    <th style="min-width: 18rem">Meta</th>
                    <th>Línea base</th>
                    <th>Meta cuatrienio</th>
                    <th>Meta {{ objFiltros.vigencia }}</th>
                    <th style="min-width: 12rem">Dependencia responsable</th>
                    <th style="min-width: 18rem">Fuentes</th>
                    <th>Valor fuente</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrMetas" :key="fila.clave">
                    <td>{{ fila.proyecto.linea }}</td>
                    <td>{{ fila.proyecto.sector }}</td>
                    <td>{{ fila.proyecto.programa }}</td>
                    <td>{{ fila.proyecto.subprograma }}</td>
                    <td>{{ fila.meta.producto }}</td>
                    <td><div v-for="(actividad, indice) in fila.meta.actividades" :key="indice">{{ actividad }}</div></td>
                    <td>{{ fila.meta.indicador }} - {{ fila.meta.nombre_indicador }}</td>
                    <td class="text-center">{{ fila.meta.unidad }}</td>
                    <td class="text-center text-nowrap">{{ fila.proyecto.bpin }}</td>
                    <td>{{ fila.proyecto.objeto }}</td>
                    <td>{{ fila.meta.meta }} - {{ fila.meta.nombre_meta }}</td>
                    <td class="text-right text-nowrap">{{ fila.meta.linea_base }}</td>
                    <td class="text-right text-nowrap">{{ fila.meta.cuatrienio }}</td>
                    <td class="text-right text-nowrap">{{ fila.meta.programado }}</td>
                    <td>{{ fila.proyecto.dependencia }}</td>
                    <td><div v-for="(renglon, indice) in fila.renglones" :key="indice">{{ renglon.fuente }} - {{ renglon.nombre_fuente }} ({{ renglon.medio_pago }})</div></td>
                    <td class="text-right text-nowrap"><div v-for="(renglon, indice) in fila.renglones" :key="indice">{{ renglon.fuente }}: {{ dinero(renglon.valor) }}</div></td>
                    <td class="text-right text-nowrap fw-bold">{{ dinero(fila.total) }}</td>
                </tr>
                <tr v-if="!arrMetas.length">
                    <td colspan="18" class="text-center">{{ isLoading ? 'Cargando…' : strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrMetas.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold">
                    <td colspan="17" class="text-right bg-gray p-1">Total</td>
                    <td class="text-right text-nowrap bg-gray p-1">{{ dinero(dblTotal) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
