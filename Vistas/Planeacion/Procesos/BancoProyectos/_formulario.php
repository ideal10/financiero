<?php
/**
 * El formulario de Crear y de Ver, en cuatro pasos: el proyecto, el plan y
 * programa, la dependencia y los recursos (un panel por indicador, con las
 * fuentes de cada meta y sus actividades); a la derecha, el resumen y, al
 * final, la estructura presupuestal. Datos y métodos:
 * assets/js/Planeacion/Procesos/banco_proyectos.js y formulario_comun.js.
 */
$editable = $data['editable'];
$errorDe = fn (string $campo): string => '<span v-for="(mensaje, i) in errores.'.$campo.'" :key="i" class="text-danger">{{ mensaje }}</span>';
?>
            <div class="paneles-formulario">
                <div class="pantalla-paneles">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos del proyecto</h2></header>
                        <p class="panel-formulario__paso"><span>1</span>Identificación</p>
                        <div class="panel-formulario__rejilla"<?= $editable ? '' : ' inert' ?>>
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="objeto">Nombre del proyecto<span class="text-danger">*</span></label>
                                <textarea id="objeto" rows="2" v-model="strObjeto"></textarea>
                                <?= $errorDe('objeto') ?>

                            </div>
                            <div class="form-control">
                                <label class="form-label" for="bpin">Código BPIN<span class="text-danger">*</span></label>
                                <input type="text" id="bpin" v-model="strBpin" placeholder="13 caracteres o más">
                                <?= $errorDe('bpin') ?>

                            </div>
                            <div class="form-control">
                                <label class="form-label" for="fechaRegistro">Fecha de registro<span class="text-danger">*</span></label>
                                <input type="date" id="fechaRegistro" v-model="strFechaRegistro" @change="changeSeccion()">
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="responsable">Responsable<span class="text-danger">*</span></label>
                                <select id="responsable" v-model="intResponsable">
                                    <option value="">Seleccione</option>
                                    <option v-for="area in arrAreas" :key="area.codigo" :value="area.codigo">{{ area.codigo }} - {{ area.nombre }}</option>
                                </select>
                                <?= $errorDe('responsable') ?>

                            </div>
                        </div>
                        <p class="panel-formulario__paso"><span>2</span>Plan de desarrollo y programa</p>
