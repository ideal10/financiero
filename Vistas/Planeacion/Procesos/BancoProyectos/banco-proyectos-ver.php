<?php
/**
 * Banco de proyectos > Ver: el código con sus vecinos y el estado, los avisos y el
 * formulario (_formulario.php).
 */
headerAdmin($data);
getModal('modalFuentes');
getModal('modalSectores');
getModal('modalProgramas');
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? 'Las modificaciones al proyecto cambian solas la adición, la reducción, el crédito y el contracrédito. Aquí puede corregirlos a mano.' : 'Solo puede consultar el proyecto.' ?></p>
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
                    <span class="badge" :class="strEstado !== 'S' ? 'badge-danger' : isInscrito ? 'badge-success' : 'badge-warning'">{{ strEstado !== 'S' ? 'Anulado' : isInscrito ? 'Inscrito' : 'No inscrito' }}</span>
                    <span class="panel-formulario__contador">BPIN {{ strBpin }}</span>
                </div>
            </header>
        </section>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <p v-if="strEstado !== 'S'" class="nota-ayuda nota-ayuda--alerta">El proyecto está anulado: no se puede modificar ni inscribir. Si hace falta, cree otro con el mismo BPIN.</p>
                <p v-else-if="isInscrito" class="nota-ayuda">El proyecto está inscrito. Si cambia sus valores, abra después la inscripción y guárdela para actualizar el valor inscrito.</p>
                <p v-else class="nota-ayuda">El proyecto no está inscrito: hágalo en Inscripción de proyectos para poder certificarlo.</p>
<?php require __DIR__.'/_formulario.php'; ?>
            </div>
        </div>
    </template>
<?php footerAdmin($data); ?>
