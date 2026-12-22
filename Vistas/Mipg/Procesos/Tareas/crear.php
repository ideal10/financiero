<?php
/**
 * Tareas > Nueva: los tres pasos de una tarea interna (qué se pide, quiénes
 * y archivos) y la guía que dice qué falta.
 */
headerAdmin($data);
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Complete los pasos en orden; la guía muestra lo que falta. El número, la fecha y la hora se asignan al guardar.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
<?php require __DIR__.'/_funcionarios.php'; ?>
    <div class="page-scroll-body">
        <div class="paneles-formulario">
            <div class="pantalla-paneles">
                <section class="panel-formulario" ref="paso1">
                    <header class="panel-formulario__encabezado">
                        <h2 class="panel-formulario__paso"><span>1</span>Qué se pide</h2>
                        <span v-if="tipoElegido" class="panel-formulario__contador">Plazo del tipo: {{ tipoElegido.term }}</span>
                    </header>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-doble">
                            <label class="form-label" for="tareas-tipo">Tipo de tarea<span class="text-danger">*</span></label>
                            <select id="tareas-tipo" v-model="objForm.tipo" @change="cambiarTipo()">
                                <option value="" disabled>{{ arrTipos.length ? 'Seleccione' : 'No hay tipos de tarea activos' }}</option>
                                <option v-for="tipo in arrTipos" :key="tipo.code" :value="String(tipo.code)">{{ tipo.name }} ({{ tipo.term }})</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="tareas-limite" title="La sugiere el tipo; puede cambiarla o dejarla vacía">Fecha límite</label>
                            <input id="tareas-limite" type="date" v-model="objForm.fecha_limite" :min="strHoy">
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="tareas-descripcion">Descripción<span class="text-danger">*</span> <span class="celda-secundaria">{{ objForm.descripcion.length }}/200</span></label>
                            <textarea id="tareas-descripcion" class="form-textarea" rows="2" maxlength="200" v-model="objForm.descripcion" placeholder="Qué hay que hacer"></textarea>
                        </div>
                    </div>
                </section>

                <section class="panel-formulario" ref="paso2">
                    <header class="panel-formulario__encabezado">
                        <h2 class="panel-formulario__paso"><span>2</span>Quiénes</h2>
                        <span class="panel-formulario__contador">{{ arrElegidos.length }}</span>
                    </header>
                    <div class="selector-catalogo" role="button" tabindex="0" @click="abrirFuncionarios()" @keyup.enter="abrirFuncionarios()">
                        <span class="selector-catalogo__etiqueta">Agregar funcionario<span class="text-danger">*</span></span>
                        <span class="selector-catalogo__vacio">Clic para buscar por nombre, documento o cargo</span>
                    </div>
                    <ul v-if="arrElegidos.length" class="lista-rubros radicacion-lista">
                        <li v-for="(funcionario, index) in arrElegidos" :key="funcionario.documento">
                            <div class="lista-rubros__cuerpo">
                                <strong>{{ funcionario.nombre }}</strong>
                                <span class="celda-secundaria">{{ funcionario.cargo_nombre }}</span>
                                <span v-if="!funcionario.activo" class="celda-secundaria text-danger">Sin usuario activo: no podrá verla en su bandeja</span>
                                <input type="text" class="tareas-actividad" maxlength="400" v-model="funcionario.actividad" :aria-label="'Actividad de ' + funcionario.nombre" placeholder="Qué le toca a este funcionario (opcional)">
                            </div>
                            <div class="radicacion-responsable">
                                <div class="segmentado" role="radiogroup" :aria-label="'Qué hace ' + funcionario.nombre">
                                    <button type="button" role="radio" :aria-checked="funcionario.responde" :class="{ 'segmentado--activo': funcionario.responde }" @click="funcionario.responde = true">Responde</button>
                                    <button type="button" role="radio" :aria-checked="!funcionario.responde" :class="{ 'segmentado--activo': !funcionario.responde }" @click="funcionario.responde = false">Solo lee</button>
                                </div>
                            </div>
                            <button type="button" class="lista-rubros__quitar" title="Quitar el funcionario" @click="arrElegidos.splice(index, 1)">✕</button>
                        </li>
                    </ul>
                    <div v-else class="panel-formulario__vacio">
                        <strong>Todavía no hay funcionarios</strong>
                        <span>Agregue por lo menos uno que responda.</span>
                    </div>
                </section>

                <section class="panel-formulario" ref="paso3">
                    <header class="panel-formulario__encabezado">
                        <h2 class="panel-formulario__paso"><span>3</span>Archivos</h2>
                        <span class="panel-formulario__contador">{{ arrArchivos.length }}</span>
                    </header>
                    <p v-if="faltaArchivo" class="nota-ayuda nota-ayuda--alerta">Este tipo de tarea pide un archivo adjunto.</p>
                    <label class="archivo-adjunto" @dragover.prevent @drop.prevent="agregarArchivos($event.dataTransfer.files)">
                        <input type="file" multiple @change="elegirArchivos($event)">
                        <strong>Clic para elegir los archivos, o arrástrelos aquí</strong>
                        <span>Se suben al guardar</span>
                    </label>
                    <ul v-if="arrArchivos.length" class="lista-rubros radicacion-lista">
                        <li v-for="(archivo, index) in arrArchivos" :key="index">
                            <div class="lista-rubros__cuerpo"><span>{{ archivo.name }}</span></div>
                            <button type="button" class="lista-rubros__quitar" title="Quitar el archivo" @click="arrArchivos.splice(index, 1)">✕</button>
                        </li>
                    </ul>
                </section>
            </div>

            <aside class="panel-formulario radicacion-guia" aria-label="Guía de la tarea">
                <header class="panel-formulario__encabezado">
                    <h2>Guía</h2>
                    <span class="panel-formulario__contador">{{ pasos.filter((paso) => paso.hecho).length }} de {{ pasos.length }}</span>
                </header>
                <ol class="pasos-proceso radicacion-guia__pasos">
                    <li v-for="paso in pasos" :key="paso.numero">
                        <button type="button" class="pasos-proceso__paso" :class="{ 'pasos-proceso__paso--hecho': paso.hecho, 'pasos-proceso__paso--aviso': paso.aviso }" :title="'Ir al paso ' + paso.numero" @click="irPaso(paso.numero)">
                            <span class="pasos-proceso__numero" aria-hidden="true">{{ paso.hecho ? '✓' : (paso.aviso ? '!' : paso.numero) }}</span>
                            <span class="pasos-proceso__texto">
                                <strong>{{ paso.titulo }}</strong>
                                <span v-if="paso.faltan.length" class="text-danger">Falta {{ paso.faltan.join(', ') }}</span>
                                <span v-else>{{ paso.resumen }}</span>
                            </span>
                        </button>
                    </li>
                </ol>
                <footer class="panel-formulario__pie">
                    <span class="celda-secundaria">{{ primerPendiente ? 'Complete lo que falta para asignarla.' : 'Ya puede asignarla.' }}</span>
                    <button type="button" class="btn btn-primary" :disabled="Boolean(primerPendiente) || isLoading" @click="save()">Asignar</button>
                </footer>
            </aside>
        </div>
    </div>
<?php footerAdmin($data); ?>
