<?php
/**
 * El formulario de Crear y Editar en pasos, con el resumen de lo que falta
 * para guardar, y el detalle debajo. En consulta solo quedan los datos. Datos y
 * métodos: assets/js/Tesoreria/Recursos/retenciones_pago.js.
 */
$editable = $data['editable'];
$conceptos = [['causacion', 'RE', 'Causación', ' v-if="objColumnas.causacion"'], ['ingreso', 'RI', 'Ingreso', ''], ['sgr', 'SR', 'SGR', ' v-if="objColumnas.sgr"']];
?>
            <div class="paneles-formulario<?= $editable ? '' : ' paneles-formulario--uno' ?>">
<?php if ($editable) { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la retención</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Identificación</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-doble">
                            <label class="form-label" for="nombre">Nombre<span class="text-danger">*</span></label>
                            <input type="text" id="nombre" v-model="objCabecera.nombre" maxlength="150">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="valor">Valor de la retención (%)<span class="text-danger">*</span></label>
                            <input type="number" id="valor" class="text-right" v-model="objCabecera.valor" min="0" max="100" step="any">
                        </div>
                        <div class="campo-ancho">
                            <div class="contrato-marcas">
                                <label class="contrato-marca" for="iva"><span class="form-switch"><input type="checkbox" id="iva" v-model="objCabecera.iva" true-value="1" false-value="0"><span></span></span>Es de IVA</label>
                                <label class="contrato-marca" for="nomina"><span class="form-switch"><input type="checkbox" id="nomina" v-model="objCabecera.nomina" true-value="1" false-value="0"><span></span></span>Es de nómina</label>
                            </div>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>¿De quién es el dinero?<b class="text-danger">*</b></p>
                    <div class="opciones-tarjeta" role="group" aria-label="¿De quién es el dinero?">
                        <button v-for="[valor, titulo, texto] in [['0', 'Propia', 'Es un ingreso de la entidad y afecta su presupuesto.'], ['1', 'De terceros', 'Se le debe a otra entidad. Solo lleva el concepto de ingreso.']]" :key="valor" type="button" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': objCabecera.terceros === valor }" :aria-pressed="String(objCabecera.terceros === valor)" @click="objCabecera.terceros = valor"><strong>{{ titulo }}</strong><span>{{ texto }}</span></button>
                    </div>

                    <p class="panel-formulario__paso"><span>3</span>Agregar detalle</p>
                    <p v-if="objCabecera.terceros === ''" class="panel-formulario__vacio">Defina primero si la retención es propia o de terceros.</p>
                    <template v-else>
                        <div class="panel-formulario__rejilla">
                            <div class="form-control campo-doble">
                                <label class="form-label" for="ingreso">Concepto de ingreso<span class="text-danger">*</span></label>
                                <select id="ingreso" v-model="objLinea.ingreso">
                                    <option value="">Seleccione</option>
                                    <option v-for="concepto in conceptosDe('RI')" :key="concepto.code" :value="concepto.code">{{ concepto.code }} - {{ concepto.name }}</option>
                                </select>
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="porcentaje">Porcentaje<span class="text-danger">*</span></label>
                                <input type="number" id="porcentaje" class="text-right" v-model="objLinea.porcentaje" min="0" max="100" step="any">
                            </div>
                            <div v-if="isPropia" class="form-control campo-ancho">
                                <label class="form-label" for="causacion">Concepto de causación<span class="text-danger">*</span></label>
                                <select id="causacion" v-model="objLinea.causacion">
                                    <option value="">Seleccione</option>
                                    <option v-for="concepto in conceptosDe('RE')" :key="concepto.code" :value="concepto.code">{{ concepto.code }} - {{ concepto.name }}</option>
                                </select>
                            </div>
                            <div v-if="usaSgr" class="form-control campo-ancho">
                                <label class="form-label" for="sgr">Concepto SGR</label>
                                <select id="sgr" v-model="objLinea.sgr">
                                    <option value="">Ninguno</option>
                                    <option v-for="concepto in conceptosDe('SR')" :key="concepto.code" :value="concepto.code">{{ concepto.code }} - {{ concepto.name }}</option>
                                </select>
                            </div>
                            <div class="form-control campo-ancho">
                                <span class="form-label">Destino</span>
                                <div class="segmentado" role="group" aria-label="Destino">
                                    <button v-for="(nombre, codigo) in objDestinos" :key="codigo" type="button" :class="{ 'segmentado--activo': objLinea.destino === codigo }" :aria-pressed="String(objLinea.destino === codigo)" @click="objLinea.destino = codigo">{{ nombre }}</button>
                                </div>
                            </div>
                            <template v-if="isPropia">
<?php require dirname(__DIR__, 2).'/Ingresos/_rubro_tarjeta.php'; ?>
                            </template>
                        </div>
                        <footer class="panel-formulario__pie">
                            <span>
                                <template v-if="isPropia">
                                    <button type="button" class="btn btn-white me-1" title="Abre Creación de rubros en otra pestaña, sin perder lo que lleva aquí; luego búsquelo de nuevo" @click="crearRubro()">Crear rubro</button>
                                    <button v-if="objLinea.cuenta.code" type="button" class="btn btn-white" title="Quitar el rubro elegido" @click="quitarRubro()">Quitar rubro</button>
                                </template>
                            </span>
                            <span class="d-flex align-items-center gap-1">
                                <span class="badge" :class="porcentajeRestante === 0 ? 'badge-success' : 'badge-warning'">{{ porcentajeRestante === 0 ? 'Repartido 100%' : porcentajeRestante > 0 ? 'Falta repartir ' + porcentajeRestante + '%' : 'Sobra ' + -porcentajeRestante + '%' }}</span>
                                <button type="button" class="btn btn-primary" @click="agregar()">Agregar detalle</button>
                            </span>
                        </footer>
                    </template>
                </section>
<?php } ?>

                <div class="pantalla-paneles">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2><?= $editable ? 'Resumen' : 'Datos de la retención' ?></h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Nombre</dt><dd>{{ objCabecera.nombre || '—' }}</dd></div>
                        <div><dt>Valor de la retención</dt><dd>{{ objCabecera.valor }}%</dd></div>
                        <div><dt>De terceros</dt><dd>{{ siNo(objCabecera.terceros) }}</dd></div>
                        <div><dt>De IVA</dt><dd>{{ siNo(objCabecera.iva) }}</dd></div>
                        <div><dt>De nómina</dt><dd>{{ siNo(objCabecera.nomina) }}</dd></div>
                        <div><dt>Suma del detalle</dt><dd :class="{ 'text-danger': arrLineas.length && totalPorcentaje !== 100 }">{{ totalPorcentaje }}%</dd></div>
