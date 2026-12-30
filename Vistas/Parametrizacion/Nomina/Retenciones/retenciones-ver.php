<?php
/**
 * Variables de retención > Ver: el código con sus vecinos, el estado y el formulario
 * (_formulario.php), que se edita si el usuario tiene permiso.
 *
 * @var array{editable: bool} $data
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => '',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Código', 'ir' => 'irA', 'anterior' => 'objVecinos.anterior', 'siguiente' => 'objVecinos.siguiente', 'modelo' => 'strNumero', 'alEscribir' => 'irAlNumero()'],
    'estado' => ['texto' => "objGuardado.estado === 'S' ? 'Activa' : 'Inactiva'", 'clase' => "(objGuardado.estado === 'S' ? 'badge-success' : 'badge-danger')"],
    'datos' => ['Nombre' => 'objGuardado.nombre', 'Descuentos con cuotas sin pagar' => 'usos'],
];
require dirname(__DIR__, 3).'/Templates/identidad.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? 'Es un descuento para pagarle a un tercero; la retención en la fuente no se configura aquí. No se inactiva mientras haya cuotas sin pagar.' : 'Es un descuento para pagarle a un tercero; la retención en la fuente no se configura aquí. Solo puede consultarlo.' ?></p>
<?php if ($data['editable']) { ?>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
<?php
if ($data['editable']) {
    $strVacio = 'No hay cuentas auxiliares activas con esa búsqueda.';
    require dirname(__DIR__, 2).'/Tesoreria/_ventana_cuentas.php';
}
footerAdmin($data);
?>
