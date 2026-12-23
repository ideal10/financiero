<?php
/**
 * El formulario de Crear y de Ver, en tres pasos: el plan y sus líneas, el
 * indicador y sus metas; un panel por indicador y, a la derecha, el resumen.
 * Datos y métodos: assets/js/Planeacion/Procesos/plan_indicativo.js y
 * formulario_comun.js.
 */
$editable = $data['editable'];
$errorDe = fn (string $campo): string => '<span v-for="(mensaje, i) in errores.'.$campo.'" :key="i" class="text-danger">{{ mensaje }}</span>';
?>
            <div class="paneles-formulario">
                <div class="pantalla-paneles">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos del plan indicativo</h2></header>
                        <p class="panel-formulario__paso"><span>1</span>Plan de desarrollo y líneas estratégicas</p>
                        <div class="panel-formulario__rejilla"<?= $editable ? '' : ' inert' ?>>
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="plan">Plan de desarrollo<span class="text-danger">*</span></label>
                                <select id="plan" v-model="intPlanDesarrollo" @change="getLineasEstrategicas()">
                                    <option value="">Seleccione</option>
                                    <option v-for="plan in arrPlanes" :key="plan.id" :value="plan.id">{{ plan.nombre }} ({{ plan.periodo }})</option>
                                </select>
                                <?= $errorDe('plan') ?>

                            </div>
                            <multiselect class="campo-doble" tag="lineas" title="Líneas estratégicas" :errors="errores.lineas" required="true" format="-" search="true" :values="['id']" :showup="['nombre']" :options="arrLineas" v-model="selectLineas">
                                <template v-slot="{options}">
                                    <multiselect-option v-for="(linea, index) in options" :key="index" :checked="linea.is_checked" :tag="'lineas' + index" :data="linea">{{ linea.nombre }}</multiselect-option>
                                </template>
                            </multiselect>
                            <div class="form-control">
                                <span class="form-label">Estado</span>
                                <div class="segmentado" role="radiogroup" aria-label="Estado">
                                    <button type="button" role="radio" :aria-checked="intEstado === 'S'" :class="{ 'segmentado--activo': intEstado === 'S' }" @click="intEstado = 'S'">Activo</button>
                                    <button type="button" role="radio" :aria-checked="intEstado === 'N'" :class="{ 'segmentado--activo': intEstado === 'N' }" @click="intEstado = 'N'">Inactivo</button>
                                </div>
                                <?= $errorDe('estado') ?>

                            </div>
                            <p v-if="intPlanDesarrollo && isCargado && !isLoading && arrLineas.length === 0" class="nota-ayuda nota-ayuda--alerta campo-ancho">Este plan de desarrollo no tiene líneas estratégicas activas. Créelas en Parametrización &gt; Planeación &gt; Líneas estratégicas.</p>
                        </div>
