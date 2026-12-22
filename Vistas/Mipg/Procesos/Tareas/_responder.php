<?php
/**
 * El cuadro para responder: qué hacer con la tarea, y los campos que pide
 * esa acción. Solo sale mientras el servidor dice que la tarea la permite.
 */
?>
                <section v-if="acciones.length" class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>¿Qué va a hacer?</h2></header>
                    <div class="opciones-tarjeta tareas-acciones" role="radiogroup" aria-label="Qué hacer con la tarea">
                        <button v-for="accion in acciones" :key="accion.codigo" type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': objRespuesta.accion === accion.codigo }"
                            :aria-checked="objRespuesta.accion === accion.codigo" @click="elegirAccion(accion.codigo)">
                            <strong>{{ accion.nombre }}</strong>
                            <span>{{ accion.efecto }}</span>
                        </button>
                    </div>
                    <template v-if="accionElegida">
                        <div class="form-control radicacion-campo">
                            <label class="form-label" for="tareas-texto">{{ accionElegida.texto }}<span v-if="accionElegida.codigo !== 'compartir'" class="text-danger">*</span> <span class="celda-secundaria">{{ objRespuesta.texto.length }}/1000</span></label>
                            <textarea id="tareas-texto" class="form-textarea" rows="4" maxlength="1000" v-model="objRespuesta.texto"></textarea>
                        </div>
                        <div v-if="accionElegida.codigo !== 'redirigir' || !arrElegidos.length" class="selector-catalogo" role="button" tabindex="0" @click="abrirFuncionarios()" @keyup.enter="abrirFuncionarios()">
                            <span class="selector-catalogo__etiqueta">{{ accionElegida.funcionarios }}<span v-if="accionElegida.codigo !== 'contestar'" class="text-danger">*</span></span>
                            <span class="selector-catalogo__vacio">Clic para buscar el funcionario por nombre, documento o cargo</span>
                        </div>
                        <ul v-if="arrElegidos.length" class="lista-rubros radicacion-lista">
                            <li v-for="(funcionario, index) in arrElegidos" :key="funcionario.documento">
                                <div class="lista-rubros__cuerpo">
                                    <strong>{{ funcionario.nombre }}</strong>
                                    <span class="celda-secundaria">{{ funcionario.cargo_nombre }}</span>
                                    <span v-if="!funcionario.activo" class="celda-secundaria text-danger">Sin usuario activo: no podrá verla en su bandeja</span>
                                </div>
                                <button type="button" class="lista-rubros__quitar" title="Quitar el funcionario" @click="arrElegidos.splice(index, 1)">✕</button>
                            </li>
                        </ul>
                        <template v-if="accionElegida.codigo !== 'compartir'">
                            <label class="archivo-adjunto" @dragover.prevent @drop.prevent="agregarArchivos($event.dataTransfer.files)">
                                <input type="file" multiple @change="elegirArchivos($event)">
                                <strong>Adjuntar archivos</strong>
                                <span>Clic para elegirlos, o arrástrelos aquí. Se suben al enviar</span>
                            </label>
                            <ul v-if="arrArchivos.length" class="lista-rubros radicacion-lista">
                                <li v-for="(archivo, index) in arrArchivos" :key="index">
                                    <div class="lista-rubros__cuerpo"><span>{{ archivo.name }}</span></div>
                                    <button type="button" class="lista-rubros__quitar" title="Quitar el archivo" @click="arrArchivos.splice(index, 1)">✕</button>
                                </li>
                            </ul>
                        </template>
                        <footer class="panel-formulario__pie">
                            <span class="celda-secundaria">{{ faltaRespuesta ? 'Falta ' + faltaRespuesta + '.' : accionElegida.efecto }}</span>
                            <button type="button" class="btn btn-primary" :disabled="Boolean(faltaRespuesta) || isLoading" @click="responder()">{{ accionElegida.boton }}</button>
                        </footer>
                    </template>
                </section>
