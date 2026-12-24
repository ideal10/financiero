<?php
/**
 * El formulario de Crear y de Ver mientras se puede editar: a la izquierda
 * los pasos (documento, tercero, respuesta y responsables, archivos), a la
 * derecha la guía con lo que falta en cada uno y el botón Guardar, y el
 * buscador de terceros y funcionarios. Datos y métodos:
 * assets/js/Mipg/Procesos/atencion_ciudadano.js.
 */
?>
    <div class="paneles-formulario">
        <div class="pantalla-paneles">
            <section class="panel-formulario" ref="paso1">
                <header class="panel-formulario__encabezado">
                    <h2 class="panel-formulario__paso"><span>1</span>Documento que se radica</h2>
                    <span v-if="tipoElegido" class="panel-formulario__contador" title="Plazo para responder, según el tipo">Plazo: {{ tipoElegido.term }}</span>
                </header>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-doble">
                        <label class="form-label" for="radicacion-tipo">Tipo de radicación<span class="text-danger">*</span></label>
                        <campo-opciones id="radicacion-tipo" v-model="objForm.tipo" :opciones="opcionesTipo" cerrada placeholder="Elija o escriba para buscar"></campo-opciones>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="radicacion-folios">N° de folios<span class="text-danger">*</span></label>
                        <input id="radicacion-folios" type="text" v-model="objForm.folios" maxlength="100">
                    </div>
                    <div class="form-control campo-ancho">
                        <span class="form-label">Medio de recepción<span class="text-danger">*</span></span>
                        <div class="segmentado" role="radiogroup" aria-label="Medio de recepción">
                            <button v-if="blnSinRecepcion" type="button" role="radio" :aria-checked="objForm.recepcion === 'N'" :class="{ 'segmentado--activo': objForm.recepcion === 'N' }" @click="objForm.recepcion = 'N'">Ninguno</button>
                            <button v-for="(nombre, codigo) in objRecepciones" :key="codigo" type="button" role="radio" :aria-checked="objForm.recepcion === codigo"
                                :class="{ 'segmentado--activo': objForm.recepcion === codigo }" @click="objForm.recepcion = codigo">{{ nombre }}</button>
                        </div>
                    </div>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="radicacion-descripcion">Descripción<span class="text-danger">*</span> <span class="celda-secundaria">{{ objForm.descripcion.length }}/200</span></label>
                        <textarea id="radicacion-descripcion" class="form-textarea" rows="2" v-model="objForm.descripcion" maxlength="200" placeholder="Qué pide o entrega el ciudadano"></textarea>
                    </div>
                </div>
            </section>

            <section class="panel-formulario" ref="paso2">
                <header class="panel-formulario__encabezado">
                    <h2 class="panel-formulario__paso"><span>2</span>Tercero que radica</h2>
                    <div class="segmentado radicacion-identificado" role="radiogroup" aria-label="Identificación del tercero">
                        <button type="button" role="radio" :aria-checked="!blnSinDocumento" :class="{ 'segmentado--activo': !blnSinDocumento }" @click="cambiarIdentificacion(false)">Con documento</button>
                        <button type="button" role="radio" :aria-checked="blnSinDocumento" :class="{ 'segmentado--activo': blnSinDocumento }" @click="cambiarIdentificacion(true)">Sin documento</button>
                    </div>
                </header>
                <div class="panel-formulario__rejilla">
                    <div v-if="!blnSinDocumento" class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objForm.documento }"
                        role="button" tabindex="0" @click="abrirLista('terceros')" @keyup.enter="abrirLista('terceros')">
                        <span class="selector-catalogo__etiqueta">Tercero<span class="text-danger">*</span></span>
                        <span v-if="objForm.documento" class="selector-catalogo__valor"><strong>{{ objForm.documento }}</strong>{{ objForm.nombre }}</span>
                        <span v-else class="selector-catalogo__vacio">Clic para buscar por documento o nombre</span>
                    </div>
                    <div v-else class="form-control campo-ancho">
                        <label class="form-label" for="radicacion-nombre">Nombre<span class="text-danger">*</span></label>
                        <input id="radicacion-nombre" type="text" v-model="objForm.nombre" maxlength="300" placeholder="Como se identificó, o Anónimo">
                    </div>
                </div>
                <div class="panel-formulario__rejilla radicacion-contacto">
                    <div class="form-control">
                        <label class="form-label" for="radicacion-direccion">Dirección</label>
                        <input id="radicacion-direccion" type="text" v-model="objForm.direccion" maxlength="100">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="radicacion-email">Correo electrónico</label>
                        <input id="radicacion-email" type="text" v-model="objForm.email" maxlength="100">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="radicacion-telefono">Teléfono</label>
                        <input id="radicacion-telefono" type="text" v-model="objForm.telefono" maxlength="30">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="radicacion-celular">Celular</label>
                        <input id="radicacion-celular" type="text" v-model="objForm.celular" maxlength="20">
                    </div>
                </div>
            </section>

            <section class="panel-formulario" ref="paso3">
                <header class="panel-formulario__encabezado">
                    <h2 class="panel-formulario__paso"><span>3</span>Respuesta y responsables</h2>
                    <span class="panel-formulario__contador">{{ arrResponsables.length }}</span>
                </header>
                <div class="form-control radicacion-campo">
                    <span class="form-label">¿Cómo pide la respuesta? <span class="celda-secundaria">puede marcar varias</span></span>
                    <div class="segmentado" role="group" aria-label="Respuesta que pide">
                        <button type="button" :aria-pressed="!pideRespuesta" :class="{ 'segmentado--activo': !pideRespuesta }" @click="noPideRespuesta()">No pide</button>
                        <button v-for="(nombre, campo) in respuestas" :key="campo" type="button" :aria-pressed="objForm[campo]"
                            :class="{ 'segmentado--activo': objForm[campo] }" @click="cambiarRespuesta(campo)">{{ nombre }}</button>
                    </div>
                </div>
                <p class="nota-ayuda">{{ pideRespuesta ? 'Un responsable responde; los demás solo la leen.' : 'Como no pide respuesta, todos los responsables solo la leen.' }}</p>
                <div class="selector-catalogo" role="button" tabindex="0" @click="abrirLista('funcionarios')" @keyup.enter="abrirLista('funcionarios')">
                    <span class="selector-catalogo__etiqueta">Agregar responsable<span class="text-danger">*</span></span>
                    <span class="selector-catalogo__vacio">Clic para buscar el funcionario por nombre, documento o cargo</span>
                </div>
                <ul v-if="arrResponsables.length" class="lista-rubros radicacion-lista">
                    <li v-for="(responsable, index) in arrResponsables" :key="responsable.documento">
                        <div class="lista-rubros__cuerpo">
                            <strong>{{ responsable.nombre }}</strong>
                            <span class="celda-secundaria">{{ responsable.cargo_nombre }}</span>
                            <span class="lista-rubros__datos">
                                <span>{{ responsable.documento }}</span>
                                <span v-if="!responsable.activo" class="text-danger" title="No podrá ver la radicación en su bandeja">Sin usuario activo</span>
                            </span>
                        </div>
                        <div class="radicacion-responsable">
                            <div v-if="pideRespuesta" class="segmentado" role="radiogroup" :aria-label="'Qué hace ' + responsable.nombre">
                                <button type="button" role="radio" :aria-checked="responsable.tipo === 'E'" :class="{ 'segmentado--activo': responsable.tipo === 'E' }" @click="responde(index)">Responde</button>
                                <button type="button" role="radio" :aria-checked="responsable.tipo !== 'E'" :class="{ 'segmentado--activo': responsable.tipo !== 'E' }" @click="responsable.tipo = 'LN'">Solo lee</button>
                            </div>
                            <label title="Se queda con el documento en papel"><input type="checkbox" :checked="objForm.original === responsable.documento" @change="cambiarOriginal(responsable)"> Recibe el original</label>
                        </div>
                        <button type="button" class="lista-rubros__quitar" title="Quitar el responsable" @click="quitarResponsable(index)">✕</button>
                    </li>
                </ul>
                <div v-else class="panel-formulario__vacio">
                    <strong>Todavía no hay responsables</strong>
                    <span>Agregue por lo menos un funcionario.</span>
                </div>
            </section>

            <section class="panel-formulario" ref="paso4">
                <header class="panel-formulario__encabezado">
                    <h2 class="panel-formulario__paso"><span>4</span>Archivos adjuntos</h2>
                    <span class="panel-formulario__contador">{{ arrArchivos.length + arrNuevos.length }}</span>
                </header>
                <p v-if="faltaArchivo" class="nota-ayuda nota-ayuda--alerta">Este tipo de radicación pide un archivo adjunto.</p>
                <label class="archivo-adjunto" @dragover.prevent @drop.prevent="agregarArchivos($event.dataTransfer.files)">
                    <input type="file" multiple @change="elegirArchivos($event)">
                    <strong>Clic para elegir los archivos, o arrástrelos aquí</strong>
                    <span>Se suben al guardar</span>
                </label>
                <ul v-if="arrArchivos.length || arrNuevos.length" class="lista-rubros radicacion-lista">
                    <li v-for="(archivo, index) in arrArchivos" :key="archivo.id">
                        <div class="lista-rubros__cuerpo">
                            <a v-if="archivo.url" :href="archivo.url">{{ archivo.name }}</a>
                            <span v-else>{{ archivo.name }} <span class="celda-secundaria">(no está en el servidor)</span></span>
                        </div>
                        <button type="button" class="lista-rubros__quitar" title="Quitar el archivo" @click="quitarArchivo(index)">✕</button>
                    </li>
                    <li v-for="(archivo, index) in arrNuevos" :key="'nuevo-' + index">
                        <div class="lista-rubros__cuerpo"><span>{{ archivo.name }} <span class="celda-secundaria">(sin guardar)</span></span></div>
                        <button type="button" class="lista-rubros__quitar" title="Quitar el archivo" @click="arrNuevos.splice(index, 1)">✕</button>
                    </li>
                </ul>
            </section>
        </div>

        <aside class="panel-formulario radicacion-guia" aria-label="Guía de la radicación">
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
                <span class="celda-secundaria">{{ primerPendiente ? 'Complete lo que falta para guardar.' : 'Ya puede guardar.' }}</span>
                <button type="button" class="btn btn-primary" :disabled="Boolean(primerPendiente) || isLoading" @click="save()">{{ intTipoPagina === 2 ? 'Guardar cambios' : 'Radicar' }}</button>
            </footer>
        </aside>
    </div>

    <div v-show="blnModal" class="modal" @click.self="blnModal = false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ strLista === 'terceros' ? 'Buscar tercero' : 'Agregar responsable' }}</h5>
                    <button type="button" @click="blnModal = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="radicacion-buscar">Buscar</label>
                            <div class="campo-con-boton">
                                <input id="radicacion-buscar" ref="buscarModal" type="search" v-model="strBuscar" :placeholder="strLista === 'terceros' ? 'Documento o nombre' : 'Nombre, documento o cargo'" @input="buscarConPausa()" @keydown.esc="blnModal = false">
