<?php
/**
 * El formulario de Crear y de Ver: la fecha y el proyecto del banco, sus datos
 * (que se cambian en el banco) y los recursos que se inscriben; a la derecha,
 * el resumen. Datos y métodos:
 * assets/js/Planeacion/Procesos/inscripcion_proyecto.js y formulario_comun.js.
 */
$editable = $data['editable'];
$esNueva = $data['tipo_pagina'] == 1;
$errorDe = fn (string $campo): string => '<span v-for="(mensaje, i) in errores.'.$campo.'" :key="i" class="text-danger">{{ mensaje }}</span>';
?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la inscripción</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Fecha y proyecto</p>
                    <div class="panel-formulario__rejilla"<?= $editable ? '' : ' inert' ?>>
                        <div class="form-control">
                            <label class="form-label" for="fecha">Fecha de inscripción<span class="text-danger">*</span></label>
                            <input type="date" id="fecha" v-model="strFecha" :disabled="strEstado !== 'S'">
                            <?= $errorDe('fecha') ?>

                        </div>
<?php if ($esNueva) { ?>
                        <div class="campo-doble">
                            <div class="selector-catalogo" :class="{ 'selector-catalogo--elegido': objProyecto.bpin }" role="button" tabindex="0" @click="abrirCatalogo('banco_proyectos', 'isModalBancoProyectos')" @keyup.enter="abrirCatalogo('banco_proyectos', 'isModalBancoProyectos')">
                                <span class="selector-catalogo__etiqueta">Proyecto del banco<span class="text-danger">*</span></span>
                                <span v-if="objProyecto.bpin" class="selector-catalogo__valor" :title="objProyecto.objeto"><strong>{{ objProyecto.bpin }}</strong>{{ objProyecto.objeto }}</span>
                                <span v-else class="selector-catalogo__vacio">Clic para buscar por BPIN, sector o programa</span>
                            </div>
                            <?= $errorDe('bpin') ?>

                            <?= $errorDe('id') ?>

                        </div>
<?php } else { ?>
                        <div class="form-control campo-doble">
                            <span class="form-label">Código BPIN</span>
                            <strong><a :href="'<?= URL ?>/planeacion/procesos/banco-proyectos/ver/' + objProyecto.id" title="Abrir en el banco de proyectos">{{ objProyecto.bpin }}</a></strong>
                        </div>
<?php } ?>
                    </div>
                    <p class="panel-formulario__paso"><span>2</span>Datos del proyecto</p>
                    <div v-if="!objProyecto.bpin" class="panel-formulario__vacio"><span>Al elegir el proyecto se muestran aquí sus datos, tomados del banco.</span></div>
                    <template v-else>
                        <dl class="datos-rubro">
                            <div class="datos-rubro__completo"><dt>Nombre</dt><dd>{{ objProyecto.objeto }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Plan de desarrollo</dt><dd>{{ objProyecto.nombre_plan + ' (' + objProyecto.periodo + ')' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Líneas estratégicas</dt><dd>{{ objProyecto.lineas_nombre || '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Sector</dt><dd>{{ objProyecto.sector ? objProyecto.sector + ' - ' + (objProyecto.nombre_sector || 'sin nombre en la vigencia') : '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Programa</dt><dd>{{ objProyecto.programa ? objProyecto.programa + ' - ' + (objProyecto.nombre_programa || 'sin nombre en la vigencia') : '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Sección</dt><dd>{{ objProyecto.seccion ? objProyecto.seccion + ' - ' + (objProyecto.nombre_seccion || 'sin nombre en la vigencia') : '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Dependencia</dt><dd>{{ objProyecto.dependencia ? objProyecto.dependencia + ' - ' + (objProyecto.nombre_dependencia || 'sin nombre en la vigencia') : '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Responsable</dt><dd>{{ objProyecto.responsable || '—' }}</dd></div>
                            <div><dt>Estado del proyecto</dt><dd>{{ objProyecto.estado_proyecto || '—' }}</dd></div>
                            <div><dt>Registro</dt><dd>{{ objProyecto.fecha_registro || '—' }}</dd></div>
                            <div><dt>Actualización</dt><dd>{{ objProyecto.fecha_actualizacion || '—' }}</dd></div>
                        </dl>
                        <p v-if="!objProyecto.nombre_dependencia" class="nota-ayuda nota-ayuda--alerta">La dependencia {{ objProyecto.dependencia }} no existe en el año de registro del proyecto. Créela en Parametrización &gt; Presupuesto &gt; Dependencias o corrija el proyecto en el banco.</p>
                    </template>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Proyecto</dt><dd>{{ objProyecto.objeto || '—' }}</dd></div>
                        <div><dt>Vigencia</dt><dd>{{ (strFecha || '').split('-')[0] || '—' }}</dd></div>
                        <div><dt>Recursos</dt><dd>{{ (objProyecto.rubros || []).length }}</dd></div>
                        <div><dt>Valor del proyecto</dt><dd><strong>{{ dinero(objProyecto.valor_proyecto) }}</strong></dd></div>
<?php if (! $esNueva) { ?>
                        <div><dt>Valor inscrito</dt><dd><strong>{{ dinero(objProyecto.valor) }}</strong></dd></div>
<?php } ?>
                    </dl>
                    <p v-if="objProyecto.bpin && !(Number(objProyecto.valor_proyecto) > 0)" class="nota-ayuda nota-ayuda--alerta">El proyecto no tiene recursos asignados en el banco: se inscribiría con valor cero.</p>
<?php if (! $esNueva) { ?>
                    <p v-if="strEstado === 'S' && Math.abs(objProyecto.valor - objProyecto.valor_proyecto) >= 0.01" class="nota-ayuda">El proyecto cambió de valor después de inscribirse. Guarde para actualizar el valor inscrito.</p>
<?php } ?>
<?php if ($editable) { ?>
                    <ul v-if="strEstado === 'S'" class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button v-if="strEstado === 'S'" type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">{{ intConsecutivo > 0 ? 'Guardar cambios' : 'Guardar' }}</button>
<?php } ?>
                </section>
            </div>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <p class="panel-formulario__paso"><span>3</span>Recursos que se inscriben</p>
                    <span class="panel-formulario__contador">{{ (objProyecto.rubros || []).length }}</span>
                </header>
                <div class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Producto</th>
                                <th>Indicador</th>
                                <th>Meta</th>
                                <th>Fuente</th>
                                <th>Medio de pago</th>
                                <th>Actividades</th>
                                <th>Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data, index) in objProyecto.rubros" :key="index">
                                <td>{{ formatCodigo(data.codigo_producto, [2, 2, 3]) }}<div class="celda-secundaria">{{ data.nombre_producto }}</div></td>
                                <td>{{ formatCodigo(data.codigo_indicador, [2, 2, 3, 2]) }}<div class="celda-secundaria">{{ data.nombre_indicador }}</div></td>
                                <td>{{ data.codigo_meta }}<div class="celda-secundaria">{{ data.nombre_meta }}</div></td>
                                <td>{{ data.codigo }}<div class="celda-secundaria">{{ data.nombre }}</div></td>
                                <td class="text-center">{{ data.medio_pago }}</td>
                                <td>{{ data.actividades }}</td>
                                <td class="text-right text-nowrap">{{ dinero(data.valor) }}</td>
                            </tr>
                            <tr v-if="!(objProyecto.rubros || []).length">
                                <td colspan="7" class="text-center">{{ objProyecto.bpin ? 'El proyecto no tiene recursos en el banco.' : 'Elija el proyecto para ver sus recursos.' }}</td>
                            </tr>
                        </tbody>
                        <tfoot v-if="(objProyecto.rubros || []).length">
                            <tr>
                                <td colspan="6" class="text-right fw-bold">Total del proyecto</td>
                                <td class="text-right text-nowrap fw-bold">{{ dinero(objProyecto.valor_proyecto) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