<?php if ($editable) { ?>
                        <p class="panel-formulario__paso"><span>2</span>Indicador que va a agregar</p>
                        <p v-if="arrIndicadores.length" class="nota-ayuda">El sector y el programa son los mismos para todo el plan indicativo. Para cambiarlos, quite primero los indicadores.</p>
                        <div class="panel-formulario__rejilla">
                            <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objSector.codigo, 'selector-catalogo--bloqueado': !intPlanDesarrollo || arrIndicadores.length > 0 }" role="button" tabindex="0" @click="abrirCatalogo('sectores', 'isModalSectores')" @keyup.enter="abrirCatalogo('sectores', 'isModalSectores')">
                                <span class="selector-catalogo__etiqueta">Sector<span class="text-danger">*</span></span>
                                <span v-if="objSector.codigo" class="selector-catalogo__valor" :title="objSector.nombre"><strong>{{ objSector.codigo }}</strong>{{ objSector.nombre }}</span>
                                <span v-else class="selector-catalogo__vacio">Clic para buscar</span>
                            </div>
                            <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objPrograma.codigo, 'selector-catalogo--bloqueado': !objSector.codigo || arrIndicadores.length > 0 }" role="button" tabindex="0" @click="abrirCatalogo('programas', 'isModalProgramas')" @keyup.enter="abrirCatalogo('programas', 'isModalProgramas')">
                                <span class="selector-catalogo__etiqueta">Programa<span class="text-danger">*</span></span>
                                <span v-if="objPrograma.codigo" class="selector-catalogo__valor" :title="objPrograma.nombre"><strong>{{ objPrograma.codigo }}</strong>{{ objPrograma.nombre }}</span>
                                <span v-else class="selector-catalogo__vacio">{{ objSector.codigo ? 'Clic para buscar' : 'Elija primero el sector' }}</span>
                            </div>
                            <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objProducto.codigo, 'selector-catalogo--bloqueado': !objPrograma.codigo }" role="button" tabindex="0" @click="abrirCatalogo('productos', 'isModalProductos')" @keyup.enter="abrirCatalogo('productos', 'isModalProductos')">
                                <span class="selector-catalogo__etiqueta">Producto<span class="text-danger">*</span></span>
                                <span v-if="objProducto.codigo" class="selector-catalogo__valor" :title="objProducto.nombre"><strong>{{ objProducto.codigo }}</strong>{{ objProducto.nombre }}</span>
                                <span v-else class="selector-catalogo__vacio">{{ objPrograma.codigo ? 'Clic para buscar' : 'Elija primero el programa' }}</span>
                            </div>
                            <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objIndicador.codigo, 'selector-catalogo--bloqueado': !objProducto.codigo }" role="button" tabindex="0" @click="abrirCatalogo('indicadores', 'isModalIndicadores')" @keyup.enter="abrirCatalogo('indicadores', 'isModalIndicadores')">
                                <span class="selector-catalogo__etiqueta">Indicador de producto<span class="text-danger">*</span></span>
                                <span v-if="objIndicador.codigo" class="selector-catalogo__valor" :title="objIndicador.nombre"><strong>{{ objIndicador.codigo }}</strong>{{ objIndicador.nombre }}</span>
                                <span v-else class="selector-catalogo__vacio">{{ objProducto.codigo ? 'Clic para buscar' : 'Elija primero el producto' }}</span>
                            </div>
                        </div>
                        <footer class="panel-formulario__pie">
                            <span class="celda-secundaria">Puede agregar varios indicadores del mismo programa.</span>
                            <button type="button" class="btn btn-primary" :disabled="!objIndicador.codigo" @click="addItem()">Agregar indicador</button>
                        </footer>
<?php } ?>
                        <p class="panel-formulario__paso"><span><?= $editable ? 3 : 2 ?></span>Indicadores y metas ({{ arrIndicadores.length }})</p>
                        <?= $errorDe('indicadores') ?>

                        <div v-if="arrIndicadores.length === 0" class="panel-formulario__vacio"><span>Todavía no hay indicadores. Cada uno que agregue aparece debajo, para escribir sus metas.</span></div>
                    </section>

                    <section v-for="(data, i) in arrIndicadores" :key="data.codigo" class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>{{ formatCodigo(data.codigo, [2, 2, 3, 2]) }} - {{ data.nombre }}</h2>
                            <span class="panel-formulario__contador">{{ data.metas.length }} meta(s)</span>
<?php if ($editable) { ?>
                            <app-button btn="eliminar" size="sm" @click="quitarIndicador(data)">Quitar indicador</app-button>
<?php } ?>
                        </header>
                        <p v-if="data.metas.length === 0" class="nota-ayuda nota-ayuda--alerta">Este indicador no tiene metas: en el banco de proyectos no se le podrán asignar recursos.</p>
                        <template v-if="estaAbierto(data.codigo)">
                            <section v-for="(meta, j) in data.metas" :key="j" class="panel-formulario">
                                <header class="panel-formulario__encabezado">
                                    <h2>Meta {{ meta.codigo }}</h2>
