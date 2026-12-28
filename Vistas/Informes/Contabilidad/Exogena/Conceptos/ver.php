<?php
/**
 * Información Exógena > Configurar conceptos > Ver. Quien puede actualizar lo
 * edita aquí mismo (_formulario.php).
 *
 * @var array{editable: bool} $data
 */
$numeroIdentidad = 'strCodigo';
$nombreNumero = 'Concepto';
$datosIdentidad = ['Nombre' => "objRegistro.name || 'Ya no está en el catálogo'", 'Creado' => 'fechaCorta(objRegistro.date)'];
require dirname(__DIR__).'/_ver_encabezado.php';
?>
    <template v-if="isCargado">
<?php require dirname(__DIR__).'/_ver_barra.php'; ?>
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
