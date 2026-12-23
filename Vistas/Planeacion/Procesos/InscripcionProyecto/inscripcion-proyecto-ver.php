<?php
/**
 * Inscripción de proyectos > Ver: el código con sus vecinos y el estado, los avisos y el
 * formulario (_formulario.php).
 */
headerAdmin($data);
getModal('modalBancoProyectos');
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?php if ($data['editable']) { ?><template v-if="strEstado === 'S'">Se puede cambiar la fecha; los datos del proyecto se cambian en el banco. Al guardar se toma su valor actual.</template><template v-else>Solo consulta: el estado de la inscripción no permite cambiarla.</template><?php } else { ?>Solo puede consultar la inscripción.<?php } ?></p>
<?php if ($data['editable']) { ?>
            <estado-formulario v-if="strEstado === 'S'" modo="edicion" :cambios="hayCambios"></estado-formulario>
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
                    <span class="badge" :class="strEstado === 'S' ? 'badge-success' : strEstado === 'A' ? 'badge-warning' : 'badge-danger'">{{ strEstado === 'S' ? 'Activo' : strEstado === 'A' ? 'Con certificados' : 'Anulado' }}</span>
                    <span class="panel-formulario__contador">BPIN {{ objProyecto.bpin }}</span>
                </div>
            </header>
        </section>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <p v-if="strEstado === 'A'" class="nota-ayuda nota-ayuda--alerta">El proyecto tiene certificados expedidos: la inscripción no se puede modificar ni anular.</p>
                <p v-if="strEstado === 'N'" class="nota-ayuda nota-ayuda--alerta">La inscripción está anulada y no se puede modificar. Para usar el proyecto, inscríbalo de nuevo.</p>
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
<?php footerAdmin($data); ?>
