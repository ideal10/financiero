<?php
/**
 * Plan indicativo > Ver: el código con sus vecinos y el estado, los avisos y el
 * formulario (_formulario.php).
 */
headerAdmin($data);
getModal('modalSectores');
getModal('modalProgramas');
getModal('modalProductos');
getModal('modalIndicadores');
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? 'Las metas de aquí son las que se eligen en el banco de proyectos.' : 'Solo puede consultar el plan indicativo.' ?></p>
<?php if ($data['editable']) { ?>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } ?>
        </div>
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!hayAnterior" title="Anterior" @click="nextItem('prev')">&lt;</button>
                        <input type="text" class="cdp-ver__numero" v-model="strNumero" inputmode="numeric" aria-label="Código del registro" title="Escriba otro código y pulse Enter para abrirlo" @change="irAlNumero()">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!haySiguiente" title="Siguiente" @click="nextItem('next')">&gt;</button>
                    </span>
                    <span class="badge" :class="intEstado === 'S' ? 'badge-success' : 'badge-danger'">{{ intEstado === 'S' ? 'Activo' : 'Inactivo' }}</span>
                    <span class="panel-formulario__contador">{{ formatCodigo(objPrograma.codigo, [2, 2]) }} - {{ objPrograma.nombre }}</span>
                </div>
            </header>
        </section>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php if ($data['editable']) { ?>
                <p class="nota-ayuda nota-ayuda--alerta">Si quita una meta o cambia su código, los proyectos que ya la usan la pierden, con sus recursos, al volverse a guardar.</p>
<?php } ?>
                <p v-if="intEstado !== 'S'" class="nota-ayuda nota-ayuda--alerta">El plan está inactivo: sus metas no se pueden elegir en el banco de proyectos.</p>
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
<?php footerAdmin($data); ?>
