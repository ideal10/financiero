<?php
/**
 * Información Exógena > Generar exógena. Datos y métodos:
 * assets/js/Informes/Contabilidad/exogena_generar.js.
 *
 * @var array{anio: int} $data
 */
headerAdmin(['seccion' => true] + $data);
?>
    <input type="hidden" ref="anioActual" value="<?= (int) $data['anio'] ?>">
    <p class="nota-ayuda" :class="{ 'nota-ayuda--alerta': isDesactualizado }" role="status">{{ strAviso }}</p>
    <div v-show="!isFiltrosOcultos">
        <div class="formulario-fila">
            <div class="form-control campo-xl">
                <label class="form-label" for="formato">Formato<span class="text-danger">*</span></label>
                <select id="formato" v-model="objFiltros.formato">
                    <option value="">Seleccione</option>
                    <option v-for="formato in arrFormatos" :key="formato.code" :value="formato.code">{{ formato.code }} - {{ formato.name }}</option>
                </select>
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="anio">Año<span class="text-danger">*</span></label>
                <input type="text" id="anio" class="text-center" inputmode="numeric" maxlength="4" v-model="objFiltros.anio" @keyup.enter="generar()">
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-md btn-primary" :disabled="isLoading" @click="generar()">Generar</button>
            </div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <div v-if="objGenerado" class="resumen-busqueda">
        <span aria-live="polite">Formato {{ objGenerado.formato }} · Año {{ objGenerado.anio }} · {{ arrFilas.length }} {{ arrFilas.length === 1 ? 'fila' : 'filas' }}</span>
    </div>
    <div class="table-responsive">
        <table class="table fw-normal">
            <thead v-if="arrColumnas.length">
                <tr class="text-center">
                    <th v-for="(columna, i) in arrColumnas" :key="i" :style="arrFormas[i].ancho">{{ columna.name }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(fila, i) in arrFilas" :key="i">
                    <td v-for="(celda, j) in fila" :key="j" :class="arrFormas[j].clase">{{ arrColumnas[j].amount ? dinero(celda) : celda }}</td>
                </tr>
                <tr v-if="!arrFilas.length">
                    <td :colspan="arrColumnas.length || 1" class="text-center">{{ strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrFilas.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold bg-gray">
                    <td v-if="intFijas" :colspan="intFijas" class="p-1 text-right">Totales:</td>
                    <td v-for="(total, i) in arrTotales.slice(intFijas)" :key="i" class="p-1 text-right text-nowrap">{{ dinero(total) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
