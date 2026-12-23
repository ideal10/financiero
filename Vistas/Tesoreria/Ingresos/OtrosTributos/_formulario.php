<?php
/**
 * El formulario de Editar en pasos, con el resumen de lo que falta
 * para guardar; debajo, las líneas de un ingreso compuesto o las fuentes de
 * uno simple. En consulta solo quedan los datos. Datos y métodos:
 * assets/js/Tesoreria/Ingresos/ingresos_otros_tributos.js.
 */
$editable = $data['editable'];
?>
            <div class="paneles-formulario<?= $editable ? '' : ' paneles-formulario--uno' ?>">
<?php if ($editable) { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del ingreso</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Identificación</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="nombre">Nombre del ingreso<span class="text-danger">*</span></label>
                            <input type="text" id="nombre" v-model="objCabecera.nombre" maxlength="200">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="precio">Precio de venta</label>
                            <input type="text" id="precio" class="text-right" inputmode="decimal" :value="objCabecera.precio" @input="objCabecera.precio = enMiles($event)">
                        </div>
                        <div class="form-control">
                            <span class="form-label">Tipo<span class="text-danger">*</span></span>
                            <div v-if="strTipoGuardado === 'S'" class="segmentado" role="group" aria-label="Tipo de ingreso">
                                <button v-for="(texto, valor) in { S: 'Simple', C: 'Compuesto' }" :key="valor" type="button" :class="{ 'segmentado--activo': objCabecera.tipo === valor }" :aria-pressed="String(objCabecera.tipo === valor)" @click="elegirTipo(valor)">{{ texto }}</button>
                            </div>
                            <input v-else type="text" aria-label="Tipo de ingreso" value="Compuesto" disabled>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="tipoIngreso">Tipo de ingreso<span class="text-danger">*</span></label>
                            <select id="tipoIngreso" v-model="objCabecera.tipo_ingreso">
                                <option v-if="!(objCabecera.tipo_ingreso in objTiposIngreso)" :value="objCabecera.tipo_ingreso" disabled>Seleccione</option>
                                <option v-for="(nombre, codigo) in objTiposIngreso" :key="codigo" :value="codigo">{{ nombre }}</option>
                            </select>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Destino y presupuesto</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <span class="form-label">¿Es de terceros?<span class="text-danger">*</span></span>
                            <div class="segmentado" role="group" aria-label="¿Es de terceros?">
                                <button v-for="[valor, texto] in [['1', 'Sí'], ['2', 'No']]" :key="valor" type="button" :class="{ 'segmentado--activo': objCabecera.tercero === valor }" :aria-pressed="String(objCabecera.tercero === valor)" @click="objCabecera.tercero = valor">{{ texto }}</button>
                            </div>
                        </div>
                        <div v-if="objCabecera.tercero === '2'" class="form-control">
                            <span class="form-label">¿Afecta presupuesto?<span class="text-danger">*</span></span>
                            <div class="segmentado" role="group" aria-label="¿Afecta presupuesto?">
                                <button v-for="[valor, texto] in [['2', 'Sí'], ['1', 'No']]" :key="valor" type="button" :class="{ 'segmentado--activo': objCabecera.presupuesto === valor }" :aria-pressed="String(objCabecera.presupuesto === valor)" @click="elegirPresupuesto(valor)">{{ texto }}</button>
                            </div>
                        </div>
                        <div v-else class="form-control">
                            <label class="form-label" for="sinPresupuesto">¿Afecta presupuesto?</label>
                            <input type="text" id="sinPresupuesto" :value="objCabecera.tercero === '1' ? 'No aplica: es de terceros' : 'Defina si es de terceros'" disabled>
                        </div>
                        <div class="form-control">
                            <span class="form-label">¿Contabiliza la liquidación?<span class="text-danger">*</span></span>
                            <div class="segmentado" role="group" aria-label="¿Contabiliza la liquidación?">
                                <button v-for="[valor, texto] in [['S', 'Sí'], ['N', 'No']]" :key="valor" type="button" :class="{ 'segmentado--activo': objCabecera.contabilizar === valor }" :aria-pressed="String(objCabecera.contabilizar === valor)" @click="objCabecera.contabilizar = valor">{{ texto }}</button>
                            </div>
                        </div>
                        <div class="form-control campo-ancho">
                            <span class="form-label">Destino<span class="text-danger">*</span></span>
                            <div class="segmentado" role="group" aria-label="Destino">
                                <button v-for="(nombre, codigo) in objDestinos" :key="codigo" type="button" :class="{ 'segmentado--activo': objCabecera.destino === codigo }" :aria-pressed="String(objCabecera.destino === codigo)" @click="objCabecera.destino = codigo">{{ nombreDestino(codigo) }}</button>
                            </div>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>3</span>{{ objCabecera.tipo === 'S' ? 'Detalle contable' : 'Agregar detalle contable' }}</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-doble">
                            <label class="form-label" for="concepto">Concepto contable<span class="text-danger">*</span></label>
                            <select id="concepto" v-model="objLinea.concepto">
                                <option value="">Seleccione</option>
                                <option v-if="objLinea.concepto && !arrConceptos.some((e) => e.code === objLinea.concepto)" :value="objLinea.concepto">{{ objLinea.concepto }} - (no es un concepto de ingresos)</option>
                                <option v-for="concepto in arrConceptos" :key="concepto.code" :value="concepto.code">{{ concepto.code }} - {{ concepto.name }}</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="porcentaje">Porcentaje<span class="text-danger">*</span></label>
                            <input type="number" id="porcentaje" class="text-right" v-model="objLinea.porcentaje" min="0" max="100" step="any">
                        </div>
                        <template v-if="isPresupuestal">
<?php require dirname(__DIR__).'/_rubro_tarjeta.php'; ?>
                        </template>
                        <div v-else-if="objCabecera.tipo === 'C'" class="form-control campo-ancho">
                            <label class="form-label" for="seccion">Sección presupuestal</label>
                            <select id="seccion" v-model="objLinea.seccion">
                                <option value="">Ninguna</option>
                                <option v-for="seccion in arrSecciones" :key="seccion.code" :value="seccion.code">{{ seccion.code }} - {{ seccion.name }}</option>
                            </select>
                        </div>
                    </div>
                    <footer v-if="isPresupuestal || objCabecera.tipo === 'C'" class="panel-formulario__pie">
                        <span>
                            <template v-if="isPresupuestal">
                                <button type="button" class="btn btn-white me-1" title="Abre Creación de rubros en otra pestaña, sin perder lo que lleva aquí; luego búsquelo de nuevo" @click="crearRubro()">Crear rubro</button>
                                <button v-if="objLinea.cuenta.code" type="button" class="btn btn-white" title="Quitar el rubro elegido" @click="quitarRubro()">Quitar rubro</button>
                            </template>
                        </span>
                        <span v-if="objCabecera.tipo === 'C'" class="d-flex align-items-center gap-1">
                            <span class="badge" :class="porcentajeRestante === 0 ? 'badge-success' : 'badge-warning'">{{ porcentajeRestante === 0 ? 'Repartido 100%' : porcentajeRestante > 0 ? 'Falta repartir ' + porcentajeRestante + '%' : 'Sobra ' + -porcentajeRestante + '%' }}</span>
                            <button type="button" class="btn btn-primary" @click="agregar()">Agregar detalle</button>
                        </span>
                    </footer>
                </section>
<?php } ?>

                <div class="pantalla-paneles">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2><?= $editable ? 'Resumen' : 'Datos del ingreso' ?></h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Nombre</dt><dd>{{ objCabecera.nombre || '—' }}</dd></div>
                        <div><dt>Código</dt><dd>{{ strCodigo || strSiguiente }}</dd></div>
                        <div><dt>Tipo</dt><dd>{{ objCabecera.tipo === 'S' ? 'Simple' : 'Compuesto' }}</dd></div>
                        <div><dt>Precio de venta</dt><dd>${{ objCabecera.precio || '0' }}</dd></div>
                        <div><dt>Tipo de ingreso</dt><dd>{{ objTiposIngreso[objCabecera.tipo_ingreso] ?? objCabecera.tipo_ingreso }}</dd></div>
                        <div><dt>De terceros</dt><dd>{{ { 1: 'Sí', 2: 'No' }[objCabecera.tercero] ?? 'Sin definir' }}</dd></div>
                        <div><dt>Destino</dt><dd>{{ nombreDestino(objCabecera.destino) }}</dd></div>
                        <div><dt>Contabiliza la liquidación</dt><dd>{{ objCabecera.contabilizar === 'S' ? 'Sí' : 'No' }}</dd></div>
                        <div><dt>Afecta presupuesto</dt><dd>{{ isPresupuestal ? 'Sí' : 'No' }}</dd></div>
                        <template v-if="objCabecera.tipo === 'S'">
                            <div class="datos-rubro__completo"><dt>Concepto contable</dt><dd>{{ nombreConcepto(objLinea.concepto) || '—' }}</dd></div>
                            <div v-if="isPresupuestal" class="datos-rubro__completo"><dt>Cuenta presupuestal</dt><dd>{{ conNombre(objLinea.cuenta) || '—' }}</dd></div>
                            <div v-if="isPresupuestal && objLinea.clasificador" class="datos-rubro__completo"><dt>{{ objClasificadores[objLinea.clasificador] }}</dt><dd>{{ conNombre(objLinea.clasificadora) || '—' }}</dd></div>
                        </template>
                        <div><dt>Porcentaje</dt><dd>{{ objCabecera.tipo === 'S' ? objLinea.porcentaje : totalPorcentaje }}%</dd></div>
                    </dl>
