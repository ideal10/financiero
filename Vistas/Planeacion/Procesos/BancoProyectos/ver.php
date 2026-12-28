<?php
/**
 * Banco de proyectos > Ver: los mismos pasos de Crear, abiertos en Revisar, si
 * se puede cambiar; si no, la ficha de solo consulta. Datos y métodos:
 * assets/js/Planeacion/Procesos/banco_proyectos.js.
 *
 * @var array<string, mixed> $data  editable; activo: si no está anulado; inscribe y radiografia: si puede abrir esas pantallas
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Parametrización › Planeación',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Proyecto', 'ir' => 'irA', 'anterior' => 'idAnterior', 'siguiente' => 'idSiguiente', 'modelo' => 'strNumero', 'alEscribir' => 'irAlNumero()'],
    'estado' => ['texto' => 'strNombreEstado', 'clase' => 'claseEstado(strEstado)'],
    'datos' => ['BPIN' => 'strBpin', 'Registro' => 'dmy(strFecha)', 'Actualizado' => 'dmy(strActualizacion)', 'Valor vigente' => 'dinero(total)'],
];
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '' ?>" ref="editable">
<?php
require dirname(__DIR__, 3).'/Templates/identidad.php';
$textoGuardar = 'Guardar cambios';
if ($data['editable']) {
    require __DIR__.'/_ventanas.php';
}
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
<?php if (! $data['activo']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta: el proyecto está anulado. Si hace falta, cree otro con el mismo BPIN.</p>
<?php } else { ?>
            <p v-if="!objInscripcion" class="nota-ayuda nota-ayuda--en-linea nota-ayuda--alerta">Falta inscribirlo para poder solicitar recursos.<?php if ($data['inscribe']) { ?> <a href="<?= URL ?>/planeacion/procesos/inscripcion-proyecto/crear">Inscribir proyectos</a><?php } ?></p>
            <p v-else-if="isInscripcionDistinta" class="nota-ayuda nota-ayuda--en-linea nota-ayuda--alerta">La <a :href="urlInscripcion">inscripción {{ objInscripcion.id }}</a> quedó con {{ dinero(objInscripcion.valor) }}. Ábrala y guárdela para llevarle el valor de hoy.</p>
<?php if ($data['editable']) { ?>
            <p v-else class="nota-ayuda nota-ayuda--en-linea">{{ strAyuda }}</p>
<?php } else { ?>
            <p v-else class="nota-ayuda nota-ayuda--en-linea">Solo consulta: no tiene permiso para editar.</p>
<?php } ?>
<?php } ?>
<?php if ($data['radiografia']) { ?>
            <a class="btn btn-sm btn-white text-nowrap ms-2 me-2" :href="urlRadiografia" title="Lo solicitado, certificado y ejecutado del proyecto">Ver radiografía</a>
<?php } ?>
<?php if ($data['editable']) { ?>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } ?>
        </div>
<?php if ($data['editable']) {
    require __DIR__.'/_formulario.php';
} else { ?>
        <div class="page-scroll-body">
            <div class="pantalla-paneles paso-formulario">
<?php require __DIR__.'/_resumen.php'; ?>
            </div>
        </div>
<?php } ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
