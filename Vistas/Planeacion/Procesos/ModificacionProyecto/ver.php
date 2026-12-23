<?php
/**
 * Modificación al proyecto > Ver: se puede cambiar mientras el acto no esté
 * finalizado. Datos y métodos:
 * assets/js/Planeacion/Procesos/modificacion_proyecto.js.
 *
 * @var array<string, mixed> $data  consecutivo: el id del acto; tipo; editable; activo; reabre: si puede quitar el finalizado; actos: si puede ver los actos
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Planeación › Modificaciones al proyecto',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Acto', 'ir' => 'irA', 'anterior' => 'idAnterior', 'siguiente' => 'idSiguiente', 'modelo' => 'strNumero', 'alEscribir' => 'irAlNumero()'],
    'estado' => ['texto' => 'strNombreEstado', 'clase' => 'claseEstado(strEstado)'],
    'datos' => ['Modificación' => 'strNombreTipo', 'N.º del acto' => 'objActo.consecutivo', 'Fecha' => 'dmy(objActo.fecha)', 'Autorizado' => 'dinero(objActo.valor)'],
];
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '' ?>" ref="editable">
    <input type="hidden" value="<?= (int) $data['tipo'] ?>" ref="tipo">
<?php
require dirname(__DIR__, 3).'/Templates/identidad.php';
if ($data['editable']) {
    require __DIR__.'/_rubros.php';
}
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Puede cambiar los rubros mientras el acto no esté finalizado. Para finalizarlo, cada modificación del acto debe sumar lo autorizado.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } elseif ($data['activo']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta: no tiene permiso para editar.</p>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta: el acto está finalizado.</p>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php if ($data['reabre']) { ?>
                <div class="finalizar-acto finalizar-acto--lista">
                    <div>
                        <strong>El acto está finalizado</strong>
                        <span class="celda-secundaria">Para cambiar los rubros o el acto, quite el finalizado. El motivo queda en la auditoría.</span>
                    </div>
                    <button type="button" class="btn btn-white ms-auto" :disabled="isLoading" @click="reabrir()">Quitar el finalizado</button>
                </div>
<?php } ?>
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
