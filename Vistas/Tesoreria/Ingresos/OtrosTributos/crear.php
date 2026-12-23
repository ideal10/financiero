<?php
/**
 * Recaudo Impuestos > Crear: todo en una página, con los detalles contables
 * escritos en la misma tabla. Datos y métodos:
 * assets/js/Tesoreria/Ingresos/ingresos_otros_tributos.js.
 */
headerAdmin($data);
?>
    <template v-if="isCargado">
<?php require dirname(__DIR__).'/_buscador.php'; ?>
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Los campos con (*) son obligatorios. El ingreso tomará el código {{ strSiguiente }}. Los porcentajes deben sumar 100% para poder recaudarlo.</p>
            <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del ingreso</h2></header>
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="nombre">Nombre del ingreso<span class="text-danger">*</span></label>
                            <input type="text" id="nombre" v-model="objCabecera.nombre" maxlength="200">
                        </div>
                        <div class="form-control campo-md">
                            <label class="form-label" for="precio">Precio de venta</label>
                            <input type="text" id="precio" class="text-right" inputmode="decimal" :value="objCabecera.precio" @input="objCabecera.precio = enMiles($event)">
                        </div>
                        <div class="form-control campo-md">
                            <label class="form-label" for="tipoIngreso">Tipo de ingreso<span class="text-danger">*</span></label>
                            <select id="tipoIngreso" v-model="objCabecera.tipo_ingreso">
                                <option v-for="(nombre, codigo) in objTiposIngreso" :key="codigo" :value="codigo">{{ nombre }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-md">
                            <label class="form-label" for="destino">Destino<span class="text-danger">*</span></label>
                            <select id="destino" v-model="objCabecera.destino">
                                <option v-for="(nombre, codigo) in objDestinos" :key="codigo" :value="codigo">{{ nombreDestino(codigo) }}</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <div class="contrato-marcas">
                            <label class="contrato-marca" for="deTerceros"><span class="form-switch"><input type="checkbox" id="deTerceros" v-model="objCabecera.tercero" true-value="1" false-value="2"><span></span></span>Es de terceros</label>
                            <label v-if="objCabecera.tercero === '2'" class="contrato-marca" for="afecta"><span class="form-switch"><input type="checkbox" id="afecta" :checked="objCabecera.presupuesto === '2'" @change="cambiarPresupuesto($event)"><span></span></span>Afecta presupuesto</label>
                            <label class="contrato-marca" for="contabiliza"><span class="form-switch"><input type="checkbox" id="contabiliza" v-model="objCabecera.contabilizar" true-value="S" false-value="N"><span></span></span>Contabiliza la liquidación</label>
                        </div>
                    </div>
                </section>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Detalle contable <span class="panel-formulario__contador">{{ arrLineas.length }}</span></h2>
                        <button type="button" class="btn btn-primary" @click="agregarFila()">Agregar fila</button>
                    </header>
                    <div class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 34%">Concepto contable<span class="text-danger">*</span></th>
                                    <th v-if="isPresupuestal">Rubro de ingresos<span class="text-danger">*</span></th>
                                    <th v-else>Sección presupuestal</th>
                                    <th style="width: 8rem">Porcentaje<span class="text-danger">*</span></th>
                                    <th style="width: 1%"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in arrLineas" :key="index">
                                    <td>
                                        <div class="form-control">
                                            <select :aria-label="'Concepto contable de la fila ' + (index + 1)" v-model="linea.concepto">
                                                <option value="">Seleccione</option>
                                                <option v-for="concepto in arrConceptos" :key="concepto.code" :value="concepto.code">{{ concepto.code }} - {{ concepto.name }}</option>
                                            </select>
                                        </div>
                                    </td>
                                    <td v-if="isPresupuestal">
                                        <div class="selector-catalogo" :class="{ 'selector-catalogo--elegido': linea.cuenta.code }" role="button" tabindex="0" title="Clic para buscar el rubro" @click="buscarRubroFila(linea)" @keyup.enter="buscarRubroFila(linea)">
                                            <span v-if="linea.cuenta.code" class="selector-catalogo__valor"><strong>{{ linea.cuenta.code }}{{ linea.fuente.code ? '-' + linea.fuente.code : '' }}</strong>{{ linea.cuenta.name }}</span>
                                            <span v-else class="selector-catalogo__vacio">Clic para buscar el rubro</span>
                                            <span v-if="linea.cuenta.code" class="celda-secundaria">{{ [linea.fuente.name, nombreSeccion(linea.seccion)].filter(Boolean).join(' · ') }}</span>
                                        </div>
                                        <div v-if="linea.clasificador" class="selector-catalogo mt-1" :class="{ 'selector-catalogo--elegido': linea.clasificadora.code }" role="button" tabindex="0" title="Clic para buscar" @click="buscarClasificadoraFila(linea)" @keyup.enter="buscarClasificadoraFila(linea)">
                                            <span class="selector-catalogo__etiqueta">{{ objClasificadores[linea.clasificador] }}<span class="text-danger">*</span></span>
                                            <span v-if="linea.clasificadora.code" class="selector-catalogo__valor"><strong>{{ linea.clasificadora.code }}</strong>{{ linea.clasificadora.name }}</span>
                                            <span v-else class="selector-catalogo__vacio">Clic para buscar</span>
                                        </div>
                                    </td>
                                    <td v-else>
                                        <div class="form-control">
                                            <select :aria-label="'Sección presupuestal de la fila ' + (index + 1)" v-model="linea.seccion">
                                                <option value="">Ninguna</option>
                                                <option v-for="seccion in arrSecciones" :key="seccion.code" :value="seccion.code">{{ seccion.code }} - {{ seccion.name }}</option>
                                            </select>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="form-control">
                                            <input type="number" class="text-right" :aria-label="'Porcentaje de la fila ' + (index + 1)" v-model="linea.porcentaje" min="0" max="100" step="any" @keyup.enter="agregarFila()">
                                        </div>
                                    </td>
                                    <td class="text-center"><button type="button" class="btn btn-danger btn-sm" :disabled="arrLineas.length === 1" @click="arrLineas.splice(index, 1)">Quitar</button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div>
                        <div class="resumen-busqueda">
                            <span>Repartido: <strong>{{ totalPorcentaje }}%</strong></span>
                            <span v-if="totalPorcentaje === 100" class="badge badge-success">Completo</span>
                            <span v-else-if="totalPorcentaje > 100" class="badge badge-danger">Sobra {{ -porcentajeRestante }}%</span>
                            <span v-else class="badge badge-warning">Falta {{ porcentajeRestante }}%</span>
                        </div>
                        <span class="barra-avance"><span :style="{ width: Math.min(totalPorcentaje, 100) + '%' }"></span></span>
                    </div>
                    <footer class="panel-formulario__pie">
                        <span class="celda-secundaria" aria-live="polite">{{ strFaltan ? 'Falta: ' + strFaltan : 'Listo para guardar' }}</span>
                        <span>
                            <button v-if="isPresupuestal" type="button" class="btn btn-white me-1" title="Abre Creación de rubros en otra pestaña, sin perder lo que lleva aquí" @click="crearRubro()">Crear rubro</button>
                            <button type="button" class="btn btn-success" :disabled="isLoading" @click="save()">Guardar ingreso</button>
                        </span>
                    </footer>
                </section>

                <conceptos-contables :conceptos="conceptosElegidos" :tipos="['C']" :programacion="objProgramacion" :consultar="consultarConcepto" @actualizar="recargarConceptos()"></conceptos-contables>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
