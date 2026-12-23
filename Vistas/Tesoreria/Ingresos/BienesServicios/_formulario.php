<?php
/**
 * El formulario de Crear y Editar en pasos, con el resumen de lo que falta
 * para guardar, y las fuentes debajo. En consulta solo queda el resumen, con todos
 * los datos. Datos y métodos: assets/js/Tesoreria/Ingresos/ingresos_ventas.js.
 */
$editable = $data['editable'];
$cuentaObligatoria = '';
?>
            <div class="paneles-formulario<?= $editable ? '' : ' paneles-formulario--uno' ?>">
<?php if ($editable) { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del ingreso</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Identificación</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="nombre">Nombre del ingreso<span class="text-danger">*</span></label>
                            <input type="text" id="nombre" v-model="objForm.nombre" maxlength="200">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="precio">Precio de venta</label>
                            <input type="text" id="precio" class="text-right" inputmode="decimal" :value="objForm.precio" @input="objForm.precio = enMiles($event)">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="iva">IVA</label>
                            <select id="iva" v-model="objForm.iva">
                                <option value="">Sin IVA</option>
                                <option v-if="objForm.iva && !arrIvas.some((iva) => iva.code === objForm.iva)" :value="objForm.iva">{{ objForm.iva }} - (ya no existe)</option>
                                <option v-for="iva in arrIvas" :key="iva.code" :value="iva.code">{{ iva.code }} - {{ iva.name }}</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <span class="form-label">¿Contabiliza la liquidación?<span class="text-danger">*</span></span>
                            <div class="segmentado" role="group" aria-label="¿Contabiliza la liquidación?">
                                <button v-for="(texto, valor) in { S: 'Sí', N: 'No' }" :key="valor" type="button" :class="{ 'segmentado--activo': objForm.contabilizar === valor }" :aria-pressed="String(objForm.contabilizar === valor)" @click="objForm.contabilizar = valor">{{ texto }}</button>
                            </div>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Contabilidad y presupuesto</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="concepto">Concepto contable<span class="text-danger">*</span></label>
                            <select id="concepto" v-model="objLinea.concepto">
                                <option value="">Seleccione</option>
                                <option v-if="objLinea.concepto && !arrConceptos.some((concepto) => concepto.code === objLinea.concepto)" :value="objLinea.concepto">{{ objLinea.concepto }} - (no es un concepto de ingresos)</option>
                                <option v-for="concepto in arrConceptos" :key="concepto.code" :value="concepto.code">{{ concepto.code }} - {{ concepto.name }}</option>
                            </select>
                        </div>
<?php require dirname(__DIR__).'/_rubro.php'; ?>
                    </div>
                </section>
<?php } ?>

                <div class="pantalla-paneles">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2><?= $editable ? 'Resumen' : 'Datos del ingreso' ?></h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Nombre</dt><dd>{{ objForm.nombre || '—' }}</dd></div>
                        <div><dt>Código</dt><dd>{{ strCodigo || strSiguiente }}</dd></div>
                        <div><dt>Precio de venta</dt><dd>${{ objForm.precio || '0' }}</dd></div>
                        <div><dt>IVA</dt><dd>{{ nombreIva || 'Sin IVA' }}</dd></div>
                        <div><dt>Contabiliza la liquidación</dt><dd>{{ objForm.contabilizar === 'S' ? 'Sí' : 'No' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Concepto contable</dt><dd>{{ nombreConcepto || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Cuenta presupuestal</dt><dd>{{ conNombre(objLinea.cuenta) || '—' }}</dd></div>
                        <div v-if="objLinea.clasificador" class="datos-rubro__completo"><dt>{{ objClasificadores[objLinea.clasificador] }}</dt><dd>{{ conNombre(objLinea.clasificadora) || '—' }}</dd></div>
                    </dl>
<?php if ($editable) { ?>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
<?php } ?>
                    <p v-if="avisos.length"><span v-for="aviso in avisos" :key="aviso" class="badge badge-warning me-1">{{ aviso }}</span></p>
<?php if ($editable) { ?>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">{{ strCodigo ? 'Guardar cambios' : 'Guardar ingreso' }}</button>
<?php } ?>
                </section>
                <conceptos-contables :conceptos="conceptosElegidos" :tipos="['C']" :programacion="objProgramacion" :consultar="consultarConcepto" @actualizar="recargarConceptos()"></conceptos-contables>
                </div>
            </div>
<?php require dirname(__DIR__).'/_fuentes.php'; ?>
