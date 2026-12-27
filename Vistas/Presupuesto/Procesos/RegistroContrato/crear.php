<?php
/**
 * Presupuesto > Registro de contratos > Crear, en cinco pasos. Datos y métodos:
 * assets/js/Presupuesto/Procesos/RegistroContrato/registro_contrato_formulario.js.
 *
 * @var array<string, mixed> $data
 */
headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data);
$textoGuardar = 'Guardar registro';
?>
    <input type="hidden" value="0" ref="intId">
<?php require __DIR__.'/_ventanas.php'; ?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">{{ strAyudaPaso }}</p>
            <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
        </div>
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
