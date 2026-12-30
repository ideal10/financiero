<?php
/**
 * El formulario de Crear y de Ver: el tercero al que se le paga y las cuentas del
 * descuento. Quien no puede editar lo ve sin campos. Datos y métodos:
 * assets/js/Parametrizacion/Nomina/descuentos.js y
 * assets/js/Parametrizacion/parametro_comun.js.
 *
 * @var array{editable: bool} $data
 */
$editable = $data['editable'];
$errorDe = static fn (string $campo): string => '<span v-if="objErrores.'.$campo.'" class="text-danger">{{ objErrores.'.$campo.' }}</span>';
?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>El descuento</h2>
                    <norma-consulta :norma="objOpciones.normas?.descuentos"></norma-consulta>
                </header>
<?php if ($editable) { ?>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="nombre">Nombre<span class="text-danger">*</span></label>
                        <input type="text" id="nombre" maxlength="200" autocomplete="off" placeholder="Ej. LIBRANZA BANCO POPULAR" v-model="objForm.nombre" @input="limpiarError('nombre')">
                        <?= $errorDe('nombre') ?>

                    </div>
                    <div class="form-control">
                        <label class="form-label" for="clase">Clase<span class="text-danger">*</span></label>
                        <select id="clase" v-model="objForm.clase" @change="limpiarError('clase')">
                            <option value="" disabled>Escoja</option>
                            <option v-for="(nombre, clase) in CLASES" :key="clase" :value="clase">{{ nombre }}</option>
                        </select>
                        <span class="celda-secundaria">Una libranza no puede dejar al empleado con menos de la mitad de su neto.</span>
                        <?= $errorDe('clase') ?>

                    </div>
                    <div class="form-control campo-ancho">
                        <selector-tercero etiqueta="Tercero al que se le paga" requerido :bloqueado="strFijo !== ''" :documento="objForm.tercero.code" :nombre="objForm.tercero.name" :url="urlTerceros" @elegir="elegirTercero"></selector-tercero>
                        <span v-if="strFijo" class="celda-secundaria">{{ strFijo }}</span>
                        <?= $errorDe('beneficiario') ?>

                    </div>
                </div>
<?php } else { ?>
                <dl class="datos-rubro">
                    <div><dt>Clase</dt><dd>{{ CLASES[objForm.clase] || 'Sin definir' }}</dd></div>
                    <div class="datos-rubro__completo"><dt>Tercero al que se le paga</dt><dd>{{ objForm.tercero.code }} - {{ objForm.tercero.name || 'No está en Terceros' }}</dd></div>
                </dl>
<?php } ?>
            </section>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Cuentas contables</h2>
<?php if ($editable) { ?>
                    <button type="button" class="btn btn-sm btn-primary" @click="agregarCuenta()">Agregar cuenta</button>
<?php } ?>
                </header>
                <p v-if="intCreditos > 1" class="nota-ayuda">Hay {{ intCreditos }} cuentas crédito: la nómina usa la de fecha más antigua. Para que use otra, quite las anteriores.</p>
                <div class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th style="width: 15%">Desde</th>
                                <th>Cuenta</th>
                                <th style="width: <?= $editable ? '8rem' : '1%' ?>">Tipo</th>
<?php if ($editable) { ?>
                                <th style="width: 1%">Opciones</th>
<?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, indice) in objForm.cuentas" :key="indice">
<?php if ($editable) { ?>
                                <td><div class="form-control"><input type="date" :aria-label="'Fecha de la cuenta ' + (indice + 1)" v-model="linea.fecha" @change="limpiarError('cuentas')"></div></td>
                                <td>
                                    <div class="selector-catalogo" :class="{ 'selector-catalogo--elegido': linea.cuenta.code }" role="button" tabindex="0" @click="escogerCuenta(indice)" @keydown.enter.prevent="escogerCuenta(indice)" @keydown.space.prevent="escogerCuenta(indice)">
                                        <span v-if="linea.cuenta.code" class="selector-catalogo__valor" :title="linea.cuenta.code + ' ' + linea.cuenta.name"><strong>{{ linea.cuenta.code }}</strong>{{ linea.cuenta.name || 'No está en el plan de cuentas' }}</span>
                                        <span v-else class="selector-catalogo__vacio">Clic para buscar la cuenta contable</span>
                                    </div>
                                </td>
                                <td>
                                    <div class="form-control">
                                        <select :aria-label="'Tipo de la cuenta ' + (indice + 1)" v-model="linea.naturaleza" @change="limpiarError('cuentas')">
                                            <option value="C">Crédito</option>
                                            <option value="D">Débito</option>
                                        </select>
                                    </div>
                                </td>
                                <td class="text-center"><button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar la cuenta ' + (indice + 1)" @click="quitarCuenta(indice)">Quitar</button></td>
<?php } else { ?>
                                <td class="text-nowrap">{{ linea.fecha ? linea.fecha.split('-').reverse().join('/') : 'Sin fecha' }}</td>
                                <td>{{ linea.cuenta.code }}<div class="celda-secundaria">{{ linea.cuenta.name || 'No está en el plan de cuentas' }}</div></td>
                                <td class="text-center">{{ linea.naturaleza === 'C' ? 'Crédito' : 'Débito' }}</td>
<?php } ?>
                            </tr>
                            <tr v-if="objForm.cuentas.length === 0">
                                <td colspan="<?= $editable ? 4 : 3 ?>" class="text-center">Todavía no hay cuentas.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?= $errorDe('cuentas') ?>

            </section>
<?php if ($editable) { ?>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-primary" :disabled="isLoading || (intId > 0 && !hayCambios)" @click="save()">{{ intId > 0 ? 'Guardar cambios' : 'Guardar' }}</button>
            </div>
<?php } ?>