<?php if ($editable) { ?>
                        <p v-if="arrRubros.length" class="nota-ayuda nota-ayuda--alerta">Si cambia el plan, el sector o el programa se borran las fuentes y actividades que ya agregó.</p>
<?php } ?>
                        <div class="panel-formulario__rejilla"<?= $editable ? '' : ' inert' ?>>
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="plan">Plan de desarrollo<span class="text-danger">*</span></label>
                                <select id="plan" v-model="intPlan" @change="changePlan()">
                                    <option value="">Seleccione</option>
                                    <option v-for="plan in arrPlanes" :key="plan.id" :value="plan.id">{{ plan.nombre }} ({{ plan.periodo }})</option>
                                </select>
                                <?= $errorDe('plan') ?>

                            </div>
                            <div class="campo-ancho">
                                <div class="selector-catalogo" :class="{ 'selector-catalogo--elegido': objSector.codigo, 'selector-catalogo--bloqueado': !intPlan }" role="button" tabindex="0" @click="abrirCatalogo('sectores', 'isModalSectores')" @keyup.enter="abrirCatalogo('sectores', 'isModalSectores')">
                                    <span class="selector-catalogo__etiqueta">Sector<span class="text-danger">*</span></span>
                                    <span v-if="objSector.codigo" class="selector-catalogo__valor" :title="objSector.nombre"><strong>{{ objSector.codigo }}</strong>{{ objSector.nombre }}</span>
                                    <span v-else class="selector-catalogo__vacio">{{ intPlan ? 'Clic para buscar' : 'Elija primero el plan de desarrollo' }}</span>
                                </div>
                                <?= $errorDe('sector') ?>

                            </div>
                            <div class="campo-ancho">
                                <div class="selector-catalogo" :class="{ 'selector-catalogo--elegido': objPrograma.codigo, 'selector-catalogo--bloqueado': !objSector.codigo }" role="button" tabindex="0" @click="abrirCatalogo('programas', 'isModalProgramas')" @keyup.enter="abrirCatalogo('programas', 'isModalProgramas')">
                                    <span class="selector-catalogo__etiqueta">Programa<span class="text-danger">*</span></span>
                                    <span v-if="objPrograma.codigo" class="selector-catalogo__valor" :title="objPrograma.nombre"><strong>{{ objPrograma.codigo }}</strong>{{ objPrograma.nombre }}</span>
                                    <span v-else class="selector-catalogo__vacio">{{ objSector.codigo ? 'Clic para buscar' : 'Elija primero el sector' }}</span>
                                </div>
                                <?= $errorDe('programa') ?>

                            </div>
                        </div>
                        <p class="panel-formulario__paso"><span>3</span>Dependencia y estado</p>
                        <div class="panel-formulario__rejilla"<?= $editable ? '' : ' inert' ?>>
                            <div class="form-control">
                                <label class="form-label" for="seccion">Sección presupuestal<span class="text-danger">*</span></label>
                                <select id="seccion" v-model="intSeccion" @change="changeSeccion()">
                                    <option value="">Seleccione</option>
                                    <option v-for="seccion in arrSecciones" :key="seccion.codigo" :value="seccion.codigo">{{ seccion.codigo }} - {{ seccion.nombre }}</option>
                                </select>
                                <?= $errorDe('seccion') ?>

                            </div>
                            <div class="form-control campo-doble">
                                <label class="form-label" for="dependencia">Dependencia<span class="text-danger">*</span></label>
                                <select id="dependencia" v-model="intDependencia" :disabled="!intSeccion">
                                    <option value="">{{ intSeccion ? 'Seleccione' : 'Elija primero la sección' }}</option>
                                    <option v-for="dependencia in arrDependencias" :key="dependencia.codigo" :value="dependencia.codigo">{{ dependencia.codigo }} - {{ dependencia.nombre }}</option>
                                </select>
                                <?= $errorDe('dependencia') ?>

                            </div>
                            <p v-if="avisoDependencia" class="nota-ayuda nota-ayuda--alerta campo-ancho">{{ avisoDependencia }}</p>
                            <div class="form-control campo-ancho">
                                <span class="form-label">Estado del proyecto<span class="text-danger">*</span></span>
                                <div class="segmentado" role="radiogroup" aria-label="Estado del proyecto">
                                    <button v-for="estado in arrOpcionesEstado" :key="estado.valor" type="button" role="radio" :aria-checked="strEstadoProyecto === estado.valor" :class="{ 'segmentado--activo': strEstadoProyecto === estado.valor }" @click="changeEstadoProyecto(estado.valor)">{{ estado.nombre }}</button>
                                </div>
                                <?= $errorDe('estado_proyecto') ?>

                            </div>
                        </div>
                        <p class="panel-formulario__paso"><span>4</span>Recursos y actividades por indicador ({{ arrIndicadores.length }})</p>
                        <?= $errorDe('rubros') ?>

                        <div v-if="!objPrograma.codigo" class="panel-formulario__vacio"><span>Al elegir el programa aparecen debajo los indicadores de su plan indicativo.</span></div>
                        <p v-else-if="!isLoading && arrIndicadores.length === 0" class="nota-ayuda nota-ayuda--alerta">El programa no tiene indicadores en un plan indicativo activo. Créelos en Plan indicativo.</p>
                    </section>

                    <section v-for="(data, i) in arrIndicadores" :key="data.codigo" class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>{{ formatCodigo(data.codigo, [2, 2, 3, 2]) }} - {{ data.nombre }}</h2>
                            <span class="panel-formulario__contador">{{ dinero(totalIndicador(data)) }}</span>
                        </header>
                        <template v-if="estaAbierto(data.codigo)">
                            <p v-if="data.metas.length === 0" class="nota-ayuda nota-ayuda--alerta">Este indicador no tiene metas en el plan indicativo: no se le pueden asignar recursos.</p>
                            <section v-for="(meta, j) in data.metas" :key="meta.codigo" class="panel-formulario">
                                <header class="panel-formulario__encabezado">
                                    <h2>Meta {{ meta.codigo }} - {{ meta.nombre }}</h2>
                                    <span class="panel-formulario__contador">{{ dinero(meta.valor_total) }}</span>
                                </header>