<?php if ($editable) { ?>
                                    <app-button btn="eliminar" size="sm" @click="quitarMeta(meta)">Quitar meta</app-button>
<?php } ?>
                                </header>
                                <p v-if="!estaProgramada(meta)" class="nota-ayuda">Falta programar la cantidad de los años de esta meta.</p>
                                <div class="panel-formulario__rejilla"<?= $editable ? '' : ' inert' ?>>
                                    <div class="form-control">
                                        <label class="form-label" :for="'metacodigo' + i + '_' + j">Código<span class="text-danger">*</span></label>
                                        <input type="text" :id="'metacodigo' + i + '_' + j" v-model="meta.codigo" maxlength="200">
                                    </div>
                                    <div class="form-control campo-doble">
                                        <label class="form-label d-flex" :for="'metanombre' + i + '_' + j">Nombre<span class="text-danger">*</span>
                                            <span class="formulario-contador">{{ meta.nombre.length }} / 200</span>
                                        </label>
                                        <input type="text" :id="'metanombre' + i + '_' + j" v-model="meta.nombre" maxlength="200">
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" :for="'metatendencia' + i + '_' + j">Tendencia<span class="text-danger">*</span></label>
                                        <select :id="'metatendencia' + i + '_' + j" v-model="meta.tendencia">
                                            <option value="">Seleccione</option>
                                            <option value="no acumulada">No acumulada</option>
                                            <option value="acumulada">Acumulada</option>
                                        </select>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" :for="'metatipo' + i + '_' + j">Tipo de meta<span class="text-danger">*</span></label>
                                        <select :id="'metatipo' + i + '_' + j" v-model="meta.tipo_linea">
                                            <option value="">Seleccione</option>
                                            <option value="incremento">Incremento</option>
                                            <option value="reduccion">Reducción</option>
                                            <option value="mantenimiento">Mantenimiento</option>
                                        </select>
                                    </div>
                                    <div class="form-control">
                                        <span class="form-label">Unidad de medida</span>
                                        <strong>{{ meta.unidad || '—' }}</strong>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" :for="'metabase' + i + '_' + j">Línea base</label>
                                        <input type="text" inputmode="decimal" class="text-right" :id="'metabase' + i + '_' + j" v-model="meta.linea_base">
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" :for="'metacantidad' + i + '_' + j">Cantidad del cuatrienio<span class="text-danger">*</span></label>
                                        <input type="number" min="0" step="any" class="text-right" :id="'metacantidad' + i + '_' + j" v-model="meta.cantidad">
                                    </div>
                                </div>
                                <table class="table fw-normal"<?= $editable ? '' : ' inert' ?>>
                                    <thead>
                                        <tr class="text-center">
                                            <th style="width: 1%">Año</th>
                                            <th>Cantidad</th>
                                            <th>Observaciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="anio in meta.cuatrenio" :key="anio.periodo">
                                            <td class="text-center">{{ anio.periodo }}</td>
                                            <td><div class="form-control"><input type="text" inputmode="decimal" class="text-right" v-model="anio.cantidad" :aria-label="'Cantidad de ' + anio.periodo"></div></td>
                                            <td><div class="form-control"><input type="text" v-model="anio.observaciones" :aria-label="'Observaciones de ' + anio.periodo"></div></td>
                                        </tr>
                                    </tbody>
                                </table>
                            </section>
