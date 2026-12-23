<?php
/**
 * Presupuesto > Registro presupuestal > Nómina empleados: el CDP de nómina,
 * los datos de los RP y los funcionarios, a los que se les escoge la cuenta
 * bancaria. A la derecha, el resumen con lo que falta para guardar. Estilos:
 * "Pantallas en paneles" y "RP básico" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/RegistroPresupuestal/rp_nomina.js.
 */
headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data);
?>
    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ tituloModal }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close" aria-label="Cerrar"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div v-if="strModal == 'cdp'" class="form-control">
                        <input ref="buscar" type="search" aria-label="Buscar CDP de nómina" placeholder="Número, nómina, objeto o quién solicita" v-model="strBuscar">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'cdp'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">CDP</th>
                                    <th style="width: 1%;">Fecha</th>
                                    <th style="width: 1%;">Nómina</th>
                                    <th>Objeto</th>
                                    <th style="width: 1%;">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cdp in cdpsFiltrados" :key="cdp.number" class="cursor-pointer" title="Clic para escoger el CDP" @click="elegirCdp(cdp)">
                                    <td class="text-center">{{ cdp.number }}</td>
                                    <td class="text-center text-nowrap">{{ fechaDmy(cdp.date) }}</td>
                                    <td class="text-center">{{ cdp.payrollId }}</td>
                                    <td>{{ cdp.purpose }}<div class="celda-secundaria">Solicita: {{ cdp.requestedBy }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(cdp.balance) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else-if="strModal == 'rubros' && objFuncionario" class="table fw-normal">
                            <thead>
                                <tr>
                                    <th>Rubro</th>
                                    <th v-if="hayInversion">Proyecto e indicador</th>
                                    <th>Dependencia</th>
                                    <th>Fuente</th>
                                    <th class="text-right" style="width: 1%;">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in objFuncionario.lines" :key="index">
                                    <td><div class="fw-bold text-nowrap">{{ objRubros[linea.rubro].account }}</div><div class="celda-secundaria">{{ objRubros[linea.rubro].names.account }}</div></td>
                                    <td v-if="hayInversion">{{ objRubros[linea.rubro].project || 'No lleva' }}<div v-if="objRubros[linea.rubro].program" class="celda-secundaria">Indicador {{ objRubros[linea.rubro].program }}</div></td>
                                    <td>{{ objRubros[linea.rubro].budgetSection }}<div class="celda-secundaria">{{ objRubros[linea.rubro].names.budgetSection }}</div></td>
                                    <td>{{ objRubros[linea.rubro].source }}<div class="celda-secundaria">{{ objRubros[linea.rubro].names.source }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td :colspan="hayInversion ? 4 : 3" class="text-right">Total</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(objFuncionario.total) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                        <template v-if="strModal == 'cdp'">
                            <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                            <p v-else-if="!cdpsFiltrados.length" class="text-center fw-normal">No hay CDP de nómina de {{ strVigencia }} con saldo y esa búsqueda. Los de planilla (seguridad social y parafiscales) se registran por el RP básico.</p>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Se hace un RP por cada funcionario del CDP, con números seguidos que se asignan al guardar. Los valores salen del CDP y no se cambian aquí.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <?php /* Solo esta parte se desplaza: el título y la nota quedan a la vista. */ ?>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>RP de nómina</h2>
                        <span v-if="objCdp" class="panel-formulario__etiqueta" title="La vigencia del CDP">Vigencia {{ objCdp.fiscalYear }}</span>
                    </header>

                    <p class="panel-formulario__paso"><span>1</span>CDP que se registra</p>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objCdp }"
                            role="button" tabindex="0" @click="abrirCdps()" @keydown.enter.prevent="abrirCdps()" @keydown.space.prevent="abrirCdps()">
                            <span class="selector-catalogo__etiqueta">CDP de nómina<span class="text-danger">*</span></span>
                            <span v-if="objCdp" class="selector-catalogo__valor" :title="objCdp.purpose"><strong>CDP {{ objCdp.number }} de {{ objCdp.fiscalYear }}</strong>{{ objCdp.purpose }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar entre los CDP de nómina con saldo</span>
                        </div>
                    </div>
                    <dl v-if="objCdp" class="datos-rubro datos-rubro--fondo">
                        <div><dt>Fecha del CDP</dt><dd>{{ fechaDmy(objCdp.date) }}</dd></div>
                        <div><dt>Nómina</dt><dd>{{ objCdp.payrollId }}</dd></div>
                        <div><dt>Saldo del CDP</dt><dd>${{ $formatNumber(objCdp.balance) }}</dd></div>
                        <div><dt>Solicita</dt><dd>{{ objCdp.requestedBy }}</dd></div>
                    </dl>
                    <p v-if="objCdp && intYaRegistrados" class="nota-ayuda">{{ intYaRegistrados }} {{ intYaRegistrados == 1 ? 'tercero ya tiene' : 'terceros ya tienen' }} RP de este CDP: no se {{ intYaRegistrados == 1 ? 'incluye' : 'incluyen' }} otra vez.</p>

                    <p class="panel-formulario__paso"><span>2</span>Datos de los RP</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <label class="form-label" for="rp-fecha">Fecha<span class="text-danger">*</span></label>
                            <input id="rp-fecha" type="date" v-model="strFecha" :min="strFechaMinima || null" :max="strFechaMaxima || null">
                        </div>
                        <div class="form-control campo-doble">
                            <label class="form-label" for="rp-contrato">Contrato o liquidación<span class="text-danger">*</span></label>
                            <input id="rp-contrato" type="text" maxlength="10" v-model="strContrato" placeholder="LIQ- y el número de la nómina">
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="rp-objeto">Objeto<span class="text-danger">*</span></label>
                            <textarea id="rp-objeto" class="form-textarea" rows="3" maxlength="400" v-model="strObjeto" placeholder="Se copia del CDP y se puede cambiar"></textarea>
                            <span v-if="isObjetoCortado" class="celda-secundaria">El objeto del CDP pasa de los 400 caracteres del RP y se cortó: revise cómo termina.</span>
                        </div>
                    </div>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado">
                        <h2>Resumen</h2>
                        <span v-if="arrFuncionarios.length" class="panel-formulario__contador">{{ arrFuncionarios.length }} RP</span>
                    </header>
                    <div class="resumen-modificacion">
                        <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--completa': total > 0 && !hayFaltantes, 'resumen-modificacion__cifra--error': hayFaltantes }">
                            <span>Valor de los RP</span>
                            <strong>${{ $formatNumber(total) }}</strong>
                            <span v-if="objCdp">Queda en el CDP: ${{ $formatNumber(objCdp.balance - total) }}</span>
                            <span v-else>Es lo certificado a los funcionarios</span>
                        </div>
                    </div>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">Guardar RP</button>
                </section>
            </div>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Funcionarios</h2>
                    <span v-if="intSinCuenta" class="badge badge-warning">{{ intSinCuenta }} sin cuenta bancaria registrada</span>
                </header>
                <div v-if="!arrFuncionarios.length" class="panel-formulario__vacio">
                    <strong>{{ isLoading ? 'Cargando…' : objCdp ? 'El CDP no tiene funcionarios por registrar' : 'Escoja el CDP de nómina' }}</strong>
                    <span v-if="!isLoading && !objCdp">Aquí aparecen sus funcionarios, con el valor y la cuenta bancaria de cada uno.</span>
                </div>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr>
                                <th style="width: 1%;">N°</th>
                                <th>Funcionario</th>
                                <th>Cuenta bancaria</th>
                                <th style="width: 1%;">Rubros</th>
                                <th class="text-right">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(funcionario, index) in arrFuncionarios" :key="funcionario.document">
                                <td class="text-center">{{ index + 1 }}</td>
                                <td>
                                    {{ funcionario.name }}
                                    <div class="celda-secundaria">{{ funcionario.document }}</div>
                                    <div v-if="!funcionario.isThirdParty" class="celda-secundaria text-danger">No está creado como tercero</div>
                                </td>
                                <td>
                                    <div v-if="funcionario.bankAccounts.length" class="form-control">
                                        <select v-model="funcionario.bankAccount" :aria-label="'Cuenta bancaria de ' + funcionario.name">
                                            <option value="">Escoja la cuenta</option>
                                            <option v-for="cuenta in funcionario.bankAccounts" :key="cuenta.number" :value="cuenta.number">{{ cuenta.number }} {{ cuenta.bankName }}</option>
                                        </select>
                                    </div>
                                    <span v-else class="celda-secundaria">El tercero no tiene cuentas</span>
                                </td>
                                <td><button type="button" class="btn btn-primary btn-sm text-nowrap" @click="abrirRubros(funcionario)">Ver {{ funcionario.lines.length }}</button></td>
                                <td class="text-right text-nowrap">${{ $formatNumber(funcionario.total) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="4" class="text-right">Total</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(total) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section v-if="arrRubros.length" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Rubros del CDP</h2>
                    <span class="panel-formulario__contador">{{ arrRubros.length }}</span>
                </header>
                <div class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr>
                                <th>Rubro</th>
                                <th v-if="hayInversion">Proyecto e indicador</th>
                                <th>Dependencia</th>
                                <th>Fuente</th>
                                <th class="text-right">Saldo en el CDP</th>
                                <th class="text-right">Valor a registrar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="rubro in arrRubros" :key="rubro.clave">
                                <td><div class="fw-bold text-nowrap">{{ rubro.account }}</div><div class="celda-secundaria">{{ rubro.names.account }}</div></td>
                                <td v-if="hayInversion">{{ rubro.project || 'No lleva' }}<div class="celda-secundaria">{{ rubro.names.project }}</div><div v-if="rubro.program" class="celda-secundaria">Indicador {{ rubro.program }}</div></td>
                                <td>{{ rubro.budgetSection }}<div class="celda-secundaria">{{ rubro.names.budgetSection }}</div></td>
                                <td>{{ rubro.source }}<div class="celda-secundaria">{{ rubro.names.source }}</div></td>
                                <td class="text-right text-nowrap"><span :class="{ 'text-danger fw-bold': rubro.value > rubro.balance }">${{ $formatNumber(rubro.balance) }}</span></td>
                                <td class="text-right text-nowrap">${{ $formatNumber(rubro.value) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
<?php footerAdmin($data); ?>