<?php if ($editable) { ?>
                                <div class="panel-formulario__rejilla">
                                    <div class="form-control">
                                        <label class="form-label" :for="'periodo' + i + '_' + j">Año</label>
                                        <select :id="'periodo' + i + '_' + j" v-model="meta.vigencia">
                                            <option v-for="periodo in arrCuatrenio" :key="periodo" :value="periodo">{{ periodo }}</option>
                                        </select>
                                    </div>
                                    <div class="form-control">
                                        <span class="form-label">Medio de pago</span>
                                        <div class="segmentado" role="radiogroup" aria-label="Medio de pago">
                                            <button v-for="medio in ['CSF', 'SSF']" :key="medio" type="button" role="radio" :aria-checked="meta.fuente.medio_pago === medio" :class="{ 'segmentado--activo': meta.fuente.medio_pago === medio }" @click="meta.fuente.medio_pago = medio">{{ medio }}</button>
                                        </div>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label" :for="'valor' + i + '_' + j">Valor inicial</label>
                                        <input type="text" inputmode="decimal" class="text-right" :id="'valor' + i + '_' + j" :value="meta.fuente.valor_formato" placeholder="0" @input="escribirInicial(meta.fuente, $event)" @keyup.enter="addItem('fuente', meta)">
                                    </div>
                                    <div class="selector-catalogo selector-catalogo--doble" :class="{ 'selector-catalogo--elegido': meta.fuente.codigo }" role="button" tabindex="0" @click="abrirFuentes(i, j)" @keyup.enter="abrirFuentes(i, j)">
                                        <span class="selector-catalogo__etiqueta">Fuente</span>
                                        <span v-if="meta.fuente.codigo" class="selector-catalogo__valor" :title="meta.fuente.nombre"><strong>{{ meta.fuente.codigo }}</strong>{{ meta.fuente.nombre }}</span>
                                        <span v-else class="selector-catalogo__vacio">Clic para buscar</span>
                                    </div>
                                    <button type="button" class="btn btn-primary" @click="addItem('fuente', meta)">Agregar fuente</button>
                                </div>
<?php } ?>
                                <div class="overflow-auto">
                                    <table class="table fw-normal" style="table-layout: fixed; min-width: 31rem">
                                        <thead>
                                            <tr class="text-center">
                                                <th style="width: 6.5rem">Año</th>
                                                <th>Fuente</th>
                                                <th style="width: 6rem">Medio de pago</th>
                                                <th style="width: 9rem">Valor vigente</th>
<?php if ($editable) { ?>
                                                <th style="width: 3.5rem"></th>
<?php } ?>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <template v-for="(fuente, k) in meta.fuentes" :key="k">
                                            <tr>
<?php if ($editable) { ?>
                                                <td><div class="form-control"><select v-model="fuente.vigencia" aria-label="Año" @change="setRubros()">
                                                    <option v-for="periodo in arrCuatrenio" :key="periodo" :value="periodo">{{ periodo }}</option>
                                                </select></div></td>
                                                <td><div class="selector-catalogo" :class="{ 'selector-catalogo--elegido': fuente.codigo }" role="button" tabindex="0" @click="abrirFuentes(i, j, k)" @keyup.enter="abrirFuentes(i, j, k)">
                                                    <span class="selector-catalogo__etiqueta">Fuente</span>
                                                    <span v-if="fuente.codigo" class="selector-catalogo__valor" :title="fuente.nombre"><strong>{{ fuente.codigo }}</strong>{{ fuente.nombre }}</span>
                                                    <span v-else class="selector-catalogo__vacio">Clic para buscar</span>
                                                </div></td>
                                                <td><div class="form-control"><select v-model="fuente.medio_pago" aria-label="Medio de pago" @change="setRubros()">
                                                    <option value="CSF">CSF</option>
                                                    <option value="SSF">SSF</option>
                                                </select></div></td>
                                                <td class="text-right text-nowrap fw-bold" :class="{ 'text-danger': fuente.valor < 0 }">{{ dinero(fuente.valor) }}</td>
                                                <td><app-button btn="eliminar" size="sm" title="Quitar la fuente" aria-label="Quitar la fuente" @click="delItem('fuente', fuente)"></app-button></td>
<?php } else { ?>
                                                <td class="text-center">{{ fuente.vigencia }}</td>
                                                <td>{{ fuente.codigo }}<div class="celda-secundaria">{{ fuente.nombre }}</div></td>
                                                <td class="text-center">{{ fuente.medio_pago }}</td>
                                                <td class="text-right text-nowrap">{{ dinero(fuente.valor) }}</td>
<?php } ?>
                                            </tr>
                                            <tr>
                                                <td colspan="<?= $editable ? 5 : 4 ?>">
