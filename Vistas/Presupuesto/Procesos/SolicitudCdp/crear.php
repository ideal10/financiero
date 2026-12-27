<?php
/**
 * Presupuesto > Solicitud de CDP > Crear, en cuatro pasos. Datos y métodos:
 * assets/js/Presupuesto/Procesos/SolicitudCdp/solicitud_cdp.js.
 *
 * @var array<string, mixed> $data  certificado: el id del certificado de proyecto con que abre, o 0; certificado_paa: el del plan de adquisiciones
 */
headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data);
$textoGuardar = 'Guardar solicitud';
?>
    <input type="hidden" ref="certificado" value="<?= (int) $data['certificado'] ?>">
    <input type="hidden" ref="certificadoPaa" value="<?= (int) $data['certificado_paa'] ?>">
<?php require __DIR__.'/_certificados.php'; ?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <ui-alert class="nota-ayuda--en-linea" tone="warning">{{ strAyuda }}</ui-alert>
            <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
        </div>
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
