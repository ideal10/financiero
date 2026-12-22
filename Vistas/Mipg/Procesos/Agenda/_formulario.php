<?php
/**
 * La ventana para crear o editar un evento, con su aviso, su repetición (solo
 * al crearlo) y los invitados.
 */
?>
    <div v-if="objForm" class="modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ objForm.id ? 'Editar evento' : 'Nuevo evento' }}</h5>
                    <button type="button" class="btn btn-close" aria-label="Cerrar" @click="cerrarFormulario()"><div></div><div></div></button>
                </div>
                <div class="modal-body gap-1">
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="evento-descripcion">Descripción<span class="text-danger">*</span></label>
                            <input id="evento-descripcion" ref="descripcion" type="text" v-model="objForm.description" maxlength="200">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="evento-fecha">Fecha<span class="text-danger">*</span></label>
                            <input id="evento-fecha" type="date" v-model="objForm.date">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="evento-inicio">Hora de inicio<span class="text-danger">*</span></label>
                            <input id="evento-inicio" type="time" v-model="objForm.start_time" @change="ajustarFinal()">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="evento-final">Hora final<span class="text-danger">*</span></label>
                            <input id="evento-final" type="time" v-model="objForm.end_time">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="evento-tipo">Tipo<span class="text-danger">*</span></label>
                            <select id="evento-tipo" v-model="objForm.type">
                                <option value="">Seleccione</option>
                                <option v-for="tipo in tiposActivos" :key="tipo.code" :value="tipo.code">{{ tipo.label }}</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="evento-prioridad">Prioridad<span class="text-danger">*</span></label>
                            <select id="evento-prioridad" v-model="objForm.priority">
                                <option value="">Seleccione</option>
                                <option v-for="prioridad in objOpciones.priorities" :key="prioridad.code" :value="prioridad.code">{{ prioridad.label }}</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="evento-lugar">Lugar</label>
                            <input id="evento-lugar" type="text" v-model="objForm.place" maxlength="200">
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="evento-enlace">Enlace de la reunión</label>
                            <input id="evento-enlace" type="url" v-model="objForm.link" maxlength="500" placeholder="https://">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="evento-aviso">Avisar</label>
                            <select id="evento-aviso" v-model="objForm.notice">
                                <option value="">No avisar</option>
                                <option v-for="aviso in avisos" :key="aviso.code" :value="aviso.code">{{ aviso.label }}</option>
                            </select>
                        </div>
                        <div v-if="objForm.notice !== ''" class="form-control">
                            <label class="form-label" for="evento-frecuencia">Repetir el aviso</label>
                            <select id="evento-frecuencia" v-model="objForm.notice_every">
                                <option value="">Una sola vez</option>
                                <option v-for="frecuencia in objOpciones.frequencies" :key="frecuencia" :value="frecuencia">Cada {{ frecuencia }} h</option>
                            </select>
                        </div>
                        <div v-if="!objForm.id" class="form-control">
                            <label class="form-label" for="evento-repite">Repetición</label>
                            <select id="evento-repite" v-model="objForm.repeat">
                                <option v-for="repeticion in objOpciones.repeats" :key="repeticion.code" :value="repeticion.code">{{ repeticion.label }}</option>
                            </select>
                        </div>
                        <div v-if="!objForm.id && objForm.repeat" class="form-control">
                            <label class="form-label" for="evento-hasta">Se repite hasta<span class="text-danger">*</span></label>
                            <input id="evento-hasta" type="date" v-model="objForm.repeat_until">
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="evento-invitar">Invitados</label>
                            <input id="evento-invitar" type="search" v-model="strInvitar" placeholder="Escriba el nombre, documento o cargo de un funcionario" autocomplete="off" @focus="getFuncionarios()">
                        </div>
                    </div>
                    <ul v-if="strInvitar.trim()" class="lista-rubros agenda-candidatos">
                        <li v-for="funcionario in candidatos" :key="funcionario.document" class="cursor-pointer" @click="invitar(funcionario)">
                            <div class="lista-rubros__cuerpo"><strong>{{ funcionario.name }}</strong><span>{{ funcionario.document }} · {{ funcionario.position }}</span></div>
                        </li>
                        <li v-if="!candidatos.length"><div class="lista-rubros__cuerpo">Ningún funcionario con usuario activo coincide.</div></li>
                    </ul>
                    <ul v-if="objForm.guests.length" class="lista-rubros agenda-candidatos">
                        <li v-for="(invitado, indice) in objForm.guests" :key="invitado.document">
                            <div class="lista-rubros__cuerpo">{{ invitado.name }}</div>
                            <button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar a ' + invitado.name" @click="objForm.guests.splice(indice, 1)">Quitar</button>
                        </li>
                    </ul>
                </div>
                <div class="modal-footer gap-1">
                    <button type="button" class="btn btn-white" @click="cerrarFormulario()">Cancelar</button>
                    <button type="button" class="btn btn-primary" @click="guardar()">Guardar</button>
                </div>
            </div>
        </div>
    </div>
