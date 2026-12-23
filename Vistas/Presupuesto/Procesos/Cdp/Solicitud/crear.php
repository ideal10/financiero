<?php
/**
 * Presupuesto > Gestión CDP > CDP desde solicitud: el tipo de movimiento en
 * tarjetas; para crear, la solicitud, los datos del CDP y los rubros que se
 * certifican; para reversar, el CDP y lo que se le quita. A la derecha, el
 * resumen con lo que falta para guardar. Estilos: "Pantallas en paneles" y
 * "RP básico" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/Cdp/cdp_solicitud.js.
 */
headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data);
$puedeGuardar = !empty($data['botones']['guardar']['mostrar']);
?>
    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ strModal == 'solicitud' ? 'Solicitudes de CDP pendientes' : 'CDP de ' + vigenciaReversion + ' con saldo' }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input v-if="strModal == 'solicitud'" ref="buscarSolicitud" type="search" aria-label="Buscar la solicitud" placeholder="Número u objeto de la solicitud" v-model="strBuscarSolicitud">
                        <input v-else ref="buscarCdp" type="search" aria-label="Buscar el CDP" placeholder="Número u objeto del CDP" v-model="strBuscarModal" @keyup.enter="buscarCdps()" @search="buscarCdps()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'solicitud'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Solicitud</th>
                                    <th style="width: 1%;">Vigencia</th>
                                    <th class="text-nowrap" style="width: 1%;">Fecha solicitud</th>
                                    <th class="text-nowrap" style="width: 1%;">Vencimiento</th>
                                    <th>Área solicitante</th>
                                    <th>Objeto</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="solicitud in solicitudesFiltradas" :key="solicitud.id" class="cursor-pointer" title="Clic para escoger la solicitud" @click="elegirSolicitud(solicitud)">
                                    <td class="text-center">{{ solicitud.number }}</td>
                                    <td class="text-center">{{ solicitud.fiscalYear }}</td>
                                    <td class="text-center">{{ fechaDmy(solicitud.requestDate) }}</td>
                                    <td class="text-center">{{ fechaDmy(solicitud.expiryDate) }}</td>
                                    <td>{{ solicitud.areaName }}</td>
                                    <td>{{ solicitud.purpose }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 10%;">CDP</th>
                                    <th>Objeto</th>
                                    <th class="text-nowrap" style="width: 1%;">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cdp in arrCdps" :key="cdp.number" class="cursor-pointer" title="Clic para escoger el CDP" @click="elegirCdp(cdp)">
                                    <td class="text-center">{{ cdp.number }}</td>
                                    <td>{{ cdp.purpose }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(cdp.balance) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="strModal == 'solicitud' && !solicitudesFiltradas.length" class="text-center fw-normal">No hay solicitudes pendientes con esa búsqueda.</p>
                        <p v-else-if="strModal == 'cdp' && !arrCdps.length" class="text-center fw-normal">No hay CDP con saldo con esa búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">{{ ayudaMovimiento }}</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <?php /* Solo esta parte se desplaza: el título y la nota quedan a la vista. */ ?>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div class="opciones-tarjeta" role="radiogroup" aria-label="Tipo de movimiento">
                <button v-for="tipo in arrTiposMovimiento" :key="tipo.code" type="button" role="radio" class="opciones-tarjeta__opcion"
                    :class="{ 'opciones-tarjeta__opcion--activa': strTipoMovimiento == tipo.code }" :aria-checked="strTipoMovimiento == tipo.code" @click="strTipoMovimiento = tipo.code">
                    <strong>{{ descripciones[tipo.code]?.nombre ?? tipo.name }}</strong>
                    <span>{{ tipo.code }} · {{ descripciones[tipo.code]?.detalle ?? tipo.name }}</span>
                </button>
            </div>

            <!-- Crear (201) desde una solicitud -->
            <template v-if="esCreacion">
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Certificado de disponibilidad</h2>
                            <span class="panel-formulario__etiqueta" title="El año de la fecha del CDP">Vigencia {{ vigencia }}</span>
                        </header>

                        <p class="panel-formulario__paso"><span>1</span>Solicitud que se certifica</p>
                        <div class="panel-formulario__rejilla">
                            <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objSolicitud }"
                                role="button" tabindex="0" @click="abrirSolicitudes()" @keydown.enter.prevent="abrirSolicitudes()" @keydown.space.prevent="abrirSolicitudes()">
                                <span class="selector-catalogo__etiqueta">Solicitud de CDP<span class="text-danger">*</span></span>
                                <span v-if="objSolicitud" class="selector-catalogo__valor" :title="objSolicitud.purpose"><strong>Solicitud {{ objSolicitud.number }} de {{ objSolicitud.fiscalYear }}</strong>{{ objSolicitud.purpose }}</span>
                                <span v-else class="selector-catalogo__vacio">Clic para buscar entre las solicitudes pendientes</span>
                            </div>
                        </div>
                        <dl v-if="objSolicitud" class="datos-rubro datos-rubro--fondo">
                            <div><dt>Fecha de la solicitud</dt><dd>{{ fechaDmy(objSolicitud.requestDate) }}</dd></div>
                            <div><dt>Vencimiento</dt><dd>{{ fechaDmy(objSolicitud.expiryDate) }}</dd></div>
                            <div><dt>Área solicitante</dt><dd :title="objSolicitud.areaName">{{ objSolicitud.areaName || 'Sin área activa' }}</dd></div>
                        </dl>

                        <p class="panel-formulario__paso"><span>2</span>Datos del CDP</p>
                        <div class="panel-formulario__rejilla">
                            <div class="form-control">
                                <label class="form-label" for="cdp-fecha">Fecha del CDP<span class="text-danger">*</span></label>
                                <input id="cdp-fecha" type="date" v-model="strFecha" :min="objSolicitud ? objSolicitud.requestDate : null">
                            </div>
                            <div class="form-control campo-doble">
                                <label class="form-label" for="cdp-solicita">Solicita</label>
                                <input id="cdp-solicita" type="text" v-model="strSolicita" placeholder="Se copia del área solicitante y se puede cambiar">
                            </div>
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="cdp-objeto">Objeto<span class="text-danger">*</span></label>
                                <textarea id="cdp-objeto" class="form-textarea" rows="3" v-model="strObjeto" placeholder="Se copia de la solicitud y se puede cambiar"></textarea>
                            </div>
                        </div>
                    </section>

                    <section class="panel-formulario rp-basico__resumen">
                        <header class="panel-formulario__encabezado">
                            <h2>Resumen</h2>
                            <span v-if="arrLineas.length" class="panel-formulario__contador">{{ arrLineas.length }} {{ arrLineas.length == 1 ? 'rubro' : 'rubros' }}</span>
                        </header>
                        <div class="resumen-modificacion">
                            <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--completa': totalLineas > 0 }">
                                <span>Valor del CDP</span>
                                <strong>${{ $formatNumber(totalLineas) }}</strong>
                                <span>Es el valor de la solicitud</span>
                            </div>
                        </div>
                        <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                            <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                                <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                            </li>
                        </ul>
<?php if ($puedeGuardar) { ?>
                        <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">Guardar CDP</button>
<?php } ?>
                    </section>
                </div>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Rubros de la solicitud</h2>
                        <span v-if="arrLineas.length" class="panel-formulario__etiqueta">Se certifican tal como se solicitaron</span>
                    </header>
                    <div v-if="!arrLineas.length" class="panel-formulario__vacio">
                        <strong>{{ isLoading ? 'Cargando…' : objSolicitud ? 'La solicitud no tiene rubros' : 'Escoja la solicitud de CDP' }}</strong>
                        <span v-if="!isLoading && !objSolicitud">Aquí aparecen sus rubros, que se certifican sin cambios.</span>
                    </div>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal cdp-tabla">
                            <thead>
                                <tr>
                                    <th>Rubro</th>
                                    <th v-if="hayProgramatico">Programático</th>
                                    <th>Fuente</th>
                                    <th>Dependencia</th>
                                    <th>Vig. del gasto</th>
                                    <th class="text-center">Medio</th>
                                    <th>CPC</th>
                                    <th class="text-right">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in arrLineas" :key="index">
                                    <td>
                                        <div class="fw-bold text-nowrap">{{ linea.account }}</div>
                                        <div class="celda-secundaria">{{ linea.names.account }}</div>
                                        <div v-if="linea.project" class="celda-secundaria">Proyecto {{ linea.project }}<template v-if="linea.names.project"> - {{ linea.names.project }}</template></div>
                                    </td>
                                    <td v-if="hayProgramatico">
                                        <template v-if="linea.program">
                                            <div>Indicador {{ linea.program }}<template v-if="linea.names.program"> - {{ linea.names.program }}</template></div>
                                            <div class="celda-secundaria">Producto {{ linea.names.product }}</div>
                                            <div v-if="linea.names.subprogram" class="celda-secundaria">Subprograma {{ linea.names.subprogram }}</div>
                                            <div class="celda-secundaria">Programa {{ linea.names.plan }}</div>
                                            <div class="celda-secundaria">Sector {{ linea.names.sector }}</div>
                                        </template>
                                        <span v-else class="celda-secundaria">No lleva</span>
                                    </td>
                                    <td>{{ linea.source }}<div class="celda-secundaria">{{ linea.names.source }}</div></td>
                                    <td>{{ linea.budgetSection }}<div class="celda-secundaria">{{ linea.names.budgetSection }}</div></td>
                                    <td>{{ linea.names.expenseValidity }}</td>
                                    <td class="text-center">{{ linea.paymentMethod }}</td>
                                    <td><template v-if="linea.cpc">{{ linea.cpc }}<div class="celda-secundaria">{{ linea.names.cpc }}</div></template><span v-else class="celda-secundaria">No lleva</span></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td :colspan="hayProgramatico ? 7 : 6" class="text-right">Total</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(totalLineas) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </template>

            <!-- Reversar (401 total, 402 parcial) -->
            <template v-if="esReversion">
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>{{ strTipoMovimiento == '401' ? 'Reversión total' : 'Reversión parcial' }}</h2>
                            <span class="panel-formulario__etiqueta" title="El año de la fecha de la reversión">Vigencia {{ vigenciaReversion }}</span>
                        </header>

                        <p class="panel-formulario__paso"><span>1</span>Fecha y CDP que se reversa</p>
                        <div class="panel-formulario__rejilla">
                            <div class="form-control">
                                <label class="form-label" for="reversion-fecha">Fecha de la reversión<span class="text-danger">*</span></label>
                                <input id="reversion-fecha" type="date" v-model="strFechaReversion" @change="limpiarReversion()">
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="reversion-cdp">Número de CDP<span class="text-danger">*</span></label>
                                <div class="campo-con-boton">
                                    <input id="reversion-cdp" type="text" v-model="strCdpReversion" inputmode="numeric" placeholder="Escriba el número" @change="getCdp()" autocomplete="off">
                                    <button type="button" class="btn btn-primary" @click="abrirCdps()">Buscar</button>
                                </div>
                            </div>
                        </div>
                        <dl v-if="objCdp" class="datos-rubro datos-rubro--fondo">
                            <div><dt>CDP</dt><dd>{{ objCdp.number }} del {{ fechaDmy(objCdp.date) }}</dd></div>
                            <div><dt>Solicita</dt><dd :title="objCdp.requestedBy">{{ objCdp.requestedBy || 'Sin registrar' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Objeto</dt><dd>{{ objCdp.purpose }}</dd></div>
                        </dl>

                        <p class="panel-formulario__paso"><span>2</span>Motivo</p>
                        <div class="panel-formulario__rejilla">
                            <div class="form-control campo-ancho">
                                <label class="form-label" for="reversion-descripcion">Descripción<span class="text-danger">*</span></label>
                                <textarea id="reversion-descripcion" class="form-textarea" rows="3" v-model="strDescripcion" placeholder="Por qué se reversa el CDP"></textarea>
                            </div>
                        </div>
                    </section>

                    <section class="panel-formulario rp-basico__resumen">
                        <header class="panel-formulario__encabezado">
                            <h2>Resumen</h2>
                            <span v-if="arrLineasReversion.length" class="panel-formulario__contador">{{ arrLineasReversion.length }} {{ arrLineasReversion.length == 1 ? 'rubro' : 'rubros' }}</span>
                        </header>
                        <div class="resumen-modificacion">
                            <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--error': totalReversion > 0 }">
                                <span>Se reversa</span>
                                <strong>${{ $formatNumber(totalReversion) }}</strong>
                            </div>
                            <div class="resumen-modificacion__cifra">
                                <span>Queda en el CDP</span>
                                <strong>${{ $formatNumber(saldoCdp - totalReversion) }}</strong>
                            </div>
                        </div>
                        <ul class="lista-verificacion" aria-label="Lo que hace falta para reversar">
                            <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                                <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                            </li>
                        </ul>
<?php if ($puedeGuardar) { ?>
                        <button type="button" class="btn btn-danger rp-basico__guardar" :disabled="isLoading" @click="save()">Reversar CDP</button>
<?php } ?>
                    </section>
                </div>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Rubros del CDP</h2>
                        <span v-if="arrLineasReversion.length" class="panel-formulario__etiqueta">Cada rubro trae todo su saldo y se puede cambiar</span>
                    </header>
                    <div v-if="!arrLineasReversion.length" class="panel-formulario__vacio">
                        <strong>{{ isLoading ? 'Cargando…' : 'Escoja el CDP que se reversa' }}</strong>
                        <span v-if="!isLoading">Aquí aparecen sus rubros con el saldo que se puede reversar.</span>
                    </div>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal cdp-tabla rp-basico__tabla">
                            <thead>
                                <tr>
                                    <th>Rubro</th>
                                    <th>Tipo de gasto</th>
                                    <th>Fuente</th>
                                    <th class="text-center">Dependencia</th>
                                    <th class="text-center">Vig. gasto</th>
                                    <th class="text-center">Medio</th>
                                    <th>CPC</th>
                                    <th class="text-center">Detalle sectorial</th>
                                    <th class="text-right">Saldo</th>
                                    <th class="text-right rp-basico__valor">Se reversa</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="linea in arrLineasReversion" :key="linea.id">
                                    <td>
                                        <div class="fw-bold text-nowrap">{{ linea.account }}</div>
                                        <div v-if="linea.project" class="celda-secundaria">Proyecto {{ linea.project }}</div>
                                        <div v-if="linea.program" class="celda-secundaria">Programático {{ linea.program }}</div>
                                    </td>
                                    <td>{{ linea.expenseType }}</td>
                                    <td>{{ linea.source }}</td>
                                    <td class="text-center">{{ linea.budgetSection }}</td>
                                    <td class="text-center">{{ linea.expenseValidity }}</td>
                                    <td class="text-center">{{ linea.paymentMethod }}</td>
                                    <td><template v-if="linea.productOrService">{{ linea.productOrService }}<div class="celda-secundaria">{{ linea.cpcName }}</div></template><span v-else class="celda-secundaria">No lleva</span></td>
                                    <td class="text-center">{{ linea.sectoralDetail }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.balance) }}</td>
                                    <td>
                                        <label class="campo-moneda">
                                            <span>$</span>
                                            <input type="text" :value="conMiles(objValoresReversion[linea.id])" inputmode="decimal" placeholder="0" :aria-label="'Valor a reversar de ' + linea.account" @input="escribirMonto($event, objValoresReversion, linea.id)" @change="validarValorReversion(linea)">
                                        </label>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="8" class="text-right">Total</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(saldoCdp) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(totalReversion) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </template>
        </div>
    </div>
<?php footerAdmin($data); ?>