<?php if ($editable) { ?>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">Guardar cambios</button>
<?php } ?>
                </section>
                <conceptos-contables :conceptos="conceptosElegidos" :tipos="['C']" :programacion="objProgramacion" :consultar="consultarConcepto" @actualizar="recargarConceptos()"></conceptos-contables>
                </div>
            </div>

            <section v-if="objCabecera.tipo === 'C'" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Detalle contable <span class="panel-formulario__contador">{{ arrLineas.length }}</span></h2>
                </header>
                <p v-if="!arrLineas.length" class="panel-formulario__vacio"><?= $editable ? 'Agregue al menos un detalle en el paso 3.' : 'El ingreso no tiene detalle contable.' ?></p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Concepto</th>
                                <th>Cuenta presupuestal</th>
                                <th>Cuenta clasificadora</th>
                                <th>Fuente</th>
                                <th>Sección presupuestal</th>
                                <th style="width: 1%">Porcentaje</th>
<?php if ($editable) { ?>
                                <th style="width: 1%"></th>
<?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, index) in arrLineas" :key="index">
                                <td>{{ nombreConcepto(linea.concepto) }}</td>
                                <td>{{ linea.cuenta.code }}<div class="celda-secundaria">{{ linea.cuenta.name }}</div></td>
                                <td>{{ linea.clasificadora.code }}<div class="celda-secundaria">{{ linea.clasificadora.name }}</div></td>
                                <td>{{ linea.fuente.code }}<div class="celda-secundaria">{{ linea.fuente.name }}</div></td>
                                <td>{{ nombreSeccion(linea.seccion) }}</td>
                                <td class="text-right">{{ linea.porcentaje }}%</td>
<?php if ($editable) { ?>
                                <td class="text-center"><button type="button" class="btn btn-danger btn-sm" @click="arrLineas.splice(index, 1)">Eliminar</button></td>
<?php } ?>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="5" class="text-right">Total:</td>
                                <td class="text-right">{{ totalPorcentaje }}%</td>
<?php if ($editable) { ?>
                                <td></td>
<?php } ?>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
            <template v-else-if="isPresupuestal">
<?php require dirname(__DIR__).'/_fuentes.php'; ?>
            </template>
