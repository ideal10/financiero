<?php
/**
 * Retenciones Pagos > Editar: el código con sus vecinas, lo que está mal
 * parametrizado y los datos (_formulario.php), solo de consulta para quien no
 * puede escribir.
 */
headerAdmin($data);
?>
    <input type="hidden" value="<?= htmlspecialchars($data['codigo'], ENT_QUOTES, 'UTF-8') ?>" ref="strCodigo">
    <template v-if="isCargado">
<?php if ($data['editable']) {
    require dirname(__DIR__, 2).'/Ingresos/_buscador.php';
} ?>
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Los campos con (*) son obligatorios. Lo que guarde se usa en las próximas obligaciones, egresos y liquidaciones.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Con este detalle se contabiliza la retención cuando se aplica en un pago.</p>
<?php } ?>
        </div>
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.previous" title="Retención anterior" @click="irA(objVecinos.previous)">&lt;</button>
                        <span class="encabezado-acto__id">{{ strCodigo }}</span>
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.next" title="Retención siguiente" @click="irA(objVecinos.next)">&gt;</button>
                    </span>
                    <span class="badge" :class="isActivo ? 'badge-success' : 'badge-danger'">{{ isActivo ? 'Activo' : 'Inactivo' }}</span>
                    <span class="panel-formulario__contador">{{ objCabecera.nombre }}</span>
                </div>
            </header>
        </section>
        <p v-if="objAdvertencias.errores.length" class="nota-ayuda nota-ayuda--alerta"><strong>Mal parametrizada, no se puede usar:</strong> {{ objAdvertencias.errores.join(' ') }}</p>
        <p v-if="objAdvertencias.avisos.length" class="nota-ayuda nota-ayuda--alerta"><strong>Revise:</strong> {{ objAdvertencias.avisos.join(' ') }}</p>
        <p v-if="arrPorElegir.length" class="nota-ayuda nota-ayuda--alerta"><strong>Ya no están en los catálogos y quedaron vacíos; elíjalos otra vez:</strong> {{ arrPorElegir.join('; ') }}.</p>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