<?php if ($data['puede_crear_tercero']) { ?>
                                <button v-if="strLista === 'terceros'" type="button" class="btn btn-success d-flex align-items-center" title="Crear el tercero en otra pestaña sin perder lo que lleva aquí; al volver, la lista se actualiza" @click="crearTercero()"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg><span>Crear tercero</span></button>
<?php } ?>
                            </div>
                        </div>
                    </div>
                    <div class="resumen-busqueda"><span>Clic en una fila para escogerla</span></div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <tbody v-if="strLista === 'terceros'">
                                <tr v-for="tercero in arrTerceros" :key="tercero.document" class="cursor-pointer" :class="{ 'fila-seleccionada': tercero.document === objForm.documento }" @click="elegirTercero(tercero)">
                                    <td class="fw-bold text-nowrap" style="width: 1%;">{{ tercero.document }}</td>
                                    <td>{{ tercero.name }}</td>
                                </tr>
                                <tr v-if="!arrTerceros.length"><td colspan="2" class="text-center">{{ blnBuscando ? 'Buscando…' : 'Ningún tercero coincide. <?= $data['puede_crear_tercero'] ? 'Puede agregarlo con «Crear tercero» o, si' : 'Si' ?> no se identificó, use «Sin documento».' }}</td></tr>
                            </tbody>
                            <tbody v-else>
                                <tr v-for="funcionario in funcionariosFiltrados" :key="funcionario.document + '|' + funcionario.position" class="cursor-pointer" @click="agregarResponsable(funcionario)">
                                    <td class="fw-bold text-nowrap" style="width: 1%;">{{ funcionario.document }}</td>
                                    <td>{{ funcionario.name }}<div class="celda-secundaria">{{ funcionario.position_name }}</div></td>
                                    <td class="text-center" style="width: 1%;"><span v-if="!funcionario.user_active" class="badge badge-danger text-nowrap">Sin usuario activo</span></td>
                                </tr>
                                <tr v-if="!funcionariosFiltrados.length"><td colspan="3" class="text-center">Ningún funcionario disponible coincide.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
