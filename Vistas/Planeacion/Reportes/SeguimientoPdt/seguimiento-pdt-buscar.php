<?php
/**
 * Planeación > Reportes > Seguimiento PDT: las metas del plan de desarrollo,
 * con lo certificado y lo ejecutado, y su resumen. Datos y métodos:
 * assets/js/Planeacion/Reportes/seguimiento_pdt.js.
 *
 * @var array<string, mixed> $data  planes: MetasPlanQuery::planes(); radiografia: URL base, vacía sin permiso
 */
use Modules\Planeacion\SeguimientoPdt\EstadoMeta;
use Modules\Planeacion\SeguimientoPdt\GrupoSeguimiento;
use Modules\Planeacion\SeguimientoPdt\SeguimientoSearch;

headerAdmin(['seccion' => 'Planeación › Reportes'] + $data);
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
?>
<?php require __DIR__.'/_datos.php'; ?>
    <div v-show="!isFiltrosOcultos">
        <p v-if="strModo === 'metas'" class="nota-ayuda">Todas las metas del plan, con lo programado, lo certificado y la ejecución de los proyectos que aportan a cada una. El avance es lo certificado de lo programado.</p>
        <p v-else class="nota-ayuda">Cuántas metas hay en cada estado y cómo va su presupuesto. El avance es el promedio de las metas programadas; una que pasa del 100 % cuenta como 100 %.</p>
        <div class="formulario-fila">
            <div class="form-control campo-md">
                <span class="form-label">Ver</span>
                <div class="segmentado" role="radiogroup" aria-label="Modo del reporte">
                    <button v-for="(nombre, clave) in modos" :key="clave" type="button" role="radio" :aria-checked="String(strModo === clave)" :class="{ 'segmentado--activo': strModo === clave }" @click="strModo = clave">{{ nombre }}</button>
                </div>
            </div>
<?php require __DIR__.'/_plan.php'; ?>
            <div v-if="strModo === 'resumen'" class="form-control campo-md">
                <label class="form-label" for="pdt-grupo">Agrupar por</label>
                <select id="pdt-grupo" v-model="strGrupo">
