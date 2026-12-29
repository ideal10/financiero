<?php
/**
 * Exógena Tesorería > formato > Crear: genera las líneas del año y las guarda.
 * Datos y métodos:
 * assets/js/Informes/Contabilidad/exogena_tesoreria_formatos.js.
 *
 * @var array{formato: string, hoy: string} $data
 */
headerAdmin(['seccion' => true] + $data);
?>
    <input type="hidden" id="formato" value="<?= htmlspecialchars($data['formato'], ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" ref="hoy" value="<?= htmlspecialchars($data['hoy'], ENT_QUOTES, 'UTF-8') ?>">
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Genere las líneas del año desde Tesorería, escriba el código de las que lo necesiten y guarde.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="formulario-fila">
        <div class="form-control campo-md">
            <label class="form-label" for="fecha">Fecha<span class="text-danger">*</span></label>
            <input type="date" id="fecha" v-model="objForm.fecha">
        </div>
        <div class="form-control campo-xl">
            <label class="form-label" for="descripcion">Concepto<span class="text-danger">*</span></label>
            <input type="text" id="descripcion" maxlength="100" v-model="objForm.descripcion">
        </div>
        <div class="form-control campo-sm">
            <label class="form-label" for="vigencia">Vigencia<span class="text-danger">*</span></label>
            <select id="vigencia" v-model="objForm.vigencia">
                <option value="">Seleccione</option>
                <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-md btn-primary" :disabled="isLoading" @click="generar()">Generar</button>
        </div>
    </div>
<?php require __DIR__.'/_lineas.php'; ?>
<?php footerAdmin($data); ?>
