<?php
/**
 * El panel de las fuentes del ingreso (ingreso_comun.js).
 *
 * @var bool $editable  si se pueden agregar y quitar
 */
?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Fuentes <span class="panel-formulario__contador">{{ arrFuentes.length }}</span></h2>
<?php if ($editable) { ?>
                    <button type="button" class="btn btn-primary" @click="abrirRubros('lista')">Agregar fuente</button>
<?php } ?>
                </header>
                <p v-if="!arrFuentes.length" class="panel-formulario__vacio">El ingreso no tiene fuentes.</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th class="text-nowrap" style="width: 1%">Código</th>
                                <th>Nombre</th>
<?php if ($editable) { ?>
                                <th style="width: 1%"></th>
<?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(fuente, index) in arrFuentes" :key="fuente.code">
                                <td class="text-nowrap">{{ fuente.code }}</td>
                                <td>{{ fuente.name || 'La fuente ya no existe' }}</td>
<?php if ($editable) { ?>
                                <td class="text-center"><button type="button" class="btn btn-danger btn-sm" @click="arrFuentes.splice(index, 1)">Eliminar</button></td>
<?php } ?>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
