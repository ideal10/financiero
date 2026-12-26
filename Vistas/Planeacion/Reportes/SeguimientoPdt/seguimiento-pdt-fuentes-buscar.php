<?php
/**
 * Planeación > Reportes > Seguimiento PDT por fuentes: cuánto pone cada fuente
 * en el plan de desarrollo, en qué metas y cuánto se ha ejecutado. Datos y
 * métodos: assets/js/Planeacion/Reportes/seguimiento_pdt_fuentes.js.
 *
 * @var array<string, mixed> $data  los de _datos.php
 */
use Modules\Planeacion\MetasPlan\EstadoEjecucion;
use Modules\Planeacion\SeguimientoPdt\TipoFuente;

headerAdmin(['seccion' => 'Planeación › Reportes'] + $data);
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
?>
<?php require __DIR__.'/_datos.php'; ?>
    <div v-show="!isFiltrosOcultos">
        <p v-if="strModo === 'fuentes'" class="nota-ayuda">Lo que cada fuente pone en las metas del plan y cuánto se ha ejecutado. Pulse el código de una fuente para ver sus metas y proyectos.</p>
        <p v-else class="nota-ayuda">Las fuentes de cada meta y proyecto. La cantidad certificada se reparte entre las fuentes según el valor certificado de cada una; la obligada es la que equivale a lo obligado.</p>
        <div class="formulario-fila">
            <div class="form-control campo-md">
                <span class="form-label">Ver</span>
                <div class="segmentado" role="radiogroup" aria-label="Modo del reporte">
                    <button v-for="(nombre, clave) in modos" :key="clave" type="button" role="radio" :aria-checked="String(strModo === clave)" :class="{ 'segmentado--activo': strModo === clave }" @click="strModo = clave">{{ nombre }}</button>
                </div>
            </div>
<?php require __DIR__.'/_plan.php'; ?>
            <multiselect class="campo-md" tag="fuente" title="Fuente" placeholder="Todas" search="true" format=" - " :values="['codigo']" :showup="['codigo']" :options="objOpciones.fuentes" v-model="objFiltros.fuente" @cerrar="alCerrarFuentes()">
                <template v-slot="{ options }">
                    <multiselect-option v-for="opcion in options" :key="opcion.codigo" :tag="'fuente' + opcion.codigo" :data="opcion" :checked="opcion.is_checked ?? false">{{ opcion.codigo }} - {{ opcion.nombre }}</multiselect-option>
                </template>
            </multiselect>
            <div class="form-control campo-md">
                <label class="form-label" for="pdt-tipo">Tipo de fuente</label>
                <select id="pdt-tipo" v-model="objFiltros.tipo" @change="generar()">
                    <option value="">Todos</option>
<?php foreach (TipoFuente::nombres() as $valor => $nombre) { ?>
                    <option value="<?= $valor ?>"><?= $html($nombre) ?></option>
<?php } ?>
                </select>
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-white" title="Volver a los filtros iniciales" @click="limpiar()">Limpiar</button>
            </div>
        </div>
        <div class="formulario-fila">
<?php require __DIR__.'/_busqueda.php'; ?>
        </div>
        <div class="formulario-fila">
            <div class="form-control campo-xl">
                <span class="form-label">Estado de los recursos</span>
                <div class="segmentado" role="radiogroup" aria-label="Estado de los recursos">
                    <button type="button" role="radio" :aria-checked="String(objFiltros.estado === '')" :class="{ 'segmentado--activo': objFiltros.estado === '' }" @click="elegirEstado('')">Todos ({{ intTodas }})</button>
<?php foreach (EstadoEjecucion::nombres() as $estado => $nombre) { ?>
                    <button type="button" role="radio" :aria-checked="String(objFiltros.estado === '<?= $estado ?>')" :class="{ 'segmentado--activo': objFiltros.estado === '<?= $estado ?>' }" @click="elegirEstado('<?= $estado ?>')"><?= $html($nombre) ?> ({{ objEstados.<?= $estado ?> ?? 0 }})</button>
<?php } ?>
                </div>
            </div>
        </div>
