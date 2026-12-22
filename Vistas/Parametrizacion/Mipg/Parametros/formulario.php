<?php
/**
 * Crear y Ver de los parámetros de MIPG (ParametroMipgController): el código
 * con sus vecinos y el estado; y los campos de cada pantalla
 * ($data['formulario']) o, sin permiso de edición, sus datos (_consulta.php).
 * Datos y métodos: assets/js/Parametrizacion/Mipg/parametro.js.
 */
headerAdmin($data);
$esNuevo = $data['tipo_pagina'] === 1;
$nota = $data['editable']
    ? 'Los campos con <span class="text-danger">*</span> son obligatorios.'.($esNuevo ? ' El código se asigna al guardar.' : '')
    : 'Solo puede consultar el registro.';
?>
    <template v-if="blnListo">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $nota ?></p>
<?php if ($data['editable']) { ?>
            <estado-formulario modo="<?= $esNuevo ? 'creacion' : 'edicion' ?>" :cambios="hayCambios"></estado-formulario>
<?php } ?>
        </div>
<?php if (! $esNuevo) { ?>
        <?php /* Only the part below scrolls: the code and the status stay in place. */ ?>
        <section class="panel-formulario radicacion-encabezado">
            <header class="panel-formulario__encabezado">
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="objVecinos.previous === null" title="Registro anterior" @click="irA(objVecinos.previous)">&lt;</button>
                        <input type="text" class="encabezado-acto__id" v-model="strCodigo" aria-label="Código" title="Escriba un código y pulse Enter para abrirlo" @change="irA(strCodigo)">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="objVecinos.next === null" title="Registro siguiente" @click="irA(objVecinos.next)">&gt;</button>
                    </span>
                    <span class="badge" :class="objRegistro.active ? 'badge-success' : 'badge-danger'">{{ objRegistro.active ? 'Activo' : 'Inactivo' }}</span>
                </div>
            </header>
        </section>
<?php } ?>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/'.($data['editable'] ? $data['formulario'] : '_consulta.php'); ?>
            </div>
        </div>
    </template>
    <div v-else-if="strError" class="panel-formulario__vacio"><strong>{{ strError }}</strong></div>
<?php footerAdmin($data); ?>
