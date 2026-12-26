<?php
/**
 * Solicitud de proyecto > Ver: los mismos pasos de Crear, abiertos en Revisar,
 * mientras no esté certificada ni anulada; si no, la ficha de solo consulta.
 * Datos y métodos: assets/js/Planeacion/Procesos/solicitud_proyecto.js.
 *
 * @var array<string, mixed> $data  editable; pendiente: si no está certificada ni anulada; certifica: si puede crear certificados
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Planeación › Ciclo de proyecto',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Solicitud', 'ir' => 'irA', 'anterior' => 'idAnterior', 'siguiente' => 'idSiguiente', 'modelo' => 'strNumero', 'alEscribir' => 'irAlNumero()'],
    'estado' => ['texto' => 'strNombreEstado', 'clase' => 'claseEstado(strEstado)'],
    'datos' => ['Fecha' => 'dmy(strFecha)', 'Vence' => 'dmy('.($data['editable'] ? 'vencimiento' : 'strVencimiento').')', 'Valor' => 'dinero(total)'],
];
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '' ?>" ref="editable">
<?php
require dirname(__DIR__, 3).'/Templates/identidad.php';
$textoGuardar = 'Guardar cambios';
if ($data['editable']) {
    require __DIR__.'/_proyectos.php';
}
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p v-if="strEstado === 'V'" class="nota-ayuda nota-ayuda--en-linea nota-ayuda--alerta">Venció sin certificarse. Para certificarla, cambie la fecha en el paso Proyecto y guarde: el plazo empieza de nuevo.</p>
            <p v-else class="nota-ayuda nota-ayuda--en-linea">{{ strAyuda }}<?php if ($data['certifica']) { ?> <a v-if="!hayCambios" :href="urlCertificado">Certificar esta solicitud</a><?php } ?></p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } elseif ($data['pendiente']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta: no tiene permiso para editar.</p>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta: <template v-if="objCertificado">tiene el <a :href="urlCertificado">certificado {{ objCertificado.consecutivo }} de {{ objCertificado.vigencia }}</a>. Para cambiarla, anule primero el certificado.</template><template v-else>está {{ strNombreEstado.toLowerCase() }}.</template></p>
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
