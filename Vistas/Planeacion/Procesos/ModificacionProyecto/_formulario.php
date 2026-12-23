<?php
/**
 * El formulario de Crear y de Ver: el acto y sus rubros; a la derecha, lo que
 * va registrado y lo que falta. Datos y métodos:
 * assets/js/Planeacion/Procesos/modificacion_proyecto.js.
 *
 * @var array<string, mixed> $data  editable; tipo_pagina: 1 en Crear; en Ver, actos
 */
use Modules\Presupuesto\Modificaciones\TipoModificacion;

$editable = $data['editable'];
$esNueva = (int) $data['tipo_pagina'] === 1;
$ayudas = [1 => 'Suma recursos a los proyectos', 2 => 'Quita recursos, hasta el saldo de cada rubro', 3 => 'Pasa recursos de unos rubros (contracrédito) a otros (crédito)'];
?>
                <div class="paneles-formulario">
                    <div class="pantalla-paneles">
<?php if ($esNueva) { ?>
                        <section class="panel-formulario">
                            <header class="panel-formulario__encabezado"><h2>Acto que la autoriza</h2></header>
                            <p class="panel-formulario__paso"><span>1</span>Qué modificación es</p>
                            <div class="opciones-tarjeta" role="radiogroup" aria-label="Tipo de modificación">
<?php foreach (TipoModificacion::cases() as $tipo) { ?>
                                <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': intTipo === <?= $tipo->value ?> }" :aria-checked="intTipo === <?= $tipo->value ?>" :disabled="isLoading" @click="elegirTipo(<?= $tipo->value ?>)">
                                    <strong><?= $tipo->nombre() ?></strong>
                                    <span><?= $ayudas[$tipo->value] ?></span>
                                </button>
<?php } ?>
                            </div>
                            <p class="panel-formulario__paso"><span>2</span>Con qué acto administrativo</p>
                            <div class="panel-formulario__rejilla">
                                <div class="form-control campo-ancho">
                                    <label class="form-label" for="acto">Acto administrativo<span class="text-danger">*</span></label>
                                    <select id="acto" :value="intConsecutivo || ''" :disabled="!intTipo || isLoading" @change="elegirActo($event)">
                                        <option value="">{{ intTipo ? 'Seleccione' : 'Elija primero la modificación' }}</option>
                                        <option v-for="acto in arrActos" :key="acto.id" :value="acto.id">{{ acto.nombre }} ({{ acto.vigencia }}) · {{ dinero(acto.valor) }}</option>
                                    </select>
                                    <span v-if="intTipo && !isLoading && !arrActos.length" class="text-danger">No hay actos activos con valor de {{ strNombreTipo.toLowerCase() }}. Registre primero el acto administrativo.</span>
                                </div>
                            </div>
                        </section>
<?php } ?>
                        <section v-if="objActo" class="panel-formulario">
                            <header class="panel-formulario__encabezado">
                                <h2>Rubros</h2>
                                <span class="panel-formulario__contador">{{ arrLineas.length }}</span>
                            </header>
<?php if ($editable) { ?>
                            <p class="panel-formulario__paso"><span><?= $esNueva ? 3 : 1 ?></span>Agregue los rubros y escriba su valor</p>
                            <div class="d-flex gap-1">
                                <template v-if="intTipo === 3">
                                    <button type="button" class="btn btn-primary" @click="abrirRubros('R')">Agregar contracréditos</button>
                                    <button type="button" class="btn btn-primary" @click="abrirRubros('C')">Agregar créditos</button>
                                </template>
                                <button v-else type="button" class="btn btn-primary" @click="abrirRubros('G')">Agregar rubros</button>
                            </div>
<?php } ?>
                            <p v-if="!arrLineas.length" class="panel-formulario__vacio">Aún no hay rubros.</p>
                            <div v-else class="overflow-auto">
                                <table class="table fw-normal">
                                    <thead>
                                        <tr class="text-center">
                                            <th>Proyecto</th>
                                            <th>Indicador y meta</th>
                                            <th>Fuente</th>