<?php if ($editable) { ?>
                                                    <div class="panel-formulario__rejilla">
                                                        <div v-for="parte in arrPartes" :key="parte.campo" class="form-control">
                                                            <label class="form-label" :for="parte.campo + i + '_' + j + '_' + k">{{ parte.nombre }}</label>
                                                            <input type="text" inputmode="decimal" class="text-right" :id="parte.campo + i + '_' + j + '_' + k" :value="fuente.textos[parte.campo]" placeholder="0" @input="escribirParte(fuente, parte.campo, $event)">
                                                        </div>
                                                    </div>
                                                    <span v-if="fuente.valor < 0" class="text-danger">Las reducciones y los contracréditos suman más que lo que tiene.</span>
<?php } else { ?>
                                                    <span class="celda-secundaria">{{ textoPartes(fuente) }}</span>
<?php } ?>
                                                    <div v-for="(modificacion, n) in modificacionesDe(fuente)" :key="n" class="celda-secundaria">
                                                        <a :href="'<?= URL ?>/planeacion/procesos/modificacion-proyecto/ver/' + modificacion.tipo + '/' + modificacion.acto">{{ modificacion.nombre }}</a>: {{ nombreParte(modificacion.columna).toLowerCase() }} de {{ dinero(modificacion.valor) }}
                                                    </div>
                                                </td>
                                            </tr>
                                            </template>
                                            <tr v-if="meta.fuentes.length === 0">
                                                <td colspan="<?= $editable ? 5 : 4 ?>" class="text-center">La meta no tiene fuentes.</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                            <p class="panel-formulario__paso panel-formulario__paso--simple">Actividades del indicador ({{ data.actividades.length }})</p>
                            <ul v-if="data.actividades.length" class="lista-rubros">
                                <li v-for="(actividad, k) in data.actividades" :key="k">
                                    <div class="lista-rubros__cuerpo">
<?php if ($editable) { ?>
                                        <div class="form-control"><input type="text" v-model="actividad.descripcion" :aria-label="'Actividad ' + (k + 1)"></div>
<?php } else { ?>
                                        {{ actividad.descripcion }}
<?php } ?>
                                    </div>
<?php if ($editable) { ?>
                                    <app-button btn="eliminar" size="sm" title="Quitar la actividad" aria-label="Quitar la actividad" @click="delItem('actividad', actividad)"></app-button>
<?php } ?>
                                </li>
                            </ul>
