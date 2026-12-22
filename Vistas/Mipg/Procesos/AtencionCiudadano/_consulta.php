<?php
/**
 * Los datos de una radicación que ya no se edita: el documento y el tercero
 * a la izquierda; los responsables y los archivos a la derecha.
 */
?>
                <div class="paneles-formulario">
                    <div class="pantalla-paneles">
                        <section class="panel-formulario">
                            <header class="panel-formulario__encabezado"><h2>Documento</h2></header>
                            <dl class="datos-rubro radicacion-datos">
                                <div class="radicacion-datos__ancho"><dt>Tipo de radicación</dt><dd>{{ objRadicacion.type_label }}</dd></div>
                                <div class="radicacion-datos__ancho"><dt>Descripción</dt><dd>{{ objRadicacion.description }}</dd></div>
                                <div><dt>Medio de recepción</dt><dd>{{ objRadicacion.reception_label || '—' }}</dd></div>
                                <div><dt>N° de folios</dt><dd>{{ objRadicacion.folios }}</dd></div>
                                <div><dt>Respuesta que pide</dt><dd>{{ objRadicacion.answer_label || 'No pide' }}</dd></div>
                            </dl>
                        </section>
                        <section class="panel-formulario">
                            <header class="panel-formulario__encabezado"><h2>Tercero</h2></header>
                            <dl class="datos-rubro radicacion-datos">
                                <div class="radicacion-datos__ancho"><dt>Nombre</dt><dd>{{ objRadicacion.name || 'Sin nombre registrado' }}</dd></div>
                                <div><dt>Documento</dt><dd>{{ objRadicacion.document || 'Sin documento' }}</dd></div>
                                <div><dt>Dirección</dt><dd>{{ objRadicacion.address || '—' }}</dd></div>
                                <div><dt>Correo electrónico</dt><dd>{{ objRadicacion.email || '—' }}</dd></div>
                                <div><dt>Teléfono</dt><dd>{{ objRadicacion.phone || '—' }}</dd></div>
                                <div><dt>Celular</dt><dd>{{ objRadicacion.mobile || '—' }}</dd></div>
                            </dl>
                        </section>
                    </div>
                    <div class="pantalla-paneles">
                        <section class="panel-formulario">
                            <header class="panel-formulario__encabezado">
                                <h2>Responsables</h2>
                                <span class="panel-formulario__contador">{{ objRadicacion.responsibles.length }}</span>
                            </header>
                            <ul v-if="objRadicacion.responsibles.length" class="lista-rubros radicacion-lista">
                                <li v-for="responsable in objRadicacion.responsibles" :key="responsable.id">
                                    <div class="lista-rubros__cuerpo">
                                        <strong>{{ responsable.name || responsable.document }}</strong>
                                        <span class="celda-secundaria">{{ responsable.position_name }}</span>
                                        <span class="lista-rubros__datos">
                                            <span>{{ responsable.document }}</span>
                                            <span>{{ responsable.kind }}</span>
                                            <span>{{ responsable.status_label }}</span>
                                            <span v-if="responsable.document === objRadicacion.original">Tiene el original</span>
                                            <span v-if="!responsable.user_active" class="text-danger">Sin usuario activo</span>
                                        </span>
                                    </div>
                                </li>
                            </ul>
                            <div v-else class="panel-formulario__vacio"><span>Sin responsables.</span></div>
                        </section>
                        <section class="panel-formulario">
                            <header class="panel-formulario__encabezado">
                                <h2>Archivos adjuntos</h2>
                                <span class="panel-formulario__contador">{{ objRadicacion.files.length }}</span>
                            </header>
                            <ul v-if="objRadicacion.files.length" class="lista-rubros radicacion-lista">
                                <li v-for="archivo in objRadicacion.files" :key="archivo.id">
                                    <div class="lista-rubros__cuerpo">
                                        <a v-if="archivo.url" :href="archivo.url">{{ archivo.name }}</a>
                                        <span v-else>{{ archivo.name }} <span class="celda-secundaria">(no está en el servidor)</span></span>
                                    </div>
                                </li>
                            </ul>
                            <div v-else class="panel-formulario__vacio"><span>Sin archivos adjuntos.</span></div>
                        </section>
                    </div>
                </div>