<?php if ($editable) { ?>
                                            <th v-if="intTipo !== 1" style="width: 1%">Saldo</th>
<?php } ?>
                                            <th v-if="intTipo === 3" style="width: 1%">Lado</th>
                                            <th style="width: <?= $editable ? '11rem' : '1%' ?>">Valor</th>
<?php if ($editable) { ?>
                                            <th style="width: 1%"></th>
<?php } ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(linea, n) in arrLineas" :key="llave(linea)">
                                            <td>{{ linea.bpin }}<div class="celda-secundaria">{{ linea.nombre_proyecto }}</div></td>
                                            <td>{{ linea.indicador }}<template v-if="linea.meta"> · Meta {{ linea.meta }}</template><div class="celda-secundaria">{{ linea.nombre_indicador }}</div></td>
                                            <td>{{ linea.fuente }} · {{ linea.medio_pago }}<div class="celda-secundaria">{{ linea.nombre_fuente }}</div></td>
<?php if ($editable) { ?>
                                            <td v-if="intTipo !== 1" class="text-right text-nowrap">{{ linea.saldo === null ? '—' : dinero(linea.saldo) }}</td>
<?php } ?>
                                            <td v-if="intTipo === 3"><span class="badge" :class="linea.tipo === 'C' ? 'badge-success' : 'badge-warning'">{{ linea.tipo === 'C' ? 'Crédito' : 'Contracrédito' }}</span></td>
<?php if ($editable) { ?>
                                            <td>
                                                <div class="form-control"><input type="text" inputmode="decimal" class="text-right" placeholder="0" :value="linea.valor" :aria-label="'Valor del rubro ' + linea.indicador" @input="escribirValor(linea, $event)"></div>
                                                <span v-if="excede(linea)" class="text-danger">Supera el saldo.</span>
                                                <span v-for="mensaje in errores['detalle.' + n]" :key="mensaje" class="text-danger">{{ mensaje }}</span>
                                            </td>
                                            <td><app-button btn="eliminar" size="sm" title="Quitar el rubro" aria-label="Quitar el rubro" @click="quitarLinea(linea)"></app-button></td>
<?php } else { ?>
                                            <td class="text-right text-nowrap">${{ linea.valor }}</td>
<?php } ?>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    <section class="panel-formulario rp-basico__resumen">
                        <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div class="datos-rubro__completo"><dt>Acto administrativo</dt><dd><?php if ($data['actos'] ?? false) { ?><a :href="urlActo" title="Abrir el acto">{{ objActo.nombre }}</a><?php } else { ?>{{ objActo?.nombre || '—' }}<?php } ?></dd></div>
                            <div class="datos-rubro__completo"><dt>Autorizado</dt><dd><strong>{{ dinero(objActo?.valor ?? 0) }}</strong></dd></div>
                            <template v-for="lado in lados" :key="lado.nombre">
                                <div><dt>{{ lado.nombre }}</dt><dd>{{ dinero(lado.total) }}</dd></div>
                                <div><dt>{{ lado.falta < 0 ? 'Sobra' : 'Falta' }}{{ intTipo === 3 ? ' en ' + lado.nombre.toLowerCase() : '' }}</dt><dd :class="{ 'text-danger': lado.falta < 0 }">{{ dinero(Math.abs(lado.falta)) }}</dd></div>
                            </template>
                            <div v-if="otras.length" class="datos-rubro__completo"><dt>El acto también autoriza</dt><dd><template v-for="(otra, i) in otras" :key="otra.url">{{ i ? ' · ' : '' }}<a :href="otra.url">{{ otra.nombre }}</a></template></dd></div>
                        </dl>
<?php if ($editable) { ?>
                        <p v-if="seQuitanTodos" class="nota-ayuda nota-ayuda--alerta">Al guardar se borran todos los rubros de esta modificación.</p>
                        <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                            <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                                <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                            </li>
                        </ul>
                        <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">Guardar</button>
                        <button v-if="isExacta" type="button" class="btn btn-success rp-basico__guardar" :disabled="isLoading" @click="finalizar()">Guardar y finalizar el acto</button>
<?php } ?>
                    </section>
                </div>
