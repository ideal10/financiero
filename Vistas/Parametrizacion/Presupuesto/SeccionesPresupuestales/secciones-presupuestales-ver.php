<?php
/**
 * Secciones presupuestales > Ver: el id con sus vecinas, el formulario y el resumen, que
 * dice dónde se usa el código (_formulario.php).
 */
headerAdmin($data);
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? 'El código no se cambia si ya se usa en otra parte; el resumen dice dónde.' : 'Solo puede consultar la sección presupuestal.' ?></p>
<?php if ($data['editable']) { ?>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } ?>
        </div>
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.anterior" title="Sección anterior" @click="irA(objVecinos.anterior)">&lt;</button>
                        <span class="encabezado-acto__id">Id {{ intId }}</span>
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.siguiente" title="Sección siguiente" @click="irA(objVecinos.siguiente)">&gt;</button>
                    </span>
                    <span class="badge" :class="objGuardado.estado === 'S' ? 'badge-success' : 'badge-danger'">{{ objGuardado.estado === 'S' ? 'Activa' : 'Inactiva' }}</span>
                    <span class="panel-formulario__contador">{{ objGuardado.codigo }} - {{ objGuardado.nombre }}</span>
                </div>
            </header>
        </section>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
<?php footerAdmin($data); ?>
