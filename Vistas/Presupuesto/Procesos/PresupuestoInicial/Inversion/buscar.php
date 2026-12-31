<?php
/**
 * Presupuesto > Captura de presupuesto inicial > Inicial de inversión: arriba
 * el plan de desarrollo, la vigencia, la sección y la dependencia con los
 * totales; debajo los rubros del plan (proyecto, indicador y fuente)
 * agrupados por sector y programa, con su valor de planeación y de
 * presupuesto, y el valor de cada situación de fondos con sus atributos en
 * un modal. Estilos: "Pantallas en paneles" e "Inicial de inversión" de
 * css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_inversion.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        Los rubros salen del plan indicativo del plan de desarrollo y de los proyectos inscritos en el banco de proyectos, con las fuentes que
        Planeación les asignó en la vigencia. Haga clic en un rubro para escribir su valor inicial en cada situación de fondos y vigencia del gasto, y sus atributos CUIPO.
    </p>
    <p v-if="strFinalizado" class="nota-ayuda nota-ayuda--alerta">{{ strFinalizado }}</p>

    <section class="panel-formulario">
        <div class="panel-formulario__rejilla">
            <div class="form-control campo-doble">
                <label class="form-label" for="inversion-pdt">Plan de desarrollo<span class="text-danger">*</span></label>
                <select id="inversion-pdt" v-model="objFiltro.pdt" @change="cargarRubros()">
                    <option value="">Seleccione</option>
                    <option v-for="pdt in arrPdts" :key="pdt.codigo" :value="pdt.codigo">{{ pdt.nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="inversion-vigencia">Vigencia<span class="text-danger">*</span></label>
                <select id="inversion-vigencia" v-model="objFiltro.vigencia" @change="cargarRubros()">
                    <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="inversion-seccion">Sección presupuestal</label>
                <select id="inversion-seccion" v-model="objFiltro.seccion" @change="cargarRubros()">
                    <option value="">Todas</option>
                    <option v-for="s in arrSecciones" :key="s.codigo" :value="s.codigo">{{ s.codigo }} - {{ s.nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="inversion-dependencia">Dependencia</label>
                <select id="inversion-dependencia" v-model="objFiltro.dependencia" @change="cargarRubros()">
                    <option value="">Todas</option>
                    <option v-for="d in arrDependencias" :key="d.codigo" :value="d.codigo">{{ d.codigo }} - {{ d.nombre }}</option>
                </select>
            </div>
        </div>
        <div v-if="objFiltro.pdt" class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div class="resumen-modificacion__cifra">
                <span>Valor de planeación</span>
                <strong>${{ formato(floPlaneacion) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--completa': floPresupuesto != 0 }">
                <span>Presupuesto inicial</span>
                <strong>${{ formato(floPresupuesto) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Rubros con presupuesto</span>
                <strong>{{ intConPresupuesto }} de {{ arrRubros.length }}</strong>
            </div>
        </div>
    </section>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Rubros de inversión</h2>
            <span v-if="objFiltro.pdt" class="panel-formulario__etiqueta">{{ rubrosVisibles.length }} de {{ arrRubros.length }}</span>
        </header>
        <div v-if="!objFiltro.pdt" class="panel-formulario__vacio">
            <strong>Elija el plan de desarrollo</strong>
            <span>Los rubros salen de su plan indicativo.</span>
        </div>
        <template v-else>
            <div class="captura-ingresos__herramientas inversion-inicial__herramientas">
                <div class="form-control">
                    <label class="form-label" for="inversion-buscar">Buscar</label>
                    <input id="inversion-buscar" type="search" v-model="strBuscar" placeholder="Rubro, BPIN, proyecto, indicador o fuente">
                </div>
                <div class="form-control">
                    <label class="form-label" for="inversion-sector">Sector</label>
                    <select id="inversion-sector" v-model="strSector">
                        <option value="">Todos</option>
                        <option v-for="s in sectores" :key="s.codigo" :value="s.codigo">{{ s.codigo }} - {{ s.nombre }}</option>
                    </select>
                </div>
                <div class="form-control">
                    <span class="form-label">Mostrar</span>
                    <div class="segmentado" role="radiogroup" aria-label="Mostrar">
                        <button v-for="(nombre, codigo) in vistas" :key="codigo" type="button" role="radio" :aria-checked="strVista == codigo"
                            :class="{ 'segmentado--activo': strVista == codigo }" @click="strVista = codigo">{{ nombre }}</button>
                    </div>
                </div>
            </div>
            <div class="overflow-auto">
                <table class="table table-hover fw-normal inversion-inicial__tabla">
                    <thead>
                        <tr>
                            <th>Rubro y proyecto</th>
                            <th>Indicador</th>
                            <th>Fuente</th>
                            <th class="text-right">Planeación</th>
                            <th class="text-right">Presupuesto</th>
                        </tr>
                    </thead>
                    <tbody v-for="grupo in grupos" :key="grupo.clave">
                        <tr class="inversion-inicial__grupo">
                            <td colspan="5">
                                <strong>{{ grupo.sector }} {{ grupo.nombre_sector }}</strong>
                                <span>· {{ grupo.programa }} {{ grupo.nombre_programa }}</span>
                            </td>
                        </tr>
                        <tr v-for="rubro in grupo.rubros" :key="rubro.clave" class="cursor-pointer inversion-inicial__rubro" tabindex="0"
                            :class="{ 'inversion-inicial__rubro--con-valor': rubro.valor_presupuesto !== null }"
                            @click="abrirRubro(rubro)" @keyup.enter="abrirRubro(rubro)" :title="blnPuedeEditar ? 'Escribir el valor inicial' : 'Ver el valor inicial'">
                            <td>
                                <strong class="text-nowrap">{{ rubro.rubro }}</strong>
                                <span class="celda-secundaria d-block">{{ rubro.proyecto }}</span>
                            </td>
                            <td>
                                <span class="text-nowrap">{{ codigoIndicador(rubro.indicador) }}</span>
                                <span class="celda-secundaria d-block">{{ rubro.nombre_indicador }}</span>
                                <span v-if="rubro.meta" class="celda-secundaria d-block">Meta {{ rubro.meta }} {{ rubro.nombre_meta }}</span>
                            </td>
                            <td>
                                <span class="text-nowrap">{{ rubro.fuente }}</span>
                                <span class="celda-secundaria d-block">{{ rubro.nombre_fuente }}</span>
                            </td>
                            <td class="text-right text-nowrap">${{ formato(rubro.valor_planeacion) }}</td>
                            <td class="text-right text-nowrap" :class="{ 'celda-secundaria': rubro.valor_presupuesto === null }">
                                {{ rubro.valor_presupuesto === null ? 'Sin capturar' : '$' + formato(rubro.valor_presupuesto) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p v-if="blnCargando" class="text-center">Cargando…</p>
                <div v-else-if="!arrRubros.length" class="panel-formulario__vacio">
                    <strong>No hay rubros para el filtro</strong>
                    <span>Revise que el plan indicativo tenga indicadores y que los proyectos inscritos tengan fuentes en la vigencia {{ objFiltro.vigencia }}.</span>
                </div>
                <p v-else-if="!rubrosVisibles.length" class="text-center">Ningún rubro coincide.</p>
            </div>
        </template>
    </section>

    <div v-show="blnModal" class="modal" @click.self="cerrarRubro()">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Valor inicial y atributos</h5>
                    <button type="button" @click="cerrarRubro()" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body" v-if="objRubro">
                    <dl class="datos-rubro">
                        <div class="campo-ancho"><dt>Rubro</dt><dd>{{ objRubro.rubro }}</dd></div>
                        <div class="campo-ancho"><dt>Proyecto</dt><dd>{{ objRubro.bpin }} {{ objRubro.proyecto }}</dd></div>
                        <div><dt>Línea estratégica</dt><dd>{{ objRubro.lineas.join(' / ') }}</dd></div>
                        <div><dt>Subprograma</dt><dd>{{ objRubro.subprograma }} {{ objRubro.nombre_subprograma }}</dd></div>
                        <div><dt>Producto</dt><dd>{{ codigoProducto(objRubro.producto) }} {{ objRubro.nombre_producto }}</dd></div>
                        <div><dt>Indicador</dt><dd>{{ codigoIndicador(objRubro.indicador) }} {{ objRubro.nombre_indicador }}</dd></div>
                        <div v-if="objRubro.meta"><dt>Meta</dt><dd>{{ objRubro.meta }} {{ objRubro.nombre_meta }}</dd></div>
                        <div><dt>Fuente</dt><dd>{{ objRubro.fuente }} {{ objRubro.nombre_fuente }}</dd></div>
                        <div><dt>Dependencia</dt><dd>{{ objRubro.dependencia }}</dd></div>
                        <div><dt>Valor de planeación</dt><dd>${{ formato(objRubro.valor_planeacion) }}</dd></div>
                    </dl>

                    <p class="panel-formulario__paso panel-formulario__paso--simple">Valor inicial</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-doble">
                            <span class="form-label">Situación de fondos<span class="text-danger">*</span></span>
                            <div class="segmentado" role="radiogroup" aria-label="Situación de fondos">
                                <button v-for="(nombre, codigo) in mediosPago" :key="codigo" type="button" role="radio" :aria-checked="objEdicion.medio_pago == codigo"
                                    :class="{ 'segmentado--activo': objEdicion.medio_pago == codigo }" @click="cambiarSituacion(codigo)">{{ nombre }}</button>
                            </div>
                        </div>
                        <div class="form-control campo-doble">
                            <label class="form-label" for="inversion-valor">Valor<span class="text-danger">*</span></label>
                            <label class="campo-moneda">
                                <span>$</span>
                                <input id="inversion-valor" ref="valor" type="text" v-model="objEdicion.valor" inputmode="decimal" placeholder="0.00"
                                    :disabled="!blnPuedeEditar" @input="escribirValor()" @keyup.enter="guardar()">
                            </label>
                            <small v-if="!blnGuardado" class="celda-secundaria">Sin valor guardado en esta situación y vigencia del gasto: se propone lo de planeación.</small>
                            <small v-if="objErrores.valor" class="text-danger">{{ objErrores.valor[0] }}</small>
                        </div>
                    </div>

                    <p class="panel-formulario__paso panel-formulario__paso--simple">Atributos CUIPO</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-doble">
                            <label class="form-label" for="inversion-vigencia-gasto">Vigencia del gasto<span class="text-danger">*</span></label>
                            <select id="inversion-vigencia-gasto" :value="objEdicion.vigencia_gasto" @change="cambiarVigenciaGasto($event)">
                                <option v-for="v in arrVigenciasGasto" :key="v.codigo" :value="v.codigo">{{ v.codigo }} - {{ v.nombre }}</option>
                            </select>
                            <small v-if="otrasVigencias.length" class="celda-secundaria">
                                También tiene guardado: <template v-for="(v, i) in otrasVigencias" :key="v.codigo">{{ i ? ', ' : '' }}vigencia {{ v.codigo }} por ${{ formato(v.valor) }}</template>.
                                Cada una se suma; para quitar una, escójala y deje su valor en 0.
                            </small>
                            <small v-if="objErrores.vigencia_gasto" class="text-danger">{{ objErrores.vigencia_gasto[0] }}</small>
                        </div>
                        <div class="form-control campo-doble">
                            <label class="form-label" for="inversion-politica">Política pública<span class="text-danger">*</span></label>
                            <select id="inversion-politica" v-model="objEdicion.politica_publica" :disabled="!blnPuedeEditar">
                                <option value="1">Sin definir</option>
                                <option v-for="item in arrPoliticasPublicas" :key="item.codigo" :value="item.codigo">{{ item.nombre }}</option>
                            </select>
                            <small v-if="objErrores.politica_publica" class="text-danger">{{ objErrores.politica_publica[0] }}</small>
                        </div>
                        <div class="form-control campo-doble">
                            <label class="form-label" for="inversion-detalle">Detalle sectorial<span class="text-danger">*</span></label>
                            <select id="inversion-detalle" v-model="objEdicion.detalle_sectorial" :disabled="!blnPuedeEditar">
                                <option v-for="item in arrDetallesSectorial" :key="item.codigo" :value="item.codigo">{{ item.codigo }} - {{ item.nombre }}</option>
                            </select>
                            <small v-if="objErrores.detalle_sectorial" class="text-danger">{{ objErrores.detalle_sectorial[0] }}</small>
                        </div>
                        <div class="form-control campo-doble">
                            <label class="form-label" for="inversion-sectorial">Sectorial del gasto<span class="text-danger">*</span></label>
                            <select id="inversion-sectorial" v-model="objEdicion.sectorial_gasto" :disabled="!blnPuedeEditar">
                                <option v-for="item in arrSectorialesGasto" :key="item.codigo" :value="item.codigo">{{ item.codigo }} - {{ item.nombre }}</option>
                            </select>
                            <small v-if="objErrores.sectorial_gasto" class="text-danger">{{ objErrores.sectorial_gasto[0] }}</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-end gap-2 p-1">
                    <button type="button" class="btn btn-white" @click="cerrarRubro()">{{ blnPuedeEditar ? 'Cancelar' : 'Cerrar' }}</button>
                    <button v-if="blnPuedeEditar" type="button" class="btn btn-success" :disabled="blnGuardando" @click="guardar()">Guardar</button>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
