<?php
/**
 * La tarea abierta: qué se pide y para cuándo, quién la asignó y los
 * archivos; el cuadro para responder; el remitente, si la radicó un
 * ciudadano; y el historial.
 */
?>
            <div v-if="objTarea" class="pantalla-paneles">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado tareas-detalle__encabezado">
                        <div class="encabezado-acto">
                            <strong>N° {{ objTarea.number }}</strong>
                            <span class="badge" :class="'badge-' + objTarea.light">{{ objTarea.status_label }}</span>
                            <span v-if="objTarea.expects" class="panel-formulario__contador">{{ objTarea.expects }}</span>
                            <span v-if="objTarea.progress" class="panel-formulario__contador">{{ objTarea.progress }}</span>
                            <span class="panel-formulario__contador">{{ objTarea.external ? 'Externa' : 'Interna' }}</span>
                        </div>
                        <span class="tareas-detalle__plazo" :class="'tareas-detalle__plazo--' + objTarea.group">{{ objTarea.due_label }}</span>
                    </header>
                    <p class="tareas-detalle__descripcion">{{ objTarea.description }}</p>
                    <p v-if="objTarea.holder" class="tareas-detalle__nota"><strong>Tarea de su cargo{{ objTarea.position ? ': ' + objTarea.position : '' }}</strong>Está a nombre de {{ objTarea.holder }}.<template v-if="acciones.length"> Si la responde, quedará a nombre de usted.</template></p>
                    <p v-if="objTarea.activity" class="tareas-detalle__nota"><strong>Su actividad</strong>{{ objTarea.activity }}</p>
                    <p v-if="objTarea.message" class="tareas-detalle__nota"><strong>Mensaje de {{ objTarea.assigned_by }}</strong>{{ objTarea.message }}</p>
                    <dl class="datos-rubro radicacion-datos">
                        <div v-if="esMia"><dt>Se la asignó</dt><dd>{{ objTarea.assigned_by || '—' }}</dd></div>
                        <div v-if="esMia"><dt>Asignada</dt><dd>{{ objTarea.assigned_date || '—' }}</dd></div>
                        <div v-else><dt>Asignada</dt><dd>{{ fechaCorta(objTarea.date) }}</dd></div>
                        <div><dt>Fecha límite</dt><dd>{{ fechaCorta(objTarea.limit) || 'Sin límite' }}</dd></div>
                        <div><dt>Tipo</dt><dd>{{ objTarea.type || '—' }}</dd></div>
                    </dl>
                    <div v-if="objTarea.files.length" class="tareas-detalle__archivos">
                        <strong>Archivos</strong>
                        <span class="lista-rubros__datos">
                            <span v-for="archivo in objTarea.files" :key="archivo.name">
                                <a v-if="archivo.url" :href="archivo.url">{{ archivo.name }}</a>
                                <template v-else>{{ archivo.name }} (no está en el servidor)</template>
                            </span>
                        </span>
                    </div>
                    <footer v-if="objTarea.can_annul" class="panel-formulario__pie">
                        <span class="celda-secundaria">Al anularla, nadie más podrá responderla.</span>
                        <button type="button" class="btn btn-danger" @click="anular()">Anular tarea</button>
                    </footer>
                </section>

<?php require __DIR__.'/_responder.php'; ?>

                <section v-if="objTarea.sender" class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Remitente</h2></header>
                    <dl class="datos-rubro radicacion-datos">
                        <div class="radicacion-datos__ancho"><dt>Nombre</dt><dd>{{ objTarea.sender.name || 'Sin nombre registrado' }}</dd></div>
                        <div><dt>Documento</dt><dd>{{ objTarea.sender.document || 'Sin documento' }}</dd></div>
                        <div><dt>Pide respuesta</dt><dd>{{ objTarea.sender.answer }}</dd></div>
                        <div><dt>Correo electrónico</dt><dd>{{ objTarea.sender.email || '—' }}</dd></div>
                        <div><dt>Teléfono</dt><dd>{{ [objTarea.sender.phone, objTarea.sender.mobile].filter(Boolean).join(' · ') || '—' }}</dd></div>
                        <div><dt>Dirección</dt><dd>{{ objTarea.sender.address || '—' }}</dd></div>
                    </dl>
                </section>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Historial</h2>
                        <span class="panel-formulario__contador">{{ objTarea.history.length }}</span>
                    </header>
                    <ol v-if="objTarea.history.length" class="radicacion-historial">
                        <li v-for="movimiento in objTarea.history" :key="movimiento.id" :class="{ 'tareas-historial--abierto': movimiento.open }">
                            <div class="radicacion-historial__titulo">
                                <strong>{{ movimiento.name || movimiento.document }}</strong>
                                <span class="panel-formulario__contador">{{ movimiento.kind }}</span>
                                <span class="celda-secundaria">{{ movimiento.status_label }}</span>
                            </div>
                            <div class="celda-secundaria">
                                Asignada el {{ movimiento.assigned_date }} {{ movimiento.assigned_time }}<template v-if="movimiento.assigned_by"> por {{ movimiento.assigned_by }}</template><template v-if="movimiento.answered_date"> · Respondida el {{ movimiento.answered_date }} {{ movimiento.answered_time }}</template>
                            </div>
                            <p v-if="movimiento.process"><em>Actividad:</em> {{ movimiento.process }}</p>
                            <p v-if="movimiento.query"><em>Le escribieron:</em> {{ movimiento.query }}</p>
                            <p v-if="movimiento.answer"><em>Respondió:</em> {{ movimiento.answer }}</p>
                            <div v-if="movimiento.files.length" class="lista-rubros__datos">
                                <span v-for="archivo in movimiento.files" :key="archivo.name">
                                    <a v-if="archivo.url" :href="archivo.url">{{ archivo.name }}</a>
                                    <template v-else>{{ archivo.name }} (no está en el servidor)</template>
                                </span>
                            </div>
                        </li>
                    </ol>
                    <div v-else class="panel-formulario__vacio"><span>La tarea no tiene movimientos.</span></div>
                </section>
            </div>
