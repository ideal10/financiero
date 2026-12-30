<?php
/**
 * Presupuesto > Gestión CDP > CDP nómina: la solicitud de nómina, los datos
 * del CDP y los rubros de la nómina, a los que se les escoge la fuente (a
 * todo el rubro o a cada funcionario) y que se reparten entre varios rubros
 * cuando el saldo no alcanza. A la derecha, el resumen con lo que
 * falta para guardar. Estilos: "Pantallas en paneles" y "RP básico" de
 * css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/Cdp/cdp_nomina.js.
 */
headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data);
$puedeGuardar = !empty($data['botones']['guardar']['mostrar']);
?>
    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ tituloModal }}</h5>
                    <button type="button" @click="cerrarModal()" class="btn btn-close" aria-label="Cerrar"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input ref="buscar" type="search" :aria-label="'Buscar en ' + tituloModal" :placeholder="ayudaBuscar" v-model="strBuscar">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'solicitud'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Solicitud</th>
                                    <th style="width: 1%;">Vigencia</th>
                                    <th style="width: 1%;">Fecha</th>
                                    <th style="width: 1%;">Nómina</th>
                                    <th>Descripción</th>
                                    <th style="width: 1%;">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="solicitud in solicitudesFiltradas" :key="solicitud.id" class="cursor-pointer" title="Clic para escoger la solicitud" @click="elegirSolicitud(solicitud)">
                                    <td class="text-center">{{ solicitud.number }}</td>
                                    <td class="text-center">{{ solicitud.fiscalYear }}</td>
                                    <td class="text-center text-nowrap">{{ fechaDmy(solicitud.requestDate) }}</td>
                                    <td class="text-center">{{ solicitud.payrollId }}</td>
                                    <td>{{ solicitud.purpose }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(solicitud.total) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else-if="strModal == 'fuente'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Código</th>
                                    <th>Fuente</th>
                                    <th class="text-nowrap" style="width: 1%;">Saldo disponible</th>
                                    <th style="width: 1%;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="fuente in fuentesFiltradas" :key="fuente.code" class="cursor-pointer" title="Clic para escoger la fuente" @click="elegirFuente(fuente)">
                                    <td class="text-nowrap">{{ fuente.code }}</td>
                                    <td>{{ fuente.name }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(fuente.disponible) }}</td>
                                    <td class="text-center"><span class="badge" :class="fuente.alcanza ? 'badge-success' : 'badge-danger'">{{ fuente.alcanza ? 'Alcanza' : 'No alcanza' }}</span></td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else-if="strModal == 'funcionarios'" class="table fw-normal">
                            <thead>
                                <tr>
                                    <th>Funcionario</th>
                                    <th>Concepto</th>
                                    <th class="text-center" style="width: 1%;">C. costo</th>
                                    <th>Fuente</th>
                                    <th class="text-right" style="width: 1%;">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="linea in funcionariosFiltrados" :key="[linea.key, linea.account, linea.source].join('|')">
                                    <td>{{ linea.employeeName }}<div class="celda-secundaria">{{ linea.document }}</div></td>
                                    <td>{{ linea.paymentName }}</td>
                                    <td class="text-center">{{ linea.costCenter }}</td>
                                    <td>
                                        <div class="selector-catalogo" :class="{ 'selector-catalogo--elegido': linea.source }" role="button" tabindex="0"
                                            @click="abrirFuentes([linea])" @keydown.enter.prevent="abrirFuentes([linea])" @keydown.space.prevent="abrirFuentes([linea])">
                                            <span v-if="linea.source" class="selector-catalogo__valor">{{ linea.source }}</span>
                                            <span v-else class="selector-catalogo__vacio">Escoger fuente</span>
                                        </div>
                                        <div v-if="linea.account !== linea.accountBase" class="celda-secundaria">Cuenta {{ linea.account }}</div>
                                    </td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <template v-else-if="strModal == 'repartir'">
                            <p class="nota-ayuda">Los pagos se cargan en este orden: primero se llena el primer rubro y lo que falte pasa al siguiente. Reemplaza lo que haya escogido por funcionario.</p>
                            <table class="table fw-normal">
                                <thead>
                                    <tr>
                                        <th>Rubro</th>
                                        <th>Fuente</th>
                                        <th class="text-right text-nowrap" style="width: 1%;">Saldo disponible</th>
                                        <th class="text-right">Valor</th>
                                        <th style="width: 1%;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="parte in arrPartes" :key="parte.clave">
                                        <td>{{ parte.account }}<div class="celda-secundaria">{{ parte.nombreCuenta }}</div></td>
                                        <td>{{ parte.source }}<div class="celda-secundaria">{{ parte.nombreFuente }}</div></td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(parte.disponible) }}</td>
                                        <td>
                                            <div class="form-control">
                                                <input type="text" class="text-right" inputmode="decimal" autocomplete="off" :aria-label="'Valor de la cuenta ' + parte.account + ', fuente ' + parte.source" :value="parte.valor" @input="escribirParte(parte, $event)">
                                            </div>
                                            <div v-if="pasaDelSaldo(parte)" class="celda-secundaria text-danger">Pasa del saldo</div>
                                        </td>
                                        <td><button type="button" class="btn btn-danger btn-sm" @click="quitarParte(parte)">Quitar</button></td>
                                    </tr>
                                    <tr v-if="!arrPartes.length"><td colspan="5" class="text-center">Agregue abajo los rubros que cubren el valor.</td></tr>
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td colspan="3" class="text-right">{{ faltaRepartir < 0 ? 'Sobran' : 'Falta por repartir' }}</td>
                                        <td class="text-right text-nowrap" :class="{ 'text-danger': faltaRepartir !== 0 }">${{ $formatNumber(Math.abs(faltaRepartir)) }}</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                            <table class="table table-hover fw-normal">
                                <thead>
                                    <tr>
                                        <th>Rubros con saldo para agregar</th>
                                        <th>Fuente</th>
                                        <th class="text-right text-nowrap" style="width: 1%;">Saldo disponible</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="opcion in opcionesRepartir" :key="opcion.clave" class="cursor-pointer" title="Clic para agregar el rubro" @click="agregarParte(opcion)">
                                        <td>{{ opcion.account }}<div class="celda-secundaria">{{ opcion.nombreCuenta }}</div></td>
                                        <td>{{ opcion.source }}<div class="celda-secundaria">{{ opcion.nombreFuente }}</div></td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(opcion.disponible) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </template>
                        <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="strModal == 'solicitud' && !solicitudesFiltradas.length" class="text-center fw-normal">No hay solicitudes de nómina pendientes con esa búsqueda.</p>
                        <p v-else-if="strModal == 'fuente' && !fuentesFiltradas.length" class="text-center fw-normal">El presupuesto no tiene fuentes para este rubro con esa búsqueda.</p>
                        <p v-else-if="strModal == 'funcionarios' && !funcionariosFiltrados.length" class="text-center fw-normal">No hay funcionarios con esa búsqueda.</p>
                        <p v-else-if="strModal == 'repartir' && !opcionesRepartir.length" class="text-center fw-normal">No hay más rubros con saldo con esa búsqueda.</p>
                    </div>
                </div>
                <div v-if="strModal == 'repartir'" class="modal-footer">
                    <button type="button" class="btn btn-primary" :disabled="!repartoListo" @click="aplicarReparto()">Aplicar reparto</button>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Escoja la solicitud y la fuente de cada rubro. Si el saldo no alcanza, repártalo entre varios rubros. Los valores salen de la nómina. El número del CDP se asigna al guardar.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <?php /* Solo esta parte se desplaza: el título y la nota quedan a la vista. */ ?>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>CDP de nómina</h2>
                        <span v-if="objSolicitud" class="panel-formulario__etiqueta" title="La vigencia de la solicitud">Vigencia {{ objSolicitud.fiscalYear }}</span>
                    </header>

                    <p class="panel-formulario__paso"><span>1</span>Solicitud que se certifica</p>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objSolicitud }"
                            role="button" tabindex="0" @click="abrirSolicitudes()" @keydown.enter.prevent="abrirSolicitudes()" @keydown.space.prevent="abrirSolicitudes()">
                            <span class="selector-catalogo__etiqueta">Solicitud de nómina<span class="text-danger">*</span></span>
                            <span v-if="objSolicitud" class="selector-catalogo__valor" :title="objSolicitud.purpose"><strong>Solicitud {{ objSolicitud.number }} de {{ objSolicitud.fiscalYear }}</strong>{{ objSolicitud.purpose }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar entre las solicitudes pendientes</span>
                        </div>
                    </div>
                    <dl v-if="objSolicitud" class="datos-rubro datos-rubro--fondo">
                        <div><dt>Fecha de la solicitud</dt><dd>{{ fechaDmy(objSolicitud.requestDate) }}</dd></div>
                        <div><dt>Nómina</dt><dd>{{ objSolicitud.payrollId }}</dd></div>
                        <div><dt>Valor de la solicitud</dt><dd>${{ $formatNumber(objSolicitud.total) }}</dd></div>
                    </dl>

                    <p class="panel-formulario__paso"><span>2</span>Datos del CDP</p>
                    <div class="panel-formulario__rejilla">
                        <elegir-fecha v-model="strFecha" campo="cdp-fecha" etiqueta="Fecha del CDP" :minima="strFechaMinima" :maxima="strFechaMaxima"></elegir-fecha>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="cdp-solicita">Solicita<span class="text-danger">*</span></label>
                            <input id="cdp-solicita" type="text" maxlength="200" v-model="strSolicita" placeholder="Quién solicita el CDP">
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="cdp-objeto">Objeto<span class="text-danger">*</span></label>
                            <textarea id="cdp-objeto" class="form-textarea" rows="3" maxlength="800" v-model="strObjeto" placeholder="Se copia de la solicitud y se puede cambiar"></textarea>
                        </div>
                    </div>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado">
                        <h2>Resumen</h2>
                        <span v-if="arrGrupos.length" class="panel-formulario__contador">{{ totalRubros }} {{ totalRubros == 1 ? 'rubro' : 'rubros' }}</span>
                    </header>
                    <div class="resumen-modificacion">
                        <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--completa': totalLineas > 0 && coincideTotal, 'resumen-modificacion__cifra--error': objSolicitud && !coincideTotal }">
                            <span>Valor del CDP</span>
                            <strong>${{ $formatNumber(totalLineas) }}</strong>
                            <span v-if="objSolicitud && !coincideTotal">La solicitud es de ${{ $formatNumber(objSolicitud.total) }}</span>
                            <span v-else>Es el valor de la nómina</span>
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

            <section v-if="arrProblemas.length" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Por corregir en Gestión humana</h2>
                    <span class="badge badge-danger">{{ arrProblemas.length }}</span>
                </header>
                <p class="nota-ayuda">El CDP no se puede guardar hasta que la nómina o su parametrización se corrijan.</p>
                <ul>
                    <li v-for="problema in arrProblemas" :key="problema.clave"><strong>{{ problema.concepto }}</strong>: {{ problema.motivo }} <span class="celda-secundaria">({{ problema.funcionarios.join(', ') }})</span></li>
                </ul>
            </section>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Rubros de la nómina</h2>
                    <span v-if="arrGrupos.length" class="panel-formulario__etiqueta">Clic en la fuente para cambiarla</span>
                </header>
                <div v-if="!arrGrupos.length" class="panel-formulario__vacio">
                    <strong>{{ isLoading ? 'Cargando…' : objSolicitud ? 'La nómina no tiene valores para certificar' : 'Escoja la solicitud de nómina' }}</strong>
                    <span v-if="!isLoading && !objSolicitud">Aquí aparecen sus rubros, con las fuentes y el saldo de cada una.</span>
                </div>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal cdp-tabla">
                        <thead>
                            <tr>
                                <th>Rubro</th>
                                <th v-if="hayInversion">Proyecto e indicador</th>
                                <th>Dependencia</th>
                                <th>Funcionarios</th>
                                <th>Fuente</th>
                                <th class="text-right">Saldo del rubro</th>
                                <th class="text-right">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="grupo in arrGrupos" :key="grupo.clave">
                                <td>
                                    <div class="fw-bold text-nowrap">{{ grupo.account || 'Sin cuenta' }}</div>
                                    <div class="celda-secundaria">{{ grupo.nombres.account }}</div>
                                    <div v-if="grupo.account !== grupo.accountBase" class="celda-secundaria">Cubre parte de {{ grupo.accountBase }}</div>
                                </td>
                                <td v-if="hayInversion">
                                    <template v-if="grupo.project">
                                        <div>{{ grupo.project }}<div class="celda-secundaria">{{ grupo.nombres.project }}</div></div>
                                        <div class="celda-secundaria">Indicador {{ grupo.program }} {{ grupo.nombres.program }}</div>
                                    </template>
                                    <span v-else class="celda-secundaria">No lleva</span>
                                </td>
                                <td>{{ grupo.budgetSection }}<div class="celda-secundaria">{{ grupo.nombres.budgetSection }}</div></td>
                                <td><button type="button" class="btn btn-primary btn-sm text-nowrap" title="Ver el detalle y escoger la fuente de cada funcionario" @click="abrirFuncionarios(grupo)">Ver {{ grupo.funcionarios }}</button></td>
                                <td>
                                    <div class="selector-catalogo" :class="{ 'selector-catalogo--elegido': grupo.source }" role="button" tabindex="0" :aria-label="'Fuente de la cuenta ' + grupo.account"
                                        @click="abrirFuentes(grupo.lineas)" @keydown.enter.prevent="abrirFuentes(grupo.lineas)" @keydown.space.prevent="abrirFuentes(grupo.lineas)">
                                        <span v-if="grupo.source" class="selector-catalogo__valor"><strong>{{ grupo.source }}</strong>{{ grupo.nombreFuente }}</span>
                                        <span v-else class="selector-catalogo__vacio">Escoger fuente</span>
                                    </div>
                                </td>
                                <td class="text-right text-nowrap">
                                    <template v-if="grupo.source">
                                        <span :class="{ 'text-danger fw-bold': grupo.faltante > 0 }">${{ $formatNumber(grupo.saldo) }}</span>
                                        <div v-if="grupo.faltante > 0" class="celda-secundaria text-danger">Faltan ${{ $formatNumber(grupo.faltante) }}</div>
                                    </template>
                                    <span v-else class="celda-secundaria">Sin fuente</span>
                                    <div><button v-if="grupo.accountBase" type="button" class="btn btn-primary btn-sm" title="Completar el valor con otras fuentes o cuentas" @click="abrirRepartir(grupo)">Repartir</button></div>
                                </td>
                                <td class="text-right text-nowrap">${{ $formatNumber(grupo.valor) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td :colspan="hayInversion ? 6 : 5" class="text-right">Total</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(totalLineas) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </div>
    </div>
<?php footerAdmin($data); ?>
