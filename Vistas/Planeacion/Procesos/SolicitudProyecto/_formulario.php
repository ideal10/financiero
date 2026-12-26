<?php
/**
 * La solicitud en cuatro pasos (proyecto, recursos, actividades y revisar), como
 * la obligación de Tesorería: el indicador arriba, un solo paso a la vista y
 * abajo los totales con los botones. Lo usan Crear y Ver cuando se puede
 * cambiar. Datos y métodos: assets/js/Planeacion/Procesos/solicitud_proyecto.js.
 *
 * @var array<string, mixed> $data  editable
 * @var string $textoGuardar  el botón del último paso
 */
?>
    <nav aria-label="Pasos de la solicitud">
        <ol class="pasos-proceso pasos-proceso--en-linea">
            <li v-for="paso in pasos" :key="paso.numero">
                <button type="button" class="pasos-proceso__paso" :class="{ 'pasos-proceso__paso--hecho': paso.hecho, 'pasos-proceso__paso--actual': paso.numero === intPaso }" :aria-current="paso.numero === intPaso ? 'step' : null" @click="irPaso(paso.numero)">
                    <span class="pasos-proceso__numero" aria-hidden="true">{{ paso.hecho && paso.numero !== intPaso ? '✓' : paso.numero }}</span>
                    <span class="pasos-proceso__texto"><strong>{{ paso.nombre }}</strong><span class="pasos-proceso__resumen">{{ paso.resumen }}</span></span>
                </button>
            </li>
        </ol>
    </nav>
    <div class="page-scroll-body" ref="cuerpo">
        <div v-if="strErrorServidor" class="paso-formulario"><p class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorServidor }}</p></div>

        <div v-show="intPaso === 1" class="pantalla-paneles paso-formulario">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>¿Qué proyectos necesitan recursos? <span v-if="arrProyectos.length" class="panel-formulario__contador">{{ arrProyectos.length }}</span></h2></header>
                <p class="m-0">Una solicitud puede llevar <strong>uno o varios proyectos</strong>, y todos se certifican juntos. En la ventana puede marcar varios a la vez.</p>
                <div class="panel-formulario__rejilla">
                    <elegir-fecha v-model="strFecha" etiqueta="Fecha de la solicitud" @change="cambiarFecha()"></elegir-fecha>
                    <div class="selector-catalogo campo-ancho" role="button" tabindex="0" @click="abrirProyectos()" @keyup.enter="abrirProyectos()">
                        <span class="selector-catalogo__etiqueta">{{ arrProyectos.length ? 'Agregar más proyectos (opcional)' : 'Proyectos' }}<span v-if="!arrProyectos.length" class="text-danger">*</span></span>
                        <span class="selector-catalogo__vacio">{{ arrProyectos.length ? 'Clic para agregar uno o varios más' : 'Clic para elegir uno o varios de los inscritos con recursos en ' + (strFecha.slice(0, 4) || 'el año de la fecha') }}</span>
                    </div>
                </div>
                <ul v-if="arrProyectos.length" class="lista-rubros">
                    <li v-for="proyecto in arrProyectos" :key="proyecto.id">
                        <div class="lista-rubros__cuerpo">
                            <strong>{{ proyecto.bpin || 'Sin proyecto' }}</strong> {{ proyecto.objeto }}
                            <div class="celda-secundaria">Programa {{ proyecto.programa }} · Disponible: {{ dinero(disponible(proyecto)) }}</div>
                            <div v-if="!proyecto.indicadores.length" class="text-danger">No tiene recursos en el banco de proyectos para {{ strFecha.slice(0, 4) }}: quítelo o cambie la fecha.</div>
                            <div v-else-if="!tieneDisponible(proyecto)" class="text-danger">No le queda disponible: lo que pida se puede guardar, pero no certificar.</div>
                        </div>
                        <app-button btn="eliminar" size="sm" title="Quitar el proyecto" aria-label="Quitar el proyecto" @click="quitarProyecto(proyecto)"></app-button>
                    </li>
                </ul>
            </section>
            <section v-if="arrProyectos.length" class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>¿Quién los solicita y para qué?</h2></header>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="solicita">Área que solicita<span class="text-danger">*</span></label>
                        <select id="solicita" v-model="intSolicita">
                            <option value="">Seleccione</option>
                            <option v-for="area in arrAreas" :key="area.code" :value="area.code">{{ area.name }}</option>
                        </select>
                    </div>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="objeto">Objeto<span class="text-danger">*</span></label>
                        <textarea id="objeto" class="formulario-textarea" rows="3" v-model="strObjeto"></textarea>
                    </div>
                </div>
            </section>
        </div>

        <div v-show="intPaso === 2" class="pantalla-paneles paso-formulario">
            <p v-if="arrProyectos.length > 1" class="nota-ayuda">La solicitud lleva {{ arrProyectos.length }} proyectos: escriba valor en cada uno, o quite en el primer paso el que no necesite.</p>
            <section v-for="proyecto in arrProyectos" :key="proyecto.id" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>¿Cuánto necesita de cada recurso? <span class="panel-formulario__contador">{{ cantidadRecursos(proyecto) }}</span></h2>
                    <span class="d-flex gap-1">
                        <button type="button" class="btn btn-sm btn-primary" title="Pone en cada recurso todo lo que tiene disponible" :disabled="!tieneDisponible(proyecto)" @click="pedirDisponible(proyecto)">Pedir todo lo disponible</button>
                        <button type="button" class="btn btn-sm btn-white" title="Deja todos los recursos sin valor" @click="vaciarValores(proyecto)">Dejar en cero</button>
                    </span>
                </header>
                <p class="m-0"><strong>{{ proyecto.bpin }}</strong> {{ proyecto.objeto }}</p>
                <div class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Meta</th>
                                <th>Fuente</th>
                                <th style="width: 1%">Disponible</th>
                                <th style="width: 12rem">Valor que solicita</th>
                            </tr>
                        </thead>
                        <tbody v-for="indicador in proyecto.indicadores" :key="indicador.codigo">
                            <tr class="fw-bold"><td colspan="4">{{ indicador.codigo }} - {{ indicador.nombre }}</td></tr>
                            <tr v-for="renglon in indicador.renglones" :key="llave(renglon)">
                                <td>{{ renglon.meta }}<div class="celda-secundaria">{{ renglon.nombre_meta }}</div></td>
                                <td>{{ renglon.fuente }} · {{ renglon.medio_pago }}<div class="celda-secundaria">{{ renglon.nombre_fuente }}</div></td>
                                <td class="text-right text-nowrap">{{ renglon.disponible === null ? '—' : dinero(renglon.disponible) }}<div v-if="renglon.por_incorporar" class="celda-secundaria" title="Modificaciones de Planeación que Presupuesto todavía no tiene">Por certificar hoy: {{ dinero(renglon.por_certificar) }}<br>Modificaciones: {{ renglon.por_incorporar > 0 ? '+' : '' }}{{ dinero(renglon.por_incorporar) }}</div></td>
                                <td>
                                    <div class="form-control"><input type="text" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :aria-label="'Valor de la fuente ' + renglon.fuente" :aria-invalid="!renglon.enBanco || excede(renglon)" :value="renglon.valor" @input="escribirValor(renglon, $event)"></div>
                                    <div v-if="!renglon.enBanco && valorDe(renglon) > 0" class="text-danger text-right">No está en el banco: borre el valor</div>
                                    <div v-else-if="excede(renglon)" class="text-danger text-right">Supera lo disponible</div>
                                    <div v-else-if="esperaPresupuesto(renglon)" class="celda-secundaria text-right">Para certificarlo falta la modificación en Presupuesto</div>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="2" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">{{ dinero(disponible(proyecto)) }}</td>
                                <td class="text-right text-nowrap">{{ dinero(totalProyecto(proyecto)) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
            <section class="panel-formulario" :class="{ 'panel-formulario--plegado': !isFuturasVisible }">
                <template v-if="isFuturasVisible">
                    <header class="panel-formulario__encabezado">
                        <h2>Vigencias futuras</h2>
                        <span class="panel-formulario__contador">{{ dinero(totalFuturas) }}</span>
                    </header>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <label class="form-label" for="acuerdo">N.º del acuerdo<span v-if="arrFuturas.length" class="text-danger">*</span></label>
                            <input type="text" id="acuerdo" v-model="strAcuerdo">
                        </div>
                        <div class="form-control campo-doble">
                            <label class="form-label" for="objetoFuturas">Objeto del acuerdo</label>
                            <input type="text" id="objetoFuturas" v-model="strObjetoFuturas">
                        </div>
                    </div>
                    <div v-if="arrFuturas.length" class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 6rem">Año</th>
                                    <th>Sector</th>
                                    <th>Fuente</th>
                                    <th>Proyecto</th>
                                    <th style="width: 12rem">Valor</th>
                                    <th style="width: 1%"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(futura, k) in arrFuturas" :key="k">
                                    <td><div class="form-control"><input type="text" inputmode="numeric" maxlength="4" v-model.trim="futura.vigencia" aria-label="Año"></div></td>
                                    <td><div class="form-control"><input type="text" v-model="futura.sector" aria-label="Sector"></div></td>
                                    <td><div class="form-control"><input type="text" v-model="futura.fuente" aria-label="Fuente"></div></td>
                                    <td><div class="form-control"><input type="text" v-model="futura.proyecto" aria-label="Proyecto"></div></td>
                                    <td><div class="form-control"><input type="text" inputmode="decimal" class="text-right" placeholder="0.00" autocomplete="off" :value="futura.valor" aria-label="Valor" @input="escribirValor(futura, $event)"></div></td>
                                    <td><app-button btn="eliminar" size="sm" title="Quitar la vigencia" aria-label="Quitar la vigencia" @click="arrFuturas.splice(k, 1)"></app-button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex"><button type="button" class="btn btn-sm btn-primary" @click="agregarFutura()">Agregar vigencia</button></div>
                </template>
                <button v-if="!hayFuturas" type="button" class="panel-formulario__plegar" :aria-expanded="isFuturasVisible" @click="isFuturasAbierto = !isFuturasAbierto">
                    <span>{{ isFuturasVisible ? 'Ocultar' : '¿Un acuerdo compromete vigencias futuras?' }}</span>
                    <svg :class="{ 'panel-formulario__flecha--abierta': isFuturasVisible }" class="panel-formulario__flecha" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </section>
        </div>

        <div v-show="intPaso === 3" class="pantalla-paneles paso-formulario">
            <template v-for="proyecto in arrProyectos" :key="proyecto.id">
                <section v-for="indicador in conValor(proyecto)" :key="indicador.codigo" class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>¿Qué va a hacer? <span class="panel-formulario__contador">{{ indicador.actividades.length }}</span></h2>
                        <span class="panel-formulario__contador">{{ dinero(totalIndicador(indicador)) }}</span>
                    </header>
                    <p class="m-0">Indicador <strong>{{ indicador.codigo }}</strong> {{ indicador.nombre }}<span class="celda-secundaria"> · {{ proyecto.bpin }}</span></p>
                    <p v-if="!indicador.actividades.length" class="panel-formulario__vacio">Agregue al menos una actividad.</p>
                    <ul v-else class="lista-rubros">
                        <li v-for="(actividad, k) in indicador.actividades" :key="k">
                            <div class="lista-rubros__cuerpo">
                                <div class="form-control"><textarea rows="2" v-model="actividad.descripcion" :aria-label="'Actividad ' + (k + 1)" :aria-invalid="actividad.descripcion.trim() === ''"></textarea></div>
                            </div>
                            <app-button btn="eliminar" size="sm" title="Quitar la actividad" aria-label="Quitar la actividad" @click="quitarActividad(indicador, actividad)"></app-button>
                        </li>
                    </ul>
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" :for="'actividad' + proyecto.id + '_' + indicador.codigo">Actividad nueva</label>
                            <input type="text" :id="'actividad' + proyecto.id + '_' + indicador.codigo" placeholder="Escríbala y presione Enter" v-model="indicador.nueva" @keyup.enter="agregarActividad(indicador)">
                        </div>
                        <div class="form-control campo-accion">
                            <button type="button" class="btn btn-primary" @click="agregarActividad(indicador)">Agregar</button>
                        </div>
                    </div>
                </section>
            </template>
        </div>

        <div v-if="intPaso === 4" class="pantalla-paneles paso-formulario">
            <p v-if="pendiente" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ pendiente }}</p>
