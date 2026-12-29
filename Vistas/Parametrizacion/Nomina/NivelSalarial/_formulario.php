<?php
/**
 * El formulario de Crear y de Ver: el nombre y un salario por año. Quien no puede
 * editar lo ve sin campos. Datos y métodos:
 * assets/js/Parametrizacion/Nomina/nivel_salarial.js y
 * assets/js/Parametrizacion/parametro_comun.js.
 *
 * @var array{editable: bool} $data
 */
$editable = $data['editable'];
$errorDe = static fn (string $campo): string => '<span v-if="objErrores.'.$campo.'" class="text-danger">{{ objErrores.'.$campo.' }}</span>';
?>
<?php if ($editable) { ?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>El nivel</h2></header>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="nombre">Nombre<span class="text-danger">*</span></label>
                        <input type="text" id="nombre" maxlength="100" autocomplete="off" v-model="objForm.nombre" @input="limpiarError('nombre')">
                        <?= $errorDe('nombre') ?>

                    </div>
                </div>
            </section>
<?php } ?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Salario mensual por año</h2>
<?php if ($editable) { ?>
                    <button type="button" class="btn btn-sm btn-white" @click="agregarAnio()">Agregar año</button>
<?php } ?>
                </header>
                <div class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Año</th>
                                <th>Salario</th>
                                <th style="width: 1%">Opciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, indice) in objForm.valores" :key="indice">
<?php if ($editable) { ?>
                                <td><div class="form-control"><input type="text" class="text-center" inputmode="numeric" maxlength="4" autocomplete="off" :aria-label="'Año de la fila ' + (indice + 1)" :value="linea.vigencia" @input="escribirAnio($event, linea)"></div></td>
                                <td><div class="form-control"><input type="text" class="text-right" inputmode="decimal" autocomplete="off" :aria-label="'Salario de ' + (linea.vigencia || 'la fila ' + (indice + 1))" :value="linea.valor" @input="escribirSalario($event, linea)"></div></td>
<?php } else { ?>
                                <td class="text-center">{{ linea.vigencia }}</td>
                                <td class="text-right text-nowrap">{{ linea.valor }}</td>
<?php } ?>
                                <td>
                                    <div class="d-flex justify-center gap-2">
                                        <norma-consulta :norma="objOpciones.normas?.nivel_salarial" :vigencia="linea.vigencia"></norma-consulta>
<?php if ($editable) { ?>
                                        <button v-if="objForm.valores.length > 1" type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar el salario de ' + linea.vigencia" @click="quitarAnio(indice)">Quitar</button>
<?php } ?>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
<?php if ($editable) { ?>
                <?= $errorDe('valores') ?>

                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" :disabled="isLoading || (intId > 0 && !hayCambios)" @click="save()">{{ intId > 0 ? 'Guardar cambios' : 'Guardar' }}</button>
                </div>
<?php } ?>
            </section>
