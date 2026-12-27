<?php
/**
 * Registro de contratos: los documentos del contrato, una etapa a la vez. Es
 * el paso Anexos y, si el registro solo se consulta, va debajo de la ficha.
 * Datos y métodos:
 * assets/js/Presupuesto/Procesos/RegistroContrato/registro_contrato_anexos.js.
 */
?>
            <div class="opciones-tarjeta" role="radiogroup" aria-label="Etapa del contrato">
                <button v-for="etapa in etapas" :key="etapa.codigo" type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strEtapa === etapa.codigo }" :aria-checked="strEtapa === etapa.codigo" @click="strEtapa = etapa.codigo"><strong>{{ etapa.nombre }}</strong><span>{{ etapa.resumen }}</span></button>
            </div>
            <section v-for="etapa in etapas" :key="etapa.codigo" v-show="strEtapa === etapa.codigo" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Anexos {{ etapa.nombre.toLowerCase() }}es</h2>
                    <span v-if="etapa.nuevos" class="badge badge-warning">{{ etapa.nuevos }} sin guardar</span>
                </header>
                <p v-if="isEditable" class="celda-secundaria m-0">Solo PDF. Los archivos nuevos se suben al guardar el registro; eliminar o restaurar tiene efecto de una vez.</p>
                <div class="overflow-auto">
                    <table class="table fw-normal contrato-anexos">
                        <thead>
                            <tr><th>Documento</th><th>Guardado</th><th v-if="isEditable">Archivo nuevo</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="documento in etapa.documentos" :key="documento.key">
                                <td>{{ documento.label }}<div v-if="documento.many" class="celda-secundaria">Admite varios archivos</div></td>
                                <td>
                                    <div v-for="archivo in archivosDe(documento)" :key="archivo.file" class="contrato-anexos__archivo">
                                        <span v-if="documento.many">{{ archivo.name }}</span>
                                        <a v-if="archivo.url" :href="archivo.url" target="_blank" rel="noopener">{{ documento.many ? 'Ver' : 'Ver archivo' }}</a>
                                        <button v-if="isEditable" type="button" class="btn btn-danger btn-sm" title="Eliminar el archivo guardado; se puede restaurar" @click="cambiarArchivo('eliminar', documento, archivo)">Eliminar</button>
                                    </div>
                                    <span v-if="!archivosDe(documento).length" class="celda-secundaria">Sin archivo</span>
                                    <button v-if="arrHistorial[documento.key]?.length" type="button" class="btn btn-white btn-sm" @click="objHistorial = documento">Historial ({{ arrHistorial[documento.key].length }})</button>
                                </td>
                                <td v-if="isEditable">
                                    <input v-if="!documento.many" type="file" accept="application/pdf,.pdf" :aria-label="documento.label" :key="documento.key + intArchivos" @change="elegirArchivo(documento.key, $event)">
                                    <template v-else>
                                        <div v-for="(pendiente, index) in objPendientes[documento.key] ?? []" :key="'p' + index" class="contrato-anexos__archivo">
                                            <span class="badge badge-warning">Sin guardar</span>
                                            <span>{{ pendiente.name }} ({{ pendiente.file.name }})</span>
                                            <button type="button" class="btn btn-danger btn-sm" title="Quitar de la lista" @click="quitarPendiente(documento.key, index)">Quitar</button>
                                        </div>
                                        <div class="contrato-anexos__nuevo">
                                            <div class="form-control"><input type="text" v-model="objNombresNuevos[documento.key]" maxlength="200" placeholder="Nombre del documento" aria-label="Nombre del documento"></div>
                                            <input type="file" accept="application/pdf,.pdf" :aria-label="documento.label" :key="documento.key + intArchivos" :ref="'archivo_' + documento.key">
                                            <button type="button" class="btn btn-primary btn-sm" @click="agregarPendiente(documento.key)">Agregar archivo</button>
                                        </div>
                                    </template>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