<?php require __DIR__.'/_avisos.php'; ?>
    <h2 v-if="strModo === 'fuentes'" class="titulos m-0">Fuentes <span class="panel-formulario__contador">{{ objTotal.fuentes ?? 0 }}</span></h2>
    <h2 v-else class="titulos m-0">Metas <span class="panel-formulario__contador">{{ arrMetas.length }}</span></h2>
    <div class="table-responsive">
        <table v-if="strModo === 'fuentes'" class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Fuente</th>
                    <th style="width: 1%" title="Las metas que financia">Metas</th>
                    <th style="width: 1%">Proyectos</th>
                    <th v-for="columna in columnas" :key="columna.campo" style="width: 1%" :title="columna.ayuda">{{ columna.nombre }}</th>
                    <th style="width: 1%" title="Presupuesto menos comprometido">Sin comprometer</th>
                    <th style="width: 1%" title="Lo que pone del presupuesto de la tabla">Del total</th>
                    <th style="width: 1%" title="Lo obligado del presupuesto">Ejecución</th>
                </tr>
            </thead>
            <tbody>
                <template v-for="grupo in arrTipos" :key="grupo.tipo.codigo">
                    <tr v-for="(fila, indice) in [grupo.tipo, ...grupo.fuentes]" :key="fila.codigo" :class="{ 'bg-secondary fw-bold': indice === 0 }">
                        <td v-if="indice === 0">{{ fila.nombre }}</td>
                        <td v-else><a href="#" title="Ver sus metas y proyectos" @click.prevent="verFuente(fila.codigo)">{{ fila.codigo }}</a><div class="celda-secundaria">{{ fila.nombre }}</div></td>
                        <td class="text-center">{{ fila.metas }}</td>
                        <td class="text-center">{{ fila.proyectos }}</td>
                        <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(fila[columna.campo]) }}</td>
                        <td class="text-right text-nowrap" :class="{ 'text-danger': fila.sin_comprometer < 0 }">{{ dinero(fila.sin_comprometer) }}</td>
                        <td class="text-right text-nowrap">{{ porcentaje(fila.participacion) }}</td>
                        <td class="text-right text-nowrap">{{ porcentaje(fila.ejecucion) }}</td>
                    </tr>
                </template>
                <tr v-if="!arrTipos.length">
                    <td :colspan="columnas.length + 6" class="text-center">{{ isLoading ? 'Cargando…' : strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrTipos.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="bg-secondary fw-bold">
                    <td class="text-right">Total</td>
                    <td class="text-center">{{ objTotal.metas }}</td>
                    <td class="text-center">{{ objTotal.proyectos }}</td>
                    <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(objTotal[columna.campo]) }}</td>
                    <td class="text-right text-nowrap">{{ dinero(objTotal.sin_comprometer) }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(objTotal.participacion) }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(objTotal.ejecucion) }}</td>
                </tr>
            </tfoot>
        </table>
        <table v-else class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Proyecto</th>
                    <th style="width: 14%">Fuente</th>
                    <th style="width: 1%" title="La parte de la cantidad certificada que paga la fuente">Cantidad certificada</th>
                    <th style="width: 1%" title="La cantidad que equivale a lo obligado, al costo por unidad de lo certificado">Cantidad obligada</th>
                    <th v-for="columna in columnas" :key="columna.campo" style="width: 1%" :title="columna.ayuda">{{ columna.nombre }}</th>
                    <th style="width: 1%" title="Lo obligado del presupuesto">Ejecución</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <template v-for="meta in arrMetas" :key="meta.indicador + '-' + meta.codigo">
                    <tr class="bg-secondary">
                        <td colspan="4">
                            <strong>{{ meta.codigo }} - {{ meta.nombre }}</strong>
                            <div class="celda-secundaria">{{ meta.indicador }} - {{ meta.nombre_indicador }} · Programado: {{ meta.programado }} {{ meta.unidad }} · Certificado: {{ meta.certificado }} ({{ porcentaje(meta.avance) }})</div>
                        </td>
                        <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap fw-bold">{{ dinero(meta[columna.campo]) }}</td>
                        <td class="text-right text-nowrap fw-bold">{{ porcentaje(meta.ejecucion) }}</td>
                        <td></td>
                    </tr>
                    <tr v-for="(recurso, indice) in meta.recursos" :key="indice">
                        <td>
                            <a v-if="strRadiografia" :href="urlProyecto(recurso)" target="_blank" rel="noopener" title="Abrir la radiografía del proyecto">{{ recurso.bpin }}</a>
                            <template v-else>{{ recurso.bpin }}</template>
                            <div class="celda-secundaria">{{ recurso.proyecto }}</div>
                        </td>
                        <td>{{ recurso.fuente }} ({{ recurso.medio_pago }})<div class="celda-secundaria">{{ recurso.nombre_fuente }}</div><div v-if="recurso.repartido" class="celda-secundaria" title="Presupuesto no separa por meta: este recurso es de varias metas y se repartió según lo que cada una tiene en el banco">Repartido entre metas</div></td>
                        <td class="text-right">{{ recurso.cantidad }}</td>
                        <td class="text-right">{{ recurso.cantidad_obligada }}</td>
                        <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(recurso[columna.campo]) }}</td>
                        <td class="text-right text-nowrap">{{ porcentaje(recurso.ejecucion) }}</td>
                        <td class="text-center"><span class="badge" :class="clases[recurso.estado]">{{ recurso.nombre_estado }}</span></td>
                    </tr>
                </template>
                <tr v-if="!arrMetas.length">
                    <td :colspan="columnas.length + 6" class="text-center">{{ isLoading ? 'Cargando…' : strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrMetas.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="bg-secondary fw-bold">
                    <td colspan="4" class="text-right">Total</td>
                    <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(objTotal[columna.campo]) }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(objTotal.ejecucion) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
