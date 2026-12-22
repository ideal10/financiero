<?php
/**
 * Atención al Ciudadano > Ver: el número con sus vecinos y el estado; los
 * datos (_consulta.php) o, mientras nadie la haya visto, el formulario
 * (_formulario.php); y el historial de sus responsables.
 */
headerAdmin($data);
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '0' ?>" ref="isEditable">
    <template v-if="objRadicacion">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea"><?= $data['editable'] ? 'Nadie ha visto la radicación: puede modificarla, y también anularla con el botón Anular.' : 'Solo puede consultar e imprimir la radicación.' ?></p>
            <estado-formulario v-if="isEditable" modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
        <?php /* Only the part below scrolls: the number and the status stay in place. */ ?>
        <section class="panel-formulario radicacion-encabezado">
            <header class="panel-formulario__encabezado">
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.previous" title="Radicación anterior" @click="irA(objVecinos.previous)">&lt;</button>
                        <input type="text" class="encabezado-acto__id" v-model="strNumero" inputmode="numeric" aria-label="N° de radicación" title="Escriba un número y pulse Enter para abrirlo" @change="irA(strNumero)">
                        <button type="button" class="btn btn-primary btn-sm" :disabled="!objVecinos.next" title="Radicación siguiente" @click="irA(objVecinos.next)">&gt;</button>
                    </span>
                    <span class="badge" :class="'badge-' + objRadicacion.light">{{ objRadicacion.status_label }}</span>
                    <span class="panel-formulario__contador">{{ objRadicacion.concluded_label }}</span>
                </div>
                <dl class="datos-rubro radicacion-fechas">
                    <div><dt>Radicada</dt><dd>{{ fechaCorta(objRadicacion.date) }} {{ objRadicacion.time }}</dd></div>
                    <div><dt>Fecha límite</dt><dd>{{ objRadicacion.limit_label || '—' }}</dd></div>
                    <div><dt>Respuesta</dt><dd>{{ objRadicacion.answered_label || '—' }}</dd></div>
                    <div><dt>Radicó</dt><dd :title="objRadicacion.filed_by">{{ objRadicacion.filed_by || '—' }}</dd></div>
                </dl>
            </header>
        </section>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php require __DIR__.($data['editable'] ? '/_formulario.php' : '/_consulta.php'); ?>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Historial</h2>
                        <span class="panel-formulario__contador">{{ objRadicacion.history.length }}</span>
                    </header>
                    <ol v-if="objRadicacion.history.length" class="radicacion-historial">
                        <li v-for="movimiento in objRadicacion.history" :key="movimiento.id">
                            <div class="radicacion-historial__titulo">
                                <strong>{{ movimiento.name || movimiento.document }}</strong>
                                <span class="panel-formulario__contador">{{ movimiento.kind }}</span>
                                <span class="celda-secundaria">{{ movimiento.status_label }}</span>
                            </div>
                            <div class="celda-secundaria">
                                Asignada el {{ movimiento.assigned_date }} {{ movimiento.assigned_time }}<template v-if="movimiento.assigned_by"> por {{ movimiento.assigned_by }}</template><template v-if="movimiento.answered_date"> · Respondida el {{ movimiento.answered_date }} {{ movimiento.answered_time }}</template>
                            </div>
                            <p v-if="movimiento.answer || movimiento.query">{{ movimiento.answer || movimiento.query }}</p>
                            <div v-if="movimiento.files.length" class="lista-rubros__datos">
                                <span v-for="archivo in movimiento.files" :key="archivo.name">
                                    <a v-if="archivo.url" :href="archivo.url">{{ archivo.name }}</a>
                                    <template v-else>{{ archivo.name }} (no está en el servidor)</template>
                                </span>
                            </div>
                        </li>
                    </ol>
                    <div v-else class="panel-formulario__vacio"><span>La radicación no tiene movimientos.</span></div>
                </section>
            </div>
        </div>
    </template>
    <div v-else-if="strError" class="panel-formulario__vacio"><strong>{{ strError }}</strong></div>
<?php footerAdmin($data); ?>