<?php if (! $editable) { ?>
                        <div><dt>Tipo</dt><dd>{{ strTipo }}</dd></div>
<?php } ?>
                    </dl>
<?php if ($editable) { ?>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">{{ strCodigo ? 'Guardar cambios' : 'Guardar retención' }}</button>
<?php } ?>
                </section>
                <conceptos-contables :conceptos="conceptosElegidos" :tipos="tiposConcepto" :programacion="objProgramacion" :consultar="consultarConcepto" @actualizar="recargarConceptos()"></conceptos-contables>
                </div>
            </div>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Detalle <span class="panel-formulario__contador">{{ arrLineas.length }}</span></h2>
                </header>
<?php if ($editable) { ?>
                <p v-if="strSobra" class="nota-ayuda nota-ayuda--alerta">{{ strSobra }}</p>
<?php } ?>
                <p v-if="!arrLineas.length" class="panel-formulario__vacio"><?= $editable ? 'Agregue al menos un detalle en el paso 3.' : 'La retención no tiene detalle.' ?></p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
<?php foreach ($conceptos as [, , $titulo, $si]) { ?>
                                <th<?= $si ?>><?= $titulo ?></th>
<?php } ?>
                                <template v-if="objColumnas.presupuesto">
                                    <th>Cuenta presupuestal</th>
                                    <th>Cuenta clasificadora</th>
                                    <th>Fuente</th>
                                    <th>Sección presupuestal</th>
                                </template>
                                <th style="width: 1%">Destino</th>
                                <th style="width: 1%">Porcentaje</th>
<?php if ($editable) { ?>
                                <th style="width: 1%"></th>
<?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, index) in arrLineas" :key="index">
<?php foreach ($conceptos as [$campo, $tipo, , $si]) { ?>
                                <td<?= $si ?>>{{ linea.<?= $campo ?> }}<div class="celda-secundaria">{{ nombreConcepto(linea.<?= $campo ?>, '<?= $tipo ?>') }}</div></td>
<?php } ?>
                                <template v-if="objColumnas.presupuesto">
<?php foreach (['cuenta', 'clasificadora', 'fuente'] as $campo) { ?>
                                <td>{{ linea.<?= $campo ?>.code }}<div class="celda-secundaria">{{ linea.<?= $campo ?>.name }}</div></td>
<?php } ?>
                                <td>{{ nombreSeccion(linea.seccion) }}</td>
                                </template>
                                <td class="text-center">{{ objDestinos[linea.destino] ?? 'Otros' }}</td>
                                <td class="text-right">{{ linea.porcentaje }}%</td>
<?php if ($editable) { ?>
                                <td class="text-center text-nowrap">
                                    <button type="button" class="btn btn-primary btn-sm me-1" @click="corregir(index)">Corregir</button>
                                    <button type="button" class="btn btn-danger btn-sm" @click="arrLineas.splice(index, 1)">Eliminar</button>
                                </td>
<?php } ?>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td :colspan="columnasAntesDelTotal" class="text-right">Total:</td>
                                <td class="text-right" :class="{ 'text-danger': totalPorcentaje !== 100 }">{{ totalPorcentaje }}%</td>
<?php if ($editable) { ?>
                                <td></td>
<?php } ?>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
