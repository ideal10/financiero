<?php
/**
 * El formulario de Crear y Ver de una columna 2276. Datos y métodos:
 * assets/js/Informes/Contabilidad/exogena_tesoreria_columnas.js.
 */
?>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Datos</h2></header>
                        <div class="panel-formulario__rejilla">
                            <div class="form-control">
                                <label class="form-label" for="codigo">Código<span class="text-danger">*</span></label>
                                <input type="text" id="codigo" v-model.trim="objForm.codigo" maxlength="5" inputmode="numeric" autocomplete="off" :disabled="!isEditable">
                            </div>
                            <div class="form-control campo-doble">
                                <label class="form-label" for="nombre">Nombre<span class="text-danger">*</span></label>
                                <input type="text" id="nombre" v-model="objForm.nombre" maxlength="200" autocomplete="off" :disabled="!isEditable">
                            </div>
                            <div v-if="isEditable" class="form-control campo-ancho">
                                <label class="form-label" for="variable">Agregar variable de pago</label>
                                <select id="variable" v-model="strVariable" @change="agregar()">
                                    <option value="">Seleccione</option>
                                    <option v-for="variable in arrDisponibles" :key="variable.codigo" :value="variable.codigo">{{ variable.codigo }} - {{ variable.nombre }}</option>
                                </select>
                            </div>
                        </div>
                    </section>
                    <section v-if="isEditable" class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Para guardar</h2></header>
<?php require dirname(__DIR__, 2).'/Exogena/_resumen_guardar.php'; ?>
                    </section>
                </div>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Variables de pago</h2>
                        <span class="panel-formulario__contador">{{ arrElegidas.length }}</span>
                    </header>
                    <div v-if="arrElegidas.length" class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Código</th>
                                    <th>Nombre</th>
                                    <th v-if="isEditable" style="width: 1%">Quitar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="variable in arrElegidas" :key="variable.codigo">
                                    <td class="text-center text-nowrap">{{ variable.codigo }}</td>
                                    <td>{{ variable.nombre }}</td>
                                    <td v-if="isEditable" class="text-center">
                                        <button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar ' + variable.nombre" @click="quitar(variable.codigo)">Quitar</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-else class="panel-formulario__vacio">Esta columna no tiene variables de pago.</p>
                </section>
            </div>
        </div>
