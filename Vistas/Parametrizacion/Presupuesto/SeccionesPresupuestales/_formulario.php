<?php
/**
 * El formulario de Crear y de Ver, como los de Presupuesto: los datos en dos
 * pasos y, a la derecha, el resumen con lo que falta para guardar. El código
 * no se cambia si algo lo usa. Sin permiso de editar queda solo el resumen.
 * Datos y métodos: assets/js/Parametrizacion/Presupuesto/secciones_presupuestales.js.
 */
$editable = ! empty($data['botones']['guardar']['mostrar']);
$errorDe = fn (string $campo): string => '<span v-if="objErrores.'.$campo.'" class="text-danger">{{ objErrores.'.$campo.' }}</span>';
?>
            <div class="paneles-formulario<?= $editable ? '' : ' paneles-formulario--uno' ?>">
<?php if ($editable) { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la sección</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Identificación</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <label class="form-label" for="codigo">Código CUIPO<span class="text-danger">*</span></label>
                            <input type="text" id="codigo" class="text-center" v-model.trim="objForm.codigo" maxlength="2" placeholder="Ej. 16" :disabled="arrUsos.length > 0" @input="limpiarError('codigo')">
                            <?= $errorDe('codigo') ?>

                        </div>
                        <div class="form-control campo-doble">
                            <label class="form-label d-flex" for="nombre">Nombre<span class="text-danger">*</span>
                                <span class="formulario-contador">{{ objForm.nombre.length }} / 100</span>
                            </label>
                            <input type="text" id="nombre" v-model="objForm.nombre" maxlength="100" placeholder="Se guarda en mayúsculas y sin tildes" @input="limpiarError('nombre')">
                            <?= $errorDe('nombre') ?>

                        </div>
                    </div>
                    <p class="panel-formulario__paso"><span>2</span>Tipo de entidad y estado</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <span class="form-label">Tipo de entidad<span class="text-danger">*</span></span>
                            <div class="segmentado" role="radiogroup" aria-label="Tipo de entidad">
                                <button v-for="(nombre, codigo) in objTipos" :key="codigo" type="button" role="radio" :aria-checked="objForm.tipo === codigo"
                                    :class="{ 'segmentado--activo': objForm.tipo === codigo }" @click="objForm.tipo = codigo; limpiarError('tipo')">{{ nombre }}</button>
                            </div>
                            <?= $errorDe('tipo') ?>

                        </div>
                        <div class="form-control">
                            <span class="form-label">Estado<span class="text-danger">*</span></span>
                            <div class="segmentado" role="radiogroup" aria-label="Estado">
                                <button v-for="(nombre, codigo) in objEstados" :key="codigo" type="button" role="radio" :aria-checked="objForm.estado === codigo"
                                    :class="{ 'segmentado--activo': objForm.estado === codigo }" @click="objForm.estado = codigo">{{ nombre }}</button>
                            </div>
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
                        <div><dt>Código CUIPO</dt><dd>{{ objForm.codigo || '—' }}</dd></div>
                        <div><dt>Tipo de entidad</dt><dd>{{ objTipos[objForm.tipo] || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Nombre</dt><dd>{{ objForm.nombre.toUpperCase() || '—' }}</dd></div>
                        <div v-if="intId > 0" class="datos-rubro__completo"><dt>Se usa en</dt><dd>{{ arrUsos.join(', ') || 'Todavía no se usa' }}</dd></div>
                    </dl>
<?php if ($editable) { ?>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">{{ intId > 0 ? 'Guardar cambios' : 'Guardar sección' }}</button>
<?php } ?>
                </section>
            </div>
