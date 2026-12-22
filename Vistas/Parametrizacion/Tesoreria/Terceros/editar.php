<?php
/**
 * Terceros > Editar, que también es Ver para quien no puede editar: el id con
 * sus vecinos y el formulario (_formulario.php).
 */
headerAdmin($data);
?>
    <input type="hidden" value="<?= htmlspecialchars((string) $data['id'], ENT_QUOTES, 'UTF-8') ?>" ref="intId">
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? 'Los campos con (*) son obligatorios. El tipo de persona y el documento no se cambian.' : 'Solo puede consultar el tercero.' ?></p>
<?php if ($data['editable']) { ?>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } ?>
        </div>
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.previous" title="Tercero anterior" @click="irA(objVecinos.previous)">&lt;</button>
                        <span class="encabezado-acto__id">Id {{ intId }}</span>
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.next" title="Tercero siguiente" @click="irA(objVecinos.next)">&gt;</button>
                    </span>
                    <span class="badge" :class="strEstado === 'S' ? 'badge-success' : 'badge-danger'">{{ strEstado === 'S' ? 'Activo' : 'Desactivado' }}</span>
                    <span class="panel-formulario__contador">{{ strTercero }}</span>
                </div>
            </header>
        </section>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
