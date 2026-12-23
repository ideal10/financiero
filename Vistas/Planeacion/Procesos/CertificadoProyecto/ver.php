<?php
/**
 * Certificado de proyecto > Ver: solo cambian la fecha y el objeto, mientras
 * esté vigente. Datos y métodos:
 * assets/js/Planeacion/Procesos/certificado_proyecto.js.
 *
 * @var array<string, mixed> $data  editable, vigencia; vigente: si no está anulado
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Planeación › Ciclo de proyecto',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Certificado', 'ir' => 'irA', 'anterior' => 'idAnterior', 'siguiente' => 'idSiguiente', 'modelo' => 'strNumero', 'alEscribir' => 'irAlNumero()'],
    'estado' => ['texto' => 'strNombreEstado', 'clase' => 'claseEstado(strEstado)'],
    'datos' => ['Vigencia' => 'strVigencia', 'Fecha' => 'dmy(strFecha)', 'Solicitud' => "objSolicitud?.id ?? '—'", 'Valor' => 'dinero(objSolicitud?.total)'],
];
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '' ?>" ref="editable">
    <input type="hidden" value="<?= $data['vigencia'] ?>" ref="vigencia">
<?php require dirname(__DIR__, 3).'/Templates/identidad.php'; ?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Puede cambiar la fecha y el objeto. Los recursos y las cantidades no: para corregirlos, anule el certificado y expida otro.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta: <?= $data['vigente'] ? 'no tiene permiso para editar' : 'está anulado' ?>.</p>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
