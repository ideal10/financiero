<?php
/**
 * La ventana de los recordatorios diarios: el formulario y todos los del
 * usuario, los activos primero.
 */
?>
    <div v-if="objRecordatorio" class="modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Recordatorios</h5>
                    <button type="button" class="btn btn-close" aria-label="Cerrar" @click="cerrarRecordatorios()"><div></div><div></div></button>
                </div>
                <div class="modal-body gap-1">
                    <p class="nota-ayuda">Un recordatorio avisa todos los días, desde la fecha y hora que escoja hasta el día del evento.</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="recordatorio-descripcion">Descripción<span class="text-danger">*</span></label>
                            <input id="recordatorio-descripcion" type="text" v-model="objRecordatorio.description" maxlength="200">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="recordatorio-evento">Fecha del evento<span class="text-danger">*</span></label>
                            <input id="recordatorio-evento" type="date" v-model="objRecordatorio.event_date">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="recordatorio-desde">Recordar desde<span class="text-danger">*</span></label>
                            <input id="recordatorio-desde" type="date" v-model="objRecordatorio.remind_from_date">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="recordatorio-hora">A partir de las</label>
                            <select id="recordatorio-hora" v-model="objRecordatorio.remind_from_hour">
                                <option v-for="hora in objOpciones.hours" :key="hora.code" :value="hora.code">{{ hora.label }}</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="recordatorio-frecuencia">Cada</label>
                            <select id="recordatorio-frecuencia" v-model="objRecordatorio.frequency">
                                <option v-for="frecuencia in objOpciones.frequencies" :key="frecuencia" :value="frecuencia">{{ frecuencia }} h</option>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex gap-1">
                        <button type="button" class="btn btn-primary" @click="guardarRecordatorio()">{{ objRecordatorio.id ? 'Guardar cambios' : 'Agregar' }}</button>
                        <button v-if="objRecordatorio.id" type="button" class="btn btn-white" @click="objRecordatorio = recordatorioVacio()">Cancelar la edición</button>
                    </div>
                    <ul v-if="arrRecordatorios.length" class="lista-rubros">
                        <li v-for="recordatorio in arrRecordatorios" :key="recordatorio.id">
                            <div class="lista-rubros__cuerpo">
                                <strong>{{ recordatorio.description }}</strong>
                                <span>Para el {{ recordatorio.event_date_label }} · desde el {{ recordatorio.remind_from_label }}, cada {{ recordatorio.frequency }} h</span>
                            </div>
                            <span class="badge" :class="!recordatorio.active ? 'badge-success' : (recordatorio.overdue ? 'badge-danger' : 'badge-warning')">{{ !recordatorio.active ? 'Cumplido' : (recordatorio.overdue ? 'Vencido' : 'Activo') }}</span>
                            <button type="button" class="btn btn-sm btn-white" @click="objRecordatorio = { ...recordatorio }">Editar</button>
                            <button type="button" class="btn btn-sm btn-primary" @click="cumplirRecordatorio(recordatorio)">{{ recordatorio.active ? 'Cumplir' : 'Reabrir' }}</button>
                            <button type="button" class="btn btn-sm btn-danger" @click="eliminarRecordatorio(recordatorio)">Eliminar</button>
                        </li>
                    </ul>
                    <div v-else class="panel-formulario__vacio">No tiene recordatorios.</div>
                </div>
            </div>
        </div>
    </div>
