<?php
/**
 * Formatos Exógena Tesorería > 1476 y 1481. Datos y métodos:
 * assets/js/Informes/Contabilidad/exogena_tesoreria_formato.js.
 *
 * @var array{formato: string, vigencias: list<string>} $data
 */
headerAdmin(['seccion' => true] + $data);
?>
    <input type="hidden" data-formato value="<?= htmlspecialchars($data['formato'], ENT_QUOTES, 'UTF-8') ?>">
    <p class="nota-ayuda" :class="{ 'nota-ayuda--alerta': isDesactualizado }" role="status">{{ strAviso }}</p>
    <div class="formulario-fila">
        <div class="form-control campo-sm">
            <label class="form-label" for="vigencia">Vigencia<span class="text-danger">*</span></label>
            <select id="vigencia" v-model="objFiltros.vigencia">
                <option value="">Seleccione</option>
<?php foreach ($data['vigencias'] as $vigencia) { ?>
                <option value="<?= htmlspecialchars($vigencia, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($vigencia, ENT_QUOTES, 'UTF-8') ?></option>
<?php } ?>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-md btn-primary" :disabled="isLoading" @click="generar()">Generar</button>
        </div>
    </div>
    <div v-if="objGenerado" class="resumen-busqueda">
        <span aria-live="polite">Vigencia {{ objGenerado.vigencia }} · {{ arrFilas.length }} {{ arrFilas.length === 1 ? 'fila' : 'filas' }}</span>
    </div>
    <div class="table-responsive">
        <table class="table fw-normal">
            <thead v-if="arrColumnas.length">
                <tr class="text-center">
                    <th v-for="(columna, i) in arrColumnas" :key="i">{{ columna }}</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(fila, i) in arrFilas" :key="i">
                    <td v-for="(celda, j) in fila" :key="j" :class="arrClases[j]">{{ arrClases[j].includes('text-right') ? dinero(celda) : celda }}</td>
                </tr>
                <tr v-if="!arrFilas.length">
                    <td :colspan="arrColumnas.length || 1" class="text-center">{{ strVacio }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
