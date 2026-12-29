<?php
/**
 * Planeación > Reportes > Seguimiento PDT: las metas del plan de desarrollo,
 * con su avance físico y financiero, y su resumen. Datos y métodos:
 * assets/js/Planeacion/Reportes/seguimiento_pdt.js.
 *
 * @var array<string, mixed> $data  planes: MetasPlanQuery::planes(); radiografia: URL base, vacía sin permiso
 */
use Modules\Planeacion\SeguimientoPdt\GrupoSeguimiento;
use Modules\Planeacion\SeguimientoPdt\RangoAvance;
use Modules\Planeacion\SeguimientoPdt\SeguimientoSearch;

headerAdmin(['seccion' => 'Planeación › Reportes'] + $data);
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
?>
<?php require __DIR__.'/_datos.php'; ?>
    <div v-show="!isFiltrosOcultos">
        <p v-if="isFisico" class="nota-ayuda">El avance físico es la cantidad certificada de la programada hasta la fecha de corte: sale de los certificados de proyecto, no de una medición de lo entregado. El de un grupo es el promedio de sus metas programadas; una que pasa del 100 % cuenta como 100 %.</p>
        <p v-else class="nota-ayuda">El presupuesto y la ejecución de los proyectos que aportan a cada meta, hasta la fecha de corte. Solo salen las metas con recursos.</p>
        <div class="formulario-fila">
            <div class="form-control campo-md">
                <span class="form-label">Ver</span>
                <div class="segmentado" role="radiogroup" aria-label="Modo del reporte">
                    <button v-for="(nombre, clave) in modos" :key="clave" type="button" role="radio" :aria-checked="String(strModo === clave)" :class="{ 'segmentado--activo': strModo === clave }" @click="strModo = clave">{{ nombre }}</button>
                </div>
            </div>
<?php require __DIR__.'/_plan.php'; ?>
            <div class="form-control campo-sm">
                <label class="form-label" for="pdt-corte">Fecha de corte</label>
                <input type="date" id="pdt-corte" :min="objLimites.desde" :max="objLimites.hasta" v-model="objFiltros.corte" @change="generar()">
            </div>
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
                <span class="form-label">Rango de avance físico</span>
                <div class="segmentado" role="radiogroup" aria-label="Rango de avance físico">
                    <button type="button" role="radio" :aria-checked="String(objFiltros.estado === '')" :class="{ 'segmentado--activo': objFiltros.estado === '' }" @click="elegirEstado('')">Todas ({{ intTodas }})</button>
<?php foreach (RangoAvance::cases() as $rango) { ?>
                    <button type="button" role="radio" title="<?= $html($rango->limites()) ?>" :aria-checked="String(objFiltros.estado === '<?= $rango->value ?>')" :class="{ 'segmentado--activo': objFiltros.estado === '<?= $rango->value ?>' }" @click="elegirEstado('<?= $rango->value ?>')"><?= $html($rango->nombre()) ?> ({{ objEstados.<?= $rango->value ?> ?? 0 }})</button>
<?php } ?>
                </div>
            </div>
        </div>
