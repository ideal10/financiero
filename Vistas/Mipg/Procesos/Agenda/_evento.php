<?php
/**
 * La ventana de un evento: sus datos, los invitados y lo que se puede hacer
 * con él. Solo su dueño lo cambia; un invitado acepta o rechaza.
 */
?>
    <div v-if="objEvento" class="modal" @click.self="cerrarEvento()">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ objEvento.description }}</h5>
                    <button type="button" class="btn btn-close" aria-label="Cerrar" @click="cerrarEvento()"><div></div><div></div></button>
                </div>
                <div class="modal-body gap-1">
                    <div class="encabezado-acto">
                        <span class="badge" :class="'badge-' + objEvento.light">{{ objEvento.status_label }}</span>
                        <span class="panel-formulario__contador">{{ objEvento.type_label }}</span>
                        <span class="panel-formulario__contador"><span class="agenda-punto" :style="{ backgroundColor: objEvento.color }"></span> {{ objEvento.priority_label }}</span>
                        <span v-if="objEvento.repeats" class="panel-formulario__contador">Se repite</span>
                    </div>
                    <dl class="datos-rubro radicacion-datos">
                        <div><dt>Fecha</dt><dd>{{ objEvento.long_date }}</dd></div>
                        <div><dt>Hora</dt><dd>{{ objEvento.time_label }}</dd></div>
                        <div v-if="objEvento.place"><dt>Lugar</dt><dd>{{ objEvento.place }}</dd></div>
                        <div v-if="objEvento.link"><dt>Enlace</dt><dd><a :href="objEvento.link" target="_blank" rel="noopener noreferrer">{{ objEvento.link }}</a></dd></div>
                        <div v-if="objEvento.owner"><dt>Lo invitó</dt><dd>{{ objEvento.owner }}</dd></div>
                        <div><dt>Aviso</dt><dd>{{ objEvento.notice_label }}</dd></div>
                    </dl>
                    <template v-if="objEvento.guests.length">
                        <strong>Invitados</strong>
                        <ul class="lista-rubros">
                            <li v-for="invitado in objEvento.guests" :key="invitado.document">
                                <div class="lista-rubros__cuerpo">{{ invitado.name }}</div>
                                <span class="badge" :class="{ pendiente: 'badge-warning', aceptada: 'badge-success', rechazada: 'badge-danger' }[invitado.answer]">{{ invitado.answer_label }}</span>
                            </li>
                        </ul>
                    </template>
                    <div v-if="blnAplazar" class="formulario-fila">
                        <div class="form-control campo-lg"><label class="form-label" for="aplazar-fecha">Nueva fecha</label><input id="aplazar-fecha" type="date" v-model="objAplazar.date"></div>
                        <div class="form-control campo-lg"><label class="form-label" for="aplazar-hora">Hora de inicio</label><input id="aplazar-hora" type="time" v-model="objAplazar.start_time"></div>
                        <div class="form-control campo-accion"><button type="button" class="btn btn-primary" @click="aplazar()">Aplazar</button></div>
                    </div>
                    <p class="nota-ayuda">Agregar a <a :href="objEvento.google_url" target="_blank" rel="noopener noreferrer">Google Calendar</a>, <a :href="objEvento.outlook_url" target="_blank" rel="noopener noreferrer">Outlook</a> o <a :href="objEvento.file_url">descargar .ics</a>.</p>
                </div>
                <div class="modal-footer gap-1">
                    <template v-if="objEvento.own">
                        <button type="button" class="btn btn-danger" @click="eliminar()">Eliminar</button>
                        <button type="button" class="btn btn-white" @click="editar()">Editar</button>
                        <button v-if="objEvento.status !== 'cumplido' && !blnAplazar" type="button" class="btn btn-white" @click="iniciarAplazar()">Aplazar</button>
                        <button v-if="objEvento.status !== 'cumplido'" type="button" class="btn btn-primary" @click="cumplir(true)">Marcar cumplido</button>
                        <button v-else type="button" class="btn btn-primary" @click="cumplir(false)">Volver a pendiente</button>
                    </template>
                    <template v-else-if="objEvento.status === 'pendiente'">
                        <button v-if="objEvento.answer !== 'rechazada'" type="button" class="btn btn-white" @click="responder(objEvento, false)">Rechazar</button>
                        <button v-if="objEvento.answer !== 'aceptada'" type="button" class="btn btn-primary" @click="responder(objEvento, true)">Aceptar</button>
                    </template>
                </div>
            </div>
        </div>
    </div>