<?php foreach (GrupoSeguimiento::nombres() as $valor => $nombre) { ?>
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
            <div class="form-control campo-sm">
                <label class="form-label" for="pdt-recursos">Proyectos</label>
                <select id="pdt-recursos" v-model="objFiltros.recursos" @change="generar()">
                    <option value="">Todas las metas</option>
<?php foreach (SeguimientoSearch::recursos() as $valor => $nombre) { ?>
                    <option value="<?= $valor ?>"><?= $html($nombre) ?></option>
<?php } ?>
                </select>
            </div>
        </div>
        <div class="formulario-fila">
            <div class="form-control campo-xl">
                <span class="form-label">Estado</span>
                <div class="segmentado" role="radiogroup" aria-label="Estado">
                    <button type="button" role="radio" :aria-checked="String(objFiltros.estado === '')" :class="{ 'segmentado--activo': objFiltros.estado === '' }" @click="elegirEstado('')">Todas ({{ intTodas }})</button>
<?php foreach (EstadoMeta::nombres() as $estado => $nombre) { ?>
                    <button type="button" role="radio" :aria-checked="String(objFiltros.estado === '<?= $estado ?>')" :class="{ 'segmentado--activo': objFiltros.estado === '<?= $estado ?>' }" @click="elegirEstado('<?= $estado ?>')"><?= $html($nombre) ?> ({{ objEstados.<?= $estado ?> ?? 0 }})</button>
<?php } ?>
                </div>
            </div>
        </div>
<?php require __DIR__.'/_avisos.php'; ?>
    <h2 class="titulos m-0">Metas <span class="panel-formulario__contador">{{ arrMetas.length }}</span><template v-if="arrMetas.length"> · Avance {{ porcentaje(objTotal.avance) }} · {{ objTotal.cumplidas }} cumplidas</template></h2>
    <div class="table-responsive">
        <table v-if="strModo === 'metas'" class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Meta</th>
                    <th>Proyectos</th>
                    <th style="width: 1%" title="Cantidad de la meta para la vigencia elegida">Programado</th>
                    <th style="width: 1%" title="Cantidad de los certificados de proyecto vigentes, sin los anulados">Certificado</th>
                    <th style="width: 1%" title="Lo certificado de lo programado">Avance</th>
                    <th v-if="!isCuatrienio" style="width: 1%" title="Si la meta es acumulada, todo lo certificado de la meta del cuatrienio; si no, el promedio de los años programados">Cuatrienio</th>
                    <th style="width: 1%">Estado</th>
                    <th v-for="columna in columnas" :key="columna.campo" style="width: 1%" :title="columna.ayuda">{{ columna.nombre }}</th>
                    <th style="width: 1%" title="Lo obligado del presupuesto">Ejecución</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="meta in arrMetas" :key="meta.indicador + '-' + meta.codigo">
                    <td>
                        {{ meta.codigo }} - {{ meta.nombre }}
                        <div class="celda-secundaria">{{ meta.indicador }} - {{ meta.nombre_indicador }}</div>
                        <div class="celda-secundaria"><template v-if="meta.linea">Línea: {{ meta.linea }} · </template>Programa: {{ meta.programa }}</div>
                    </td>
                    <td>
                        <div v-for="proyecto in meta.proyectos" :key="proyecto.bpin">
                            <a v-if="strRadiografia" :href="urlProyecto(proyecto)" target="_blank" rel="noopener" title="Abrir la radiografía del proyecto">{{ proyecto.bpin }}</a>
                            <template v-else>{{ proyecto.bpin }}</template>
                            <div class="celda-secundaria">{{ proyecto.nombre }}</div>
                            <div v-if="meta.proyectos.length > 1" class="celda-secundaria">Certificado: {{ proyecto.certificado }} · Obligado: {{ dinero(proyecto.obligado) }}</div>
                            <div v-if="proyecto.repartido" class="celda-secundaria" title="Presupuesto no separa por meta: parte de estos recursos es de varias metas y se repartió según lo que cada una tiene en el banco">Repartido entre metas</div>
                        </div>
                        <span v-if="!meta.proyectos.length" class="text-danger">Sin proyecto</span>
                    </td>
                    <td class="text-right">{{ meta.programado }}<div class="celda-secundaria">{{ meta.unidad }}</div></td>
                    <td class="text-right text-nowrap">{{ meta.certificado }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(meta.avance) }}</td>
                    <td v-if="!isCuatrienio" class="text-right text-nowrap">{{ porcentaje(meta.avance_cuatrienio) }}<div class="celda-secundaria">{{ meta.acumulada ? meta.certificado_cuatrienio + ' de ' + meta.cuatrienio : 'No acumulada' }}</div></td>
                    <td class="text-center"><span class="badge" :class="clases[meta.estado]">{{ meta.nombre_estado }}</span></td>
                    <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(meta[columna.campo]) }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(meta.ejecucion) }}</td>
                </tr>
                <tr v-if="!arrMetas.length">
                    <td :colspan="columnas.length + (isCuatrienio ? 7 : 8)" class="text-center">{{ isLoading ? 'Cargando…' : strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrMetas.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="bg-secondary fw-bold">
                    <td :colspan="isCuatrienio ? 6 : 7" class="text-right">Total</td>
                    <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(objTotal[columna.campo]) }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(objTotal.ejecucion) }}</td>
                </tr>
            </tfoot>
        </table>
        <table v-else class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>{{ grupos[strGrupo] }}</th>
                    <th style="width: 1%">Metas</th>
<?php foreach (EstadoMeta::nombres() as $nombre) { ?>
                    <th style="width: 1%"><?= $html($nombre) ?></th>
<?php } ?>
                    <th style="width: 1%" title="El promedio de las metas programadas; una que pasa del 100 % cuenta como 100 %">Avance</th>
                    <th v-for="columna in columnas" :key="columna.campo" style="width: 1%" :title="columna.ayuda">{{ columna.nombre }}</th>
                    <th style="width: 1%" title="Lo obligado del presupuesto">Ejecución</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="grupo in arrResumen" :key="grupo.nombre">
                    <td>{{ grupo.nombre }}</td>
                    <td class="text-center">{{ grupo.metas }}</td>
                    <td v-for="(cantidad, estado) in grupo.estados" :key="estado" class="text-center">{{ cantidad }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(grupo.avance) }}</td>
                    <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(grupo[columna.campo]) }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(grupo.ejecucion) }}</td>
                </tr>
                <tr v-if="!arrResumen.length">
                    <td colspan="<?= count(EstadoMeta::cases()) + 8 ?>" class="text-center">{{ isLoading ? 'Cargando…' : strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrResumen.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="bg-secondary fw-bold">
                    <td class="text-right">Total</td>
                    <td class="text-center">{{ objTotal.metas }}</td>
                    <td v-for="(cantidad, estado) in objTotal.estados" :key="estado" class="text-center">{{ cantidad }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(objTotal.avance) }}</td>
                    <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(objTotal[columna.campo]) }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(objTotal.ejecucion) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
