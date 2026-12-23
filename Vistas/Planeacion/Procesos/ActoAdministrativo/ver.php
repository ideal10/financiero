<?php
/**
 * Acto administrativo de Planeación > Ver: se puede cambiar mientras no esté
 * finalizado ni anulado. Datos y métodos:
 * assets/js/Planeacion/Procesos/acto_administrativo.js.
 *
 * @var array<string, mixed> $data  consecutivo: el id; editable; activo; registra: si puede ver Modificación al proyecto
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Planeación › Modificaciones al proyecto',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Acto', 'ir' => 'irA', 'anterior' => 'idAnterior', 'siguiente' => 'idSiguiente', 'modelo' => 'strNumero', 'alEscribir' => 'irAlNumero()'],
    'estado' => ['texto' => 'strNombreEstado', 'clase' => 'claseEstado(strEstado)'],
    'datos' => ['Número del acto' => 'objGuardado.number', 'Fecha' => 'dmy(objGuardado.date)', 'Vigencia' => 'objGuardado.fiscalYear', 'Valor' => 'dinero(objGuardado.addition + objGuardado.reduction + objGuardado.transfer)'],
];
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '' ?>" ref="editable">
<?php require dirname(__DIR__, 3).'/Templates/identidad.php'; ?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Puede modificar los campos y reemplazar el documento (botón Guardar) mientras el acto no esté finalizado. Con rubros registrados, un valor no puede bajar de lo que ellos suman.<template v-if="strNoAnulable"> No se puede anular: {{ strNoAnulable }}</template></p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } elseif ($data['activo']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta: no tiene permiso para editar.</p>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta: el acto está {{ strNombreEstado.toLowerCase() }}.<template v-if="strEstado === 'F'"> Para cambiarlo, quite el finalizado en Modificación al proyecto.</template></p>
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
