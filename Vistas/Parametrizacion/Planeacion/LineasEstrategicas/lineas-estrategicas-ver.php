<?php
/**
 * Líneas estratégicas > Ver: el código con sus vecinos y el estado, el formulario y
 * dónde se usa (_formulario.php).
 */
headerAdmin($data);
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? 'El plan de desarrollo no se cambia si la línea ya está en un plan indicativo; a la derecha se ve en cuáles.' : 'Solo puede consultar la línea estratégica.' ?></p>
<?php if ($data['editable']) { ?>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } ?>
        </div>
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.anterior" title="Anterior" @click="irA(objVecinos.anterior)">&lt;</button>
                        <input type="text" class="cdp-ver__numero" v-model="strNumero" inputmode="numeric" aria-label="Código del registro" title="Escriba otro código y pulse Enter para abrirlo" @change="irAlNumero()">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.siguiente" title="Siguiente" @click="irA(objVecinos.siguiente)">&gt;</button>
                    </span>
                    <span class="badge" :class="objGuardado.estado === 'S' ? 'badge-success' : 'badge-danger'">{{ objGuardado.estado === 'S' ? 'Activa' : 'Inactiva' }}</span>
                    <span class="panel-formulario__contador"><span class="badge" :style="{ backgroundColor: objGuardado.color }" :title="objGuardado.color">&nbsp;&nbsp;</span> {{ objGuardado.nombre }}</span>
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
