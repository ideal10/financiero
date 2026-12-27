<?php
/**
 * Presupuesto > Solicitud de CDP > Ver: los mismos pasos de Crear, abiertos en
 * Revisar, mientras esté pendiente y sin CDP; si no, la ficha, donde todavía se
 * puede cambiar la fecha, el objeto y las vigencias futuras. Datos y métodos:
 * assets/js/Presupuesto/Procesos/SolicitudCdp/solicitud_cdp.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Presupuesto › Procesos',
    'listo' => 'isCargado',
    'numero' => ['nombre' => 'Solicitud', 'ir' => 'ir', 'anterior' => 'objGuardada.previous', 'siguiente' => 'objGuardada.next', 'modelo' => 'strNumero', 'alEscribir' => 'ir(Number(strNumero))'],
    'estado' => ['texto' => '(estados[objGuardada.status]?.nombre ?? objGuardada.status)', 'clase' => "(estados[objGuardada.status]?.clase ?? 'badge-warning')"],
    'datos' => ['Fecha' => 'dmy(objGuardada.requestDate)', 'Vence' => 'dmy(objGuardada.expiryDate)', 'Vigencia' => 'objGuardada.fiscalYear', 'Valor' => "'$' + \$formatNumber(objGuardada.total)"],
];
$textoGuardar = 'Guardar cambios';
?>
    <input type="hidden" ref="vigencia" value="<?= htmlspecialchars((string) $data['vigencia'], ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" ref="consecutivo" value="<?= (int) $data['consecutivo'] ?>">
<?php
require dirname(__DIR__, 3).'/Templates/identidad.php';
require __DIR__.'/_certificados.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <ui-alert v-if="isEditable" class="nota-ayuda--en-linea" tone="warning">{{ strAyuda }}</ui-alert>
            <ui-alert v-else-if="isParcial" class="nota-ayuda--en-linea" tone="warning">Puede cambiar la fecha, el objeto y las vigencias futuras. Lo demás ya no: {{ strMotivoRubros }}</ui-alert>
            <ui-alert v-else class="nota-ayuda--en-linea" tone="info">Solo consulta: {{ objGuardada.status === 'N' ? 'está anulada.' : 'no tiene permiso para editar.' }}</ui-alert>
            <estado-formulario v-if="isEditable || isParcial" modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
    <template v-if="isCargado && isEditable">
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <template v-else-if="isCargado">
        <div class="page-scroll-body">
            <div class="pantalla-paneles paso-formulario">
                <ui-panel v-if="isParcial" title="Lo que puede cambiar">
                    <div class="panel-formulario__rejilla">
                        <elegir-fecha v-model="objSolicitud.request_date" etiqueta="Fecha de la solicitud" :minima="strFechaMinima" :maxima="strFechaMaxima"></elegir-fecha>
                        <ui-textarea id="objeto" class="campo-ancho" label="Objeto" required v-model="objSolicitud.purpose"></ui-textarea>
                    </div>
                </ui-panel>
<?php
require __DIR__.'/_resumen.php';
require __DIR__.'/_futuras.php';
?>
            </div>
        </div>
    </template>
<?php footerAdmin($data); ?>
