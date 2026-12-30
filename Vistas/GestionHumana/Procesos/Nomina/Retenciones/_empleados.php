<?php
/**
 * Los empleados de Crear y de Ver, y la ventana con la cuenta de cada uno. Quien
 * no puede editar los ve sin campos. Datos y métodos:
 * assets/js/GestionHumana/Procesos/Nomina/retencion.js.
 *
 * @var array{editable: bool} $data
 */
$editable = $data['editable'];
?>
    <div v-if="objFila" class="modal" style="display: flex;" role="dialog" aria-modal="true" aria-labelledby="titulo-cuenta" @click.self="cerrarCuenta()" @keydown.esc="cerrarCuenta()">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="titulo-cuenta">{{ objFila.nombre }} - {{ objFila.documento }}</h5>
                    <button ref="cerrarCuenta" type="button" class="btn btn-close" aria-label="Cerrar" @click="cerrarCuenta()"><div></div><div></div></button>
                </div>
                <div class="modal-body">
<?php if ($editable) { ?>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <div class="d-flex justify-between align-items-start">
                                <span class="form-label">Procedimiento</span>
                                <norma-consulta :norma="objNormas.retencion_procedimiento"></norma-consulta>
                            </div>
                            <div class="segmentado" role="group" aria-label="Procedimiento">
                                <button v-for="numero in [1, 2]" :key="numero" type="button" :class="{ 'segmentado--activo': objFila.procedimiento === numero }" :aria-pressed="String(objFila.procedimiento === numero)" :disabled="isCalculando" @click="cambiar('procedimiento', numero)">{{ numero }}</button>
                            </div>
                        </div>
                        <div class="form-control">
                            <div class="d-flex justify-between align-items-start">
                                <span class="form-label">Tiene dependientes</span>
                                <norma-consulta :norma="objNormas.retencion_deducciones"></norma-consulta>
                            </div>
                            <div class="segmentado" role="group" aria-label="Tiene dependientes">
                                <button v-for="(texto, valor) in { S: 'Sí', N: 'No' }" :key="valor" type="button" :class="{ 'segmentado--activo': objFila.dependiente === valor }" :aria-pressed="String(objFila.dependiente === valor)" :disabled="isCalculando" @click="cambiar('dependiente', valor)">{{ texto }}</button>
                            </div>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="vivienda">Intereses de vivienda, al mes</label>
                            <input type="text" inputmode="decimal" id="vivienda" class="text-right" autocomplete="off" :value="objFila.vivienda_texto" @input="objFila.vivienda_texto = enMiles($event)" @change="cambiar('vivienda', parseNumber(objFila.vivienda_texto))">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="medicina">Medicina prepagada, al mes</label>
                            <input type="text" inputmode="decimal" id="medicina" class="text-right" autocomplete="off" :value="objFila.medicina_texto" @input="objFila.medicina_texto = enMiles($event)" @change="cambiar('medicina', parseNumber(objFila.medicina_texto))">
                        </div>
                    </div>
<?php } ?>
                    <p v-if="objFila.aviso" class="nota-ayuda nota-ayuda--alerta" role="status">{{ objFila.aviso }}</p>
                    <p v-if="!objFila.pasos.length" class="panel-formulario__vacio">Se guardó antes de que el sistema conservara la cuenta.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center"><th>Concepto</th><th>Valor</th><th style="width: 1%">Norma</th></tr>
                            </thead>
                            <tbody>
                                <tr v-for="(paso, indice) in objFila.pasos" :key="indice" :class="{ 'fw-bold': paso.resultado }">
                                    <td>{{ paso.texto }}<div v-if="paso.detalle" class="celda-secundaria">{{ paso.detalle }}</div></td>
                                    <td class="text-right text-nowrap">{{ paso.tipo === 'porcentaje' ? paso.valor + ' %' : pesos(paso.valor) }}</td>
                                    <td class="text-center"><norma-consulta v-if="paso.norma" :norma="objNormas[paso.norma]"></norma-consulta></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-if="arrFilas.length" class="resumen-busqueda">
        <span aria-live="polite">{{ arrFilas.length }} {{ arrFilas.length === 1 ? 'empleado' : 'empleados' }} · {{ intConRetencion }} con retención</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Empleado</th>
                    <th>Base de retención</th>
                    <th>Retención calculada</th>
                    <th style="width: 12rem">Retención</th>
                    <th>Se descuenta de</th>
                    <th style="width: 1%">Cuenta</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="isLoading"><td colspan="6" class="text-center">Calculando...</td></tr>
                <tr v-else-if="!arrFilas.length"><td colspan="6" class="text-center">{{ strVacio }}</td></tr>
                <template v-else>
                    <tr v-for="fila in arrFilas" :key="fila.documento" @dblclick="abrirCuenta(fila)">
                        <td>{{ fila.nombre }}<div class="celda-secundaria">{{ fila.documento }}</div></td>
                        <td class="text-right text-nowrap">{{ fila.base === null ? '' : pesos(fila.base) }}</td>
                        <td class="text-right text-nowrap">{{ fila.calculada === null ? '' : pesos(fila.calculada) }}<div v-if="isManual(fila)" class="celda-secundaria">Se escribió otro valor</div><div v-if="fila.aviso" class="celda-secundaria">Tiene un aviso en la cuenta</div></td>
<?php if ($editable) { ?>
                        <td><div class="form-control"><input type="text" inputmode="decimal" class="text-right" autocomplete="off" :aria-label="'Retención de ' + fila.nombre" :value="fila.retencion_texto" @input="fila.retencion_texto = enMiles($event)" @dblclick.stop></div></td>
                        <td>
                            <div class="form-control">
                                <select :aria-label="'De qué pago se le descuenta a ' + fila.nombre" v-model="fila.tipo_pago" @dblclick.stop>
                                    <option v-for="variable in fila.variables" :key="variable.codigo" :value="variable.codigo">{{ variable.codigo }} - {{ variable.nombre }}</option>
                                </select>
                            </div>
                        </td>
<?php } else { ?>
                        <td class="text-right text-nowrap">{{ fila.retencion_texto }}</td>
                        <td>{{ fila.tipo_pago }} - {{ fila.nombre_pago }}</td>
<?php } ?>
                        <td class="text-center"><button type="button" class="btn btn-sm btn-primary" :aria-label="'Ver la cuenta de ' + fila.nombre" @click="abrirCuenta(fila)">Ver</button></td>
                    </tr>
                </template>
            </tbody>
            <tfoot v-if="arrFilas.length && !isLoading" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold bg-gray">
                    <td colspan="2" class="text-right">Totales:</td>
                    <td class="text-right text-nowrap">{{ floatCalculada === null ? '' : pesos(floatCalculada) }}</td>
                    <td class="text-right text-nowrap">{{ pesos(floatTotal) }}</td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>
    </div>
