<?php
/**
 * Contabilidad > Recursos > Catálogo de cuentas NICSP > Ver: la cuenta y, con
 * permiso de actualizar, el cambio de su descripción y su naturaleza. Anular y
 * Eliminar están en la barra de botones. Datos y métodos: assets/js/Contabilidad/Recursos/catalogo_cuentas.js.
 *
 * @var array{titulo_pagina: string, editable: bool} $data
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Contabilidad › Recursos',
    'listo' => 'isCargado',
    'numero' => ['texto' => 'txtCuenta'],
    'estado' => ['texto' => "objGuardada.estado === 'S' ? 'Activo' : 'Inactivo'", 'clase' => "objGuardada.estado === 'S' ? 'badge-success' : 'badge-danger'"],
    'datos' => ['Tipo' => 'strTipo', 'Naturaleza' => 'nombreNaturaleza(objGuardada.naturaleza)', 'Descripción' => 'objGuardada.descripcion'],
];
require dirname(__DIR__, 3).'/Templates/identidad.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? 'Puede cambiar la descripción y la naturaleza. El número y el tipo no cambian.' : 'No tiene permiso para cambiar los datos de la cuenta.' ?></p>
<?php if ($data['editable']) { ?>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } ?>
        </div>
<?php if ($data['editable']) { ?>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos de la cuenta</h2></header>
<?php require __DIR__.'/_datos.php'; ?>
                    </section>
<?php require __DIR__.'/_resumen.php'; ?>
                </div>
            </div>
        </div>
<?php } ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