<?php if ($editable) { ?>
                            <p class="panel-formulario__paso panel-formulario__paso--simple">Agregar una meta a este indicador</p>
                            <div class="panel-formulario__rejilla"<?= $editable ? '' : ' inert' ?>>
                                <div class="form-control">
                                    <label class="form-label" :for="'nuevacodigo' + i">Código<span class="text-danger">*</span></label>
                                    <input type="text" :id="'nuevacodigo' + i" v-model="data.meta.codigo" maxlength="200">
                                </div>
                                <div class="form-control campo-doble">
                                    <label class="form-label d-flex" :for="'nuevanombre' + i">Nombre<span class="text-danger">*</span>
                                        <span class="formulario-contador">{{ data.meta.nombre.length }} / 200</span>
                                    </label>
                                    <input type="text" :id="'nuevanombre' + i" v-model="data.meta.nombre" maxlength="200">
                                </div>
                                <div class="form-control">
                                    <label class="form-label" :for="'nuevatendencia' + i">Tendencia<span class="text-danger">*</span></label>
                                    <select :id="'nuevatendencia' + i" v-model="data.meta.tendencia">
                                        <option value="">Seleccione</option>
                                        <option value="no acumulada">No acumulada</option>
                                        <option value="acumulada">Acumulada</option>
                                    </select>
                                </div>
                                <div class="form-control">
                                    <label class="form-label" :for="'nuevatipo' + i">Tipo de meta<span class="text-danger">*</span></label>
                                    <select :id="'nuevatipo' + i" v-model="data.meta.tipo_linea">
                                        <option value="">Seleccione</option>
                                        <option value="incremento">Incremento</option>
                                        <option value="reduccion">Reducción</option>
                                        <option value="mantenimiento">Mantenimiento</option>
                                    </select>
                                </div>
                                <div class="form-control">
                                    <span class="form-label">Unidad de medida</span>
                                    <strong>{{ data.meta.unidad || '—' }}</strong>
                                </div>
                                <div class="form-control">
                                    <label class="form-label" :for="'nuevabase' + i">Línea base</label>
                                    <input type="text" inputmode="decimal" class="text-right" :id="'nuevabase' + i" v-model="data.meta.linea_base">
                                </div>
                                <div class="form-control">
                                    <label class="form-label" :for="'nuevacantidad' + i">Cantidad del cuatrienio<span class="text-danger">*</span></label>
                                    <input type="number" min="0" step="any" class="text-right" :id="'nuevacantidad' + i" v-model="data.meta.cantidad">
                                </div>
                            </div>
                            <footer class="panel-formulario__pie">
                                <span class="celda-secundaria">Al agregarla podrá programar la cantidad de cada año.</span>
                                <button type="button" class="btn btn-primary" @click="addItem('meta', data)">Agregar meta</button>
                            </footer>
<?php } ?>
                        </template>
                        <button type="button" class="panel-formulario__plegar" :aria-expanded="estaAbierto(data.codigo)" @click="alternar(data.codigo)">
                            <span>{{ estaAbierto(data.codigo) ? 'Ocultar metas' : 'Ver y agregar metas' }}</span>
                            <svg :class="{ 'panel-formulario__flecha--abierta': estaAbierto(data.codigo) }" class="panel-formulario__flecha" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    </section>
                </div>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Plan de desarrollo</dt><dd>{{ nombrePlan || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Líneas estratégicas</dt><dd>{{ nombresLineas.join(', ') || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Sector</dt><dd>{{ objSector.codigo ? objSector.codigo + ' - ' + objSector.nombre : '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Programa</dt><dd>{{ objPrograma.codigo ? formatCodigo(objPrograma.codigo, [2, 2]) + ' - ' + objPrograma.nombre : '—' }}</dd></div>
                        <div><dt>Indicadores</dt><dd>{{ arrIndicadores.length }}</dd></div>
                        <div><dt>Metas</dt><dd>{{ totalMetas }}</dd></div>
                    </dl>
                    <p v-if="indicadoresSinMetas" class="nota-ayuda">{{ indicadoresSinMetas }} indicador(es) sin metas.</p>
                    <p v-if="metasSinProgramar" class="nota-ayuda">{{ metasSinProgramar }} meta(s) sin cantidades por año.</p>
<?php if ($editable) { ?>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">{{ intConsecutivo > 0 ? 'Guardar cambios' : 'Guardar' }}</button>
<?php } ?>
                </section>
            </div>