<?php require __DIR__.'/_avisos.php'; ?>
    <div class="opciones-tarjeta mb-2" role="tablist" aria-label="Partes del seguimiento">
        <button v-for="(parte, clave) in partes" :key="clave" type="button" role="tab" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strParte === clave }" :aria-selected="String(strParte === clave)" @click="strParte = clave"><strong>{{ parte.nombre }}</strong><span>{{ parte.resumen }}</span></button>
    </div>
    <h2 class="titulos m-0">Metas <span class="panel-formulario__contador">{{ arrDeLaParte.length }}</span><template v-if="arrDeLaParte.length && isFisico"> · Avance {{ porcentaje(objTotal.avance) }} · {{ objTotal.cumplidas }} con el 100 % o más</template></h2>
    <div class="table-responsive">
        <table v-if="strModo === 'metas'" class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th :style="{ minWidth: isFisico ? '18rem' : '12rem' }">Meta</th>
                    <th :style="{ minWidth: isFisico ? '14rem' : '11rem' }">Proyectos</th>
                    <template v-if="isFisico">
                        <th style="width: 1%" title="Cantidad de la meta para la vigencia elegida">Programado</th>
                        <th style="width: 1%" title="Cantidad de los certificados de proyecto vigentes hasta la fecha de corte, sin los anulados">Certificado</th>
                        <th style="width: 1%" title="Lo certificado de lo programado">Avance</th>
                        <th v-if="!isCuatrienio" style="width: 1%" title="Si la meta es acumulada, todo lo certificado de la meta del cuatrienio; si no, el promedio de los años programados">Cuatrienio</th>
                        <th style="width: 1%">Rango</th>
                    </template>
                    <template v-else>
                        <th v-for="columna in [...columnas, ...porcentajes]" :key="columna.campo" style="width: 1%" :title="columna.ayuda">{{ columna.nombre }}</th>
                    </template>
                </tr>
            </thead>
            <tbody>
                <tr v-for="meta in arrDeLaParte" :key="meta.indicador + '-' + meta.codigo">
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
                            <div v-if="meta.proyectos.length > 1" class="celda-secundaria">{{ isFisico ? 'Certificado: ' + proyecto.certificado : 'Obligado: ' + dinero(proyecto.obligado) }}</div>
                            <div v-if="!isFisico && proyecto.repartido" class="celda-secundaria" title="Presupuesto no separa por meta: parte de estos recursos es de varias metas y se repartió según lo que cada una tiene en el banco">Repartido entre metas</div>
                        </div>
                        <span v-if="!meta.proyectos.length" class="celda-secundaria">Sin recursos</span>
                    </td>
                    <template v-if="isFisico">
                        <td class="text-right">{{ meta.programado }}<div class="celda-secundaria">{{ meta.unidad }}</div></td>
                        <td class="text-right text-nowrap">{{ meta.certificado }}</td>
                        <td class="text-right text-nowrap">{{ porcentaje(meta.avance) }}</td>
                        <td v-if="!isCuatrienio" class="text-right text-nowrap">{{ porcentaje(meta.avance_cuatrienio) }}<div class="celda-secundaria">{{ meta.acumulada ? meta.certificado_cuatrienio + ' de ' + meta.cuatrienio : 'No acumulada' }}</div></td>
                        <td class="text-center text-nowrap"><span :class="clases[meta.rango]">{{ meta.nombre_rango }}</span></td>
                    </template>
                    <template v-else>
                        <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(meta[columna.campo]) }}</td>
                        <td v-for="columna in porcentajes" :key="columna.campo" class="text-right text-nowrap">{{ porcentaje(meta[columna.campo]) }}</td>
                    </template>
                </tr>
                <tr v-if="!arrDeLaParte.length">
                    <td :colspan="isFisico ? (isCuatrienio ? 6 : 7) : columnas.length + porcentajes.length + 2" class="text-center">{{ isLoading ? 'Cargando…' : strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrDeLaParte.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr v-if="isFisico" class="bg-secondary fw-bold">
                    <td colspan="4" class="text-right">Avance promedio</td>
                    <td class="text-right text-nowrap">{{ porcentaje(objTotal.avance) }}</td>
                    <td :colspan="isCuatrienio ? 1 : 2"></td>
                </tr>
                <tr v-else class="bg-secondary fw-bold">
                    <td colspan="2" class="text-right">Total</td>
                    <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(objTotal[columna.campo]) }}</td>
                    <td v-for="columna in porcentajes" :key="columna.campo" class="text-right text-nowrap">{{ porcentaje(objTotal[columna.campo]) }}</td>
                </tr>
            </tfoot>
        </table>
        <table v-else class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="min-width: 18rem">{{ grupos[strGrupo] }}</th>
                    <th style="width: 1%" :title="isFisico ? 'Las del plan' : 'Las que tienen recursos'">Metas</th>
                    <template v-if="isFisico">
<?php foreach (RangoAvance::cases() as $rango) { ?>
                        <th style="width: 1%" title="<?= $html($rango->limites()) ?>"><?= $html($rango->nombre()) ?></th>
<?php } ?>
                        <th style="width: 1%" title="El promedio de las metas programadas; una que pasa del 100 % cuenta como 100 %">Avance</th>
                    </template>
                    <template v-else>
                        <th v-for="columna in [...columnas, ...porcentajes]" :key="columna.campo" style="width: 1%" :title="columna.ayuda">{{ columna.nombre }}</th>
                    </template>
                </tr>
            </thead>
            <tbody>
                <tr v-for="grupo in arrResumen" :key="grupo.nombre">
                    <td>{{ grupo.nombre }}</td>
                    <template v-if="isFisico">
                        <td class="text-center">{{ grupo.metas }}</td>
                        <td v-for="(cantidad, rango) in grupo.rangos" :key="rango" class="text-center">{{ cantidad }}</td>
                        <td class="text-right text-nowrap">{{ porcentaje(grupo.avance) }}</td>
                    </template>
                    <template v-else>
                        <td class="text-center">{{ grupo.con_recursos }}</td>
                        <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(grupo[columna.campo]) }}</td>
                        <td v-for="columna in porcentajes" :key="columna.campo" class="text-right text-nowrap">{{ porcentaje(grupo[columna.campo]) }}</td>
                    </template>
                </tr>
                <tr v-if="!arrResumen.length">
                    <td :colspan="isFisico ? <?= count(RangoAvance::cases()) + 3 ?> : columnas.length + porcentajes.length + 2" class="text-center">{{ isLoading ? 'Cargando…' : strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrResumen.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="bg-secondary fw-bold">
                    <td class="text-right">Total</td>
                    <template v-if="isFisico">
                        <td class="text-center">{{ objTotal.metas }}</td>
                        <td v-for="(cantidad, rango) in objTotal.rangos" :key="rango" class="text-center">{{ cantidad }}</td>
                        <td class="text-right text-nowrap">{{ porcentaje(objTotal.avance) }}</td>
                    </template>
                    <template v-else>
                        <td class="text-center">{{ objTotal.con_recursos }}</td>
                        <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ dinero(objTotal[columna.campo]) }}</td>
                        <td v-for="columna in porcentajes" :key="columna.campo" class="text-right text-nowrap">{{ porcentaje(objTotal[columna.campo]) }}</td>
                    </template>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