<?php require __DIR__.'/_resumen.php'; ?>
        </div>
    </div>
    <section class="panel-formulario pie-pasos" aria-label="Totales y botones">
        <dl v-if="arrProyectos.length" class="datos-rubro">
            <div><dt>Disponible</dt><dd>{{ dinero(totalDisponible) }}</dd></div>
            <div><dt>Total solicitado</dt><dd class="fw-bold">{{ dinero(total) }}</dd></div>
            <div><dt>Quedaría</dt><dd :class="{ 'text-danger': quedaria < 0 }">{{ dinero(quedaria) }}</dd></div>
            <div><dt>Vence</dt><dd>{{ dmy(vencimiento) || '—' }}</dd></div>
        </dl>
        <div class="pie-pasos__botones">
            <span v-if="strFaltaPaso" class="text-danger" role="alert">{{ strFaltaPaso }}</span>
            <button v-if="intPaso > 1" type="button" class="btn btn-white" @click="irPaso(intPaso - 1)">Atrás</button>
            <button v-if="intPaso < pasos.length" type="button" class="btn btn-primary" @click="irPaso(intPaso + 1)">Siguiente: {{ pasos[intPaso].nombre.toLowerCase() }}</button>
            <button v-else type="button" class="btn btn-primary" :disabled="isLoading || !hayCambios" @click="save()"><?= $textoGuardar ?></button>
        </div>
    </section>
