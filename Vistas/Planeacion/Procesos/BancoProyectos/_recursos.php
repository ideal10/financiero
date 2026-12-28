<?php
/**
 * El paso Recursos: arriba las metas del programa, con lo que lleva cada una;
 * abajo, las fuentes de la que se escogió. Datos y métodos:
 * assets/js/Planeacion/Procesos/banco_proyectos.js.
 */
?>
            <p v-if="!metas.length" class="nota-ayuda nota-ayuda--alerta">El programa no tiene metas en un plan indicativo activo. Créelas en Plan indicativo.</p>
            <section v-else class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>¿Qué meta va a financiar? <span class="panel-formulario__contador">{{ metas.length }}</span></h2>
                    <span class="panel-formulario__etiqueta">{{ metasConRecursos === 1 ? '1 con recursos' : metasConRecursos + ' con recursos' }}</span>
                </header>
                <div class="opciones-tarjeta" role="group" aria-label="Metas del programa">
                    <button v-for="opcion in metas" :key="opcion.llave" type="button" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': opcion.llave === strMeta }" :aria-pressed="String(opcion.llave === strMeta)" @click="strMeta = opcion.llave">
                        <strong>Meta {{ opcion.codigo }}</strong>
                        <span>{{ opcion.nombre || 'Ya no está en el plan indicativo activo' }}</span>
                        <span v-if="opcion.recursos.length"><strong>{{ dinero(totalDe(opcion.recursos)) }}</strong> · {{ opcion.recursos.length === 1 ? '1 fuente' : opcion.recursos.length + ' fuentes' }}</span>
                        <span v-else>Sin recursos</span>
                        <span v-if="opcion.recursos.some(tieneError)" class="badge badge-danger">Por corregir</span>
                    </button>
                </div>
                <p v-if="indicadoresSinMetas" class="celda-secundaria m-0">Sin metas en el plan indicativo, no se les pueden asignar recursos: {{ indicadoresSinMetas }}.</p>
            </section>

            <section v-if="objMeta" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Fuentes de la meta {{ objMeta.codigo }} <span class="panel-formulario__contador">{{ objMeta.recursos.length }}</span></h2>
                    <button v-if="objMeta.enPlan" type="button" class="btn btn-primary text-nowrap" @click="abrirFuentes()">Agregar fuentes</button>
                </header>
                <p class="m-0">Indicador <strong>{{ objIndicador.codigo }}</strong> {{ objIndicador.nombre }}<span v-if="objMeta.enPlan" class="celda-secundaria"> · {{ textoProgramado(objMeta, objIndicador) }}</span></p>
                <p v-if="!objMeta.enPlan" class="nota-ayuda nota-ayuda--alerta">Ya no está en el plan indicativo activo: sus fuentes se conservan, pero no se le pueden agregar.</p>
                <p v-if="!objMeta.recursos.length" class="panel-formulario__vacio">Esta meta no tiene recursos. Si el proyecto la financia, agregue sus fuentes; si no, déjela así.</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th style="min-width: 14rem">Fuente</th>
                                <th style="width: 6rem; min-width: 6rem">Año</th>
                                <th style="width: 6.5rem; min-width: 6.5rem">Medio</th>
                                <th style="width: 11rem; min-width: 9rem">Valor inicial</th>
                                <th style="width: 10rem">Modificaciones</th>
                                <th style="width: 10rem">Valor vigente</th>
                                <th style="width: 1%"></th>
                            </tr>
                        </thead>
                        <tbody v-for="recurso in objMeta.recursos" :key="recurso.id">
                            <tr>
                                <td>
                                    <strong>{{ recurso.fuente }}</strong> {{ recurso.nombre_fuente }}
                                    <div v-if="bloqueo(recurso)" class="celda-secundaria">{{ bloqueo(recurso) }}</div>
                                    <div v-if="repetido(recurso)" class="text-danger">Está repetida: deje una sola fila.</div>
                                    <div v-if="vigente(recurso) < 0" class="text-danger">Se le quita más de lo que tiene.</div>
                                    <div v-if="excedeCertificado(recurso)" class="text-danger">Se certificaron {{ dinero(recurso.certificado) }}, más de lo que vale.</div>
                                </td>
                                <td><div class="form-control"><select v-model="recurso.vigencia" :aria-label="'Año de la fuente ' + recurso.fuente" :disabled="bloqueo(recurso) !== ''"><option v-for="anio in aniosDe(recurso)" :key="anio" :value="anio">{{ anio }}</option></select></div></td>
                                <td><div class="form-control"><select v-model="recurso.medio_pago" :aria-label="'Medio de pago de la fuente ' + recurso.fuente" title="CSF: con situación de fondos. SSF: sin situación de fondos" :disabled="bloqueo(recurso) !== ''"><option value="CSF">CSF</option><option value="SSF">SSF</option></select></div></td>
                                <td><div class="form-control"><input type="text" inputmode="decimal" class="text-right" placeholder="0.00" autocomplete="off" :id="'inicial' + recurso.id" :aria-label="'Valor inicial de la fuente ' + recurso.fuente" :value="recurso.inicial" @input="escribirParte(recurso, 'inicial', $event)"></div></td>
                                <td class="text-right text-nowrap">
                                    <div v-if="modificado(recurso)">{{ dinero(modificado(recurso)) }}</div>
                                    <button type="button" class="btn btn-sm btn-white" :aria-expanded="String(estaAbierto(recurso.id))" @click="alternar(recurso.id)">{{ estaAbierto(recurso.id) ? 'Ocultar' : tienePartes(recurso) ? 'Ver detalle' : 'Agregar' }}</button>
                                </td>
                                <td class="text-right text-nowrap fw-bold" :class="{ 'text-danger': vigente(recurso) < 0 }">{{ dinero(vigente(recurso)) }}</td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <button v-if="objMeta.enPlan && !bloqueo(recurso)" type="button" class="btn btn-sm btn-white" :aria-label="'Cambiar la fuente ' + recurso.fuente" @click="abrirFuentes(recurso)">Cambiar</button>
                                        <app-button v-if="!bloqueo(recurso)" btn="eliminar" size="sm" title="Quitar la fuente" :aria-label="'Quitar la fuente ' + recurso.fuente" @click="quitarRecurso(objMeta, recurso)"></app-button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="estaAbierto(recurso.id)">
                                <td colspan="7">
                                    <div class="formulario-fila">
                                        <div v-for="parte in partesModificacion" :key="parte.campo" class="form-control campo-md">
                                            <label class="form-label" :for="parte.campo + recurso.id">{{ parte.nombre }} ({{ parte.signo > 0 ? 'suma' : 'resta' }})</label>
                                            <input type="text" inputmode="decimal" class="text-right" placeholder="0.00" autocomplete="off" :id="parte.campo + recurso.id" :value="recurso[parte.campo]" @input="escribirParte(recurso, parte.campo, $event)">
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot v-if="objMeta.recursos.length > 1">
                            <tr>
                                <td colspan="5" class="text-right fw-bold">Total de la meta:</td>
                                <td class="text-right text-nowrap fw-bold">{{ dinero(totalDe(objMeta.recursos)) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