<?php if ($editable) { ?>
                            <div class="panel-formulario__rejilla">
                                <div class="form-control campo-doble">
                                    <label class="form-label" :for="'actividad' + i">Actividad nueva</label>
                                    <input type="text" :id="'actividad' + i" v-model="data.actividad" @keyup.enter="addItem('actividad', data)">
                                </div>
                                <div class="form-control">
                                    <span class="form-label">&nbsp;</span>
                                    <button type="button" class="btn btn-primary" @click="addItem('actividad', data)">Agregar actividad</button>
                                </div>
                            </div>
<?php } ?>
                        </template>
                        <button type="button" class="panel-formulario__plegar" :aria-expanded="estaAbierto(data.codigo)" @click="alternar(data.codigo)">
                            <span>{{ estaAbierto(data.codigo) ? 'Ocultar metas, fuentes y actividades' : 'Ver metas, fuentes y actividades' }}</span>
                            <svg :class="{ 'panel-formulario__flecha--abierta': estaAbierto(data.codigo) }" class="panel-formulario__flecha" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    </section>
                </div>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Proyecto</dt><dd>{{ strObjeto || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Plan de desarrollo</dt><dd>{{ nombrePlan || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Programa</dt><dd>{{ objPrograma.codigo ? formatCodigo(objPrograma.codigo, [2, 2]) + ' - ' + objPrograma.nombre : '—' }}</dd></div>
                        <div v-if="objPrograma.codigo_subprograma" class="datos-rubro__completo"><dt>Subprograma</dt><dd>{{ formatCodigo(objPrograma.codigo_subprograma, [2, 2, 4]) }} - {{ objPrograma.nombre_subprograma }}</dd></div>
                        <div v-if="intConsecutivo"><dt>Última actualización</dt><dd>{{ strFechaActualizacion.split('-').reverse().join('/') }}</dd></div>
                        <div><dt>Fuentes</dt><dd>{{ arrRubros.length }}</dd></div>
                        <div v-for="parte in arrPartes" :key="parte.campo"><dt>{{ parte.nombre }}</dt><dd>{{ dinero(totalParte(parte.campo)) }}</dd></div>
                        <div><dt>Valor vigente</dt><dd><strong>{{ dinero(totalValor) }}</strong></dd></div>
                    </dl>
                    <p v-if="arrRubros.some((rubro) => !(Number(rubro.valor) > 0))" class="nota-ayuda">Hay fuentes con valor cero.</p>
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
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Estructura presupuestal</h2>
                    <span class="panel-formulario__contador">{{ arrRubros.length }}</span>
                </header>
                <p class="nota-ayuda">Los rubros se arman solos con las fuentes de cada meta, el BPIN y la dependencia.</p>
                <div class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Año</th>
                                <th>Rubro</th>
                                <th>Producto</th>
                                <th>Indicador</th>
                                <th>Meta</th>
                                <th>Fuente</th>
                                <th>Medio de pago</th>
                                <th v-for="parte in arrPartes" :key="parte.campo">{{ parte.nombre }}</th>
                                <th>Valor vigente</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data, index) in arrRubros" :key="index">
                                <td class="text-center">{{ data.vigencia }}</td>
                                <td>{{ formatCodigo(data.codigo_indicador, [2, 2, 3, 2]) + '-' + strBpin + '-' + data.codigo_meta + '-' + data.codigo + '-' + intDependencia }}</td>
                                <td>{{ formatCodigo(data.codigo_producto, [2, 2, 3]) }}<div class="celda-secundaria">{{ data.nombre_producto }}</div></td>
                                <td>{{ formatCodigo(data.codigo_indicador, [2, 2, 3, 2]) }}<div class="celda-secundaria">{{ data.nombre_indicador }}</div></td>
                                <td>{{ data.codigo_meta }}<div class="celda-secundaria">{{ data.nombre_meta }}</div></td>
                                <td>{{ data.codigo }}<div class="celda-secundaria">{{ data.nombre }}</div></td>
                                <td class="text-center">{{ data.medio_pago }}</td>
                                <td v-for="parte in arrPartes" :key="parte.campo" class="text-right text-nowrap">{{ dinero(data[parte.campo]) }}</td>
                                <td class="text-right text-nowrap">{{ dinero(data.valor) }}</td>
                            </tr>
                            <tr v-if="arrRubros.length === 0">
                                <td colspan="13" class="text-center">Agregue fuentes a las metas para ver sus rubros.</td>
                            </tr>
                        </tbody>
                        <tfoot v-if="arrRubros.length">
                            <tr>
                                <td colspan="7" class="text-right fw-bold">Total</td>
                                <td v-for="parte in arrPartes" :key="parte.campo" class="text-right text-nowrap fw-bold">{{ dinero(totalParte(parte.campo)) }}</td>
                                <td class="text-right text-nowrap fw-bold">{{ dinero(totalValor) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
