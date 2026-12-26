<?php
/**
 * Planeación > Reportes > Radiografía de proyectos: los de una vigencia, con lo
 * que tienen en el banco y en Presupuesto. Datos y métodos:
 * assets/js/Planeacion/Reportes/radiografia_proyecto_buscar.js.
 *
 * @var array<string, mixed> $data  vigencias: las que tienen datos; vigencia: con la que abre
 */
use Modules\Planeacion\RadiografiaProyecto\EstadoCuadre;

headerAdmin(['seccion' => 'Planeación › Reportes'] + $data);
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
?>
    <input type="hidden" ref="vigencia" value="<?= $html($data['vigencia']) ?>">
    <div v-show="!isFiltrosOcultos">
        <p class="nota-ayuda">Compara lo que cada proyecto tiene en el banco con su presupuesto y su ejecución. Ábralo con doble clic para ver qué no cuadra, por qué y dónde se arregla. Solo cuenta la vigencia actual del gasto, sin reservas ni cuentas por pagar.</p>
        <div class="formulario-fila">
            <div class="form-control campo-xs">
                <label class="form-label" for="vigencia">Vigencia</label>
                <select id="vigencia" v-model="objFiltros.vigencia" @change="cambiarVigencia()">
<?php foreach ($data['vigencias'] as $vigencia) { ?>
                    <option value="<?= $html($vigencia) ?>"><?= $html($vigencia) ?></option>
<?php } ?>
                </select>
            </div>
            <div class="form-control campo-xl">
                <label class="form-label" for="texto">Proyecto</label>
                <input type="search" id="texto" placeholder="BPIN, nombre, indicador o fuente" v-model="objFiltros.texto" @keyup.enter="getBusqueda()">
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="programa">Programa</label>
                <select id="programa" v-model="objFiltros.programa" @change="getBusqueda()">
                    <option value="">Todos</option>
                    <option v-for="programa in objOpciones.programas" :key="programa" :value="programa">{{ programa }}</option>
                </select>
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="fuente">Fuente</label>
                <select id="fuente" v-model="objFiltros.fuente" @change="getBusqueda()">
                    <option value="">Todas</option>
                    <option v-for="fuente in objOpciones.fuentes" :key="fuente.codigo" :value="fuente.codigo">{{ fuente.codigo }} - {{ fuente.nombre }}</option>
                </select>
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-primary" @click="getBusqueda()">Buscar</button>
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-white" title="Volver a los filtros iniciales" @click="limpiar()">Limpiar</button>
            </div>
        </div>
        <div class="formulario-fila">
            <div class="form-control campo-xl">
                <span class="form-label">Estado</span>
                <div class="segmentado" role="radiogroup" aria-label="Estado">
                    <button type="button" role="radio" :aria-checked="objFiltros.estado === ''" :class="{ 'segmentado--activo': objFiltros.estado === '' }" @click="elegirEstado('')">Todos ({{ intTodos }})</button>
<?php foreach (EstadoCuadre::nombres() as $estado => $nombre) { ?>
                    <button type="button" role="radio" :aria-checked="objFiltros.estado === '<?= $estado ?>'" :class="{ 'segmentado--activo': objFiltros.estado === '<?= $estado ?>' }" @click="elegirEstado('<?= $estado ?>')"><?= $html($nombre) ?> ({{ objEstados.<?= $estado ?> ?? 0 }})</button>
<?php } ?>
                </div>
            </div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <h2 class="titulos m-0">Proyectos <span class="panel-formulario__contador">{{ arrProyectos.length }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Proyecto</th>
                    <th v-for="columna in columnas" :key="columna.campo" style="width: 1%" :title="columna.ayuda">{{ columna.nombre }}</th>
                    <th>Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <template v-if="!isLoading">
                    <tr v-for="proyecto in arrProyectos" :key="proyecto.bpin" class="cursor-pointer" title="Doble clic para abrir la radiografía" @dblclick="abrir(proyecto.bpin)">
                        <td>
                            <strong>{{ proyecto.bpin }}</strong>
                            <div>{{ proyecto.nombre || 'Sin nombre' }}</div>
                            <div class="celda-secundaria">{{ proyecto.programa }}</div>
                        </td>
                        <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap" :class="{ 'text-danger': columna.alerta && proyecto[columna.campo] !== 0 }">{{ dinero(proyecto[columna.campo]) }}</td>
                        <td><span class="badge" :class="clases[proyecto.estado]">{{ proyecto.nombre_estado }}</span><div v-for="titulo in proyecto.revisar" :key="titulo" class="celda-secundaria">{{ titulo }}</div></td>
                        <td @dblclick.stop><div class="d-flex justify-center"><app-button size="sm" btn="editar" title="Abrir la radiografía" aria-label="Abrir la radiografía" @click="abrir(proyecto.bpin)"></app-button></div></td>
                    </tr>
                </template>
                <tr v-if="isLoading || !arrProyectos.length">
                    <td :colspan="columnas.length + 3" class="text-center">{{ isLoading ? 'Buscando…' : 'No hay proyectos con estos filtros.' }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrProyectos.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="bg-secondary fw-bold">
                    <td class="text-right">Total</td>
                    <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(total(columna.campo)) }}</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
