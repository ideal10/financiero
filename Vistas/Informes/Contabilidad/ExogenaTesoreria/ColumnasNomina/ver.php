<?php
/**
 * Exógena Tesorería > Columnas 2276 > Ver. Quien puede actualizar la edita aquí
 * mismo (_formulario.php).
 *
 * @var array{editable: bool} $data
 */
$numeroIdentidad = 'objRegistro.code';
$nombreNumero = 'Columna';
$datosIdentidad = ['Nombre' => 'objRegistro.name', 'Número' => 'objRegistro.id'];
require dirname(__DIR__, 2).'/Exogena/_ver_encabezado.php';
?>
    <template v-if="isCargado">
<?php require dirname(__DIR__, 2).'/Exogena/_ver_barra.php'; ?>
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
