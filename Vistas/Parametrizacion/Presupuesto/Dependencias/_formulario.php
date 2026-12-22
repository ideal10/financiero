<?php
/**
 * El formulario de Crear y de Ver, como los de Presupuesto: los datos en dos
 * pasos y, a la derecha, el resumen con lo que falta para guardar. El código
 * solo se escribe al crear. Sin permiso de editar queda solo el resumen.
 * Datos y métodos: assets/js/Parametrizacion/Presupuesto/dependencias.js.
 */
$editable = ! empty($data['botones']['guardar']['mostrar']);
$errorDe = fn (string $campo): string => '<span v-if="objErrores.'.$campo.'" class="text-danger">{{ objErrores.'.$campo.' }}</span>';
?>
            <div class="paneles-formulario<?= $editable ? '' : ' paneles-formulario--uno' ?>">
<?php if ($editable) { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la dependencia</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Identificación</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <label class="form-label" for="codigo">Código<span class="text-danger">*</span></label>
                            <input type="text" id="codigo" class="text-center" v-model.trim="objForm.codigo" maxlength="2" placeholder="Ej. 16" :disabled="intId > 0" @input="limpiarError('codigo')">
                            <?= $errorDe('codigo') ?>

                        </div>
                        <div class="form-control">
                            <label class="form-label" for="vigencia">Vigencia<span class="text-danger">*</span></label>
                            <input type="number" id="vigencia" class="text-center" v-model="objForm.vigencia" min="2000" max="2099" :disabled="arrMovimientos.length > 0" @input="limpiarError('vigencia')">
                            <?= $errorDe('vigencia') ?>

                        </div>
                        <div class="form-control">
                            <span class="form-label">Estado<span class="text-danger">*</span></span>
                            <div class="segmentado" role="radiogroup" aria-label="Estado">
                                <button v-for="(nombre, codigo) in objEstados" :key="codigo" type="button" role="radio" :aria-checked="objForm.estado === codigo"
                                    :class="{ 'segmentado--activo': objForm.estado === codigo }" @click="objForm.estado = codigo">{{ nombre }}</button>
                            </div>
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label d-flex" for="nombre">Nombre<span class="text-danger">*</span>
                                <span class="formulario-contador">{{ objForm.nombre.length }} / 50</span>
                            </label>
                            <input type="text" id="nombre" v-model="objForm.nombre" maxlength="50" placeholder="Se guarda en mayúsculas" @input="limpiarError('nombre')">
                            <?= $errorDe('nombre') ?>

                        </div>
                    </div>
                    <p class="panel-formulario__paso"><span>2</span>Sección y entidad</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="seccion">Sección presupuestal<span class="text-danger">*</span></label>
                            <select id="seccion" v-model="objForm.seccion" @change="limpiarError('seccion')">
                                <option value="">Seleccione</option>
                                <option v-for="seccion in objListas.secciones" :key="seccion.codigo" :value="seccion.codigo">{{ seccion.codigo }} - {{ seccion.nombre }}</option>
                            </select>
                            <?= $errorDe('seccion') ?>

                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="entidad">Entidad AESGPRI</label>
                            <select id="entidad" v-model="objForm.entidad" @change="limpiarError('entidad')">
                                <option value="">Ninguna</option>
                                <option v-for="entidad in objListas.entidades" :key="entidad.codigo" :value="entidad.codigo">{{ entidad.codigo }} - {{ entidad.nombre }}</option>
                            </select>
                            <?= $errorDe('entidad') ?>

                        </div>
                    </div>
                </section>
<?php } ?>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado">
                        <h2>Resumen</h2>
                        <span class="badge" :class="objForm.estado === 'S' ? 'badge-success' : 'badge-danger'">{{ objEstados[objForm.estado] }}</span>
                    </header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div><dt>Código</dt><dd>{{ objForm.codigo || '—' }}</dd></div>
                        <div><dt>Vigencia</dt><dd>{{ objForm.vigencia || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Nombre</dt><dd>{{ objForm.nombre.toUpperCase() || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Sección presupuestal</dt><dd>{{ nombreDe(objListas.secciones, objForm.seccion) }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Entidad AESGPRI</dt><dd>{{ nombreDe(objListas.entidades, objForm.entidad) }}</dd></div>
                        <div v-if="intId > 0" class="datos-rubro__completo"><dt>Movimientos en {{ objGuardado.vigencia }}</dt><dd>{{ arrMovimientos.join(', ') || 'Ninguno' }}</dd></div>
                    </dl>
<?php if ($editable) { ?>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">{{ intId > 0 ? 'Guardar cambios' : 'Guardar dependencia' }}</button>
<?php } ?>
                </section>
            </div>
