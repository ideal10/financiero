<?php
/**
 * Información Exógena > Formatos, Conceptos o Columnas calculadas > Ver. Quien
 * puede actualizar lo edita aquí mismo (_formulario.php).
 *
 * @var array{catalogo: string, editable: bool} $data
 */
$numeroIdentidad = 'objRegistro.code';
$nombreNumero = ['formatos' => 'Formato', 'conceptos' => 'Concepto', 'columnas' => 'Columna'][$data['catalogo']];
$datosIdentidad = ['Nombre' => 'objRegistro.name', 'Uso' => "objRegistro.used ? 'En uso' : 'Sin usar'"];
require dirname(__DIR__).'/_ver_encabezado.php';
?>
    <input type="hidden" id="catalogo" value="<?= $data['catalogo'] ?>">
    <template v-if="isCargado">
<?php require dirname(__DIR__).'/_ver_barra.php'; ?>
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
