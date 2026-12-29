<?php
/**
 * Exógena Tesorería > formato > Ver. Quien puede actualizar cambia aquí los
 * códigos de las líneas. Datos y métodos:
 * assets/js/Informes/Contabilidad/exogena_tesoreria_formatos.js.
 *
 * @var array{formato: string, editable: bool} $data
 */
$numeroIdentidad = 'objRegistro.id';
$nombreNumero = 'Documento';
$estadoIdentidad = ['texto' => 'estadoNombre(objRegistro.estado)', 'clase' => 'estadoClase(objRegistro.estado)'];
$datosIdentidad = ['Fecha' => 'fechaCorta(objRegistro.fecha)', 'Vigencia' => 'objRegistro.vigencia', 'Concepto' => 'objRegistro.descripcion'];
require dirname(__DIR__, 2).'/Exogena/_ver_encabezado.php';
?>
    <input type="hidden" id="formato" value="<?= htmlspecialchars($data['formato'], ENT_QUOTES, 'UTF-8') ?>">
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">{{ isEditable ? 'Puede cambiar el código de las líneas y guardar. Lo demás queda como se generó.' : 'Solo consulta: no tiene permiso para actualizar.' }}</p>
            <estado-formulario v-if="isEditable" modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
<?php require __DIR__.'/_lineas.php'; ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
