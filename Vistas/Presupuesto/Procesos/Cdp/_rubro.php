<?php
/**
 * El rubro que se agrega a un CDP (CDP básico y la edición de rubros de
 * Ver), con el diseño del panel «Agregar rubro» de las modificaciones
 * presupuestales: 1) tipo de gasto; 2) el rubro, escogido en el buscador
 * con filtros o escrito completo; 3) la cuenta CCPET (inversión), los
 * clasificadores complementarios y el valor contra el saldo disponible.
 * Botón «Agregar a la lista»: agregarLinea() de la pantalla. Estado y
 * métodos: assets/js/Presupuesto/Procesos/Cdp/cdp_rubro.js; ventanas de
 * búsqueda: Basico/_modales.php.
 */
?>
        <section class="panel-formulario mt-2">
            <header class="panel-formulario__encabezado">
                <h2>Agregar rubro</h2>
                <span class="panel-formulario__etiqueta" title="Formato del código del rubro">{{ esInversion ? 'Programático-BPIN-fuente-dependencia-vigencia del gasto-medio de pago' : 'Cuenta-fuente-dependencia-vigencia del gasto-medio de pago' }}</span>
            </header>

            <p class="panel-formulario__paso"><span>1</span>Tipo de gasto</p>
            <div class="panel-formulario__rejilla">
                <div class="form-control campo-ancho">
                    <div class="segmentado" role="radiogroup" aria-label="Tipo de gasto">
                        <button v-for="tipo in arrTiposGasto" :key="tipo.id" type="button" role="radio" :aria-checked="objLinea.expense_type == tipo.id"
                            :class="{ 'segmentado--activo': objLinea.expense_type == tipo.id }" @click="elegirTipoGasto(tipo.id)">{{ tipo.name }}</button>
                    </div>
                </div>
            </div>

            <p class="panel-formulario__paso"><span>2</span>Rubro</p>
            <div class="panel-formulario__rejilla">
                <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objRubro }"
                    role="button" tabindex="0" @click="abrirRubros()" @keyup.enter="abrirRubros()">
                    <span class="selector-catalogo__etiqueta">Rubro de {{ esInversion ? 'inversión' : 'gastos' }}<span class="text-danger">*</span></span>
                    <span v-if="objRubro" class="selector-catalogo__valor"><strong>{{ objRubro.rubro }}</strong>{{ objRubro.nombre }}</span>
                    <span v-else class="selector-catalogo__vacio">Clic para buscar el rubro con filtros</span>
                </div>
                <div class="form-control campo-ancho">
                    <label class="form-label">O escriba el código completo</label>
                    <input type="text" v-model="strRubro" :placeholder="esInversion ? 'p. ej. 170201000-202500000039031-1.2.4.3.03-16-1-CSF' : 'p. ej. 2.1.1.01.01.001.01-1.2.1.0.00-16-1-CSF'"
                        title="Como se muestra o sin formato; Enter para buscarlo" autocomplete="off" @keyup.enter="leerRubro()" @change="leerRubro()">
                </div>
            </div>

            <template v-if="objRubro">
                <p class="panel-formulario__paso"><span>3</span>Clasificadores y valor</p>
                <div class="rubro-elegido" :key="objRubro.rubro">
                    <dl class="datos-rubro">
                        <div><dt>Fuente</dt><dd :title="objNombres.fuente">{{ objLinea.source }} - {{ objNombres.fuente }}</dd></div>
                        <div><dt>Dependencia</dt><dd :title="objRubro.nombre_dependencia">{{ objLinea.budget_section }} - {{ objRubro.nombre_dependencia }}</dd></div>
                        <div><dt>Vig. del gasto</dt><dd :title="objRubro.nombre_vigencia">{{ objRubro.expense_validity }} - {{ objRubro.nombre_vigencia }}</dd></div>
                        <div><dt>Medio</dt><dd>{{ objLinea.payment_method }}</dd></div>
                        <div><dt>Saldo disponible</dt><dd class="text-right">${{ $formatNumber(saldoDisponible) }}</dd></div>
                    </dl>
                    <div v-if="esInversion" class="celda-secundaria mb-1">Indicador {{ objLinea.program }} - {{ objNombres.programatico }}</div>

                    <div class="panel-formulario__rejilla">
                        <div v-if="esInversion" class="form-control campo-ancho">
                            <label class="form-label">Cuenta CCPET<span class="text-danger fw-bolder">*</span>:</label>
                            <div class="d-flex">
                                <input type="text" class="w-30 me-1 colordobleclik" title="Doble clic para buscar la cuenta" v-model="objLinea.account" @change="buscarCuenta()" @dblclick="abrirModal('cuenta')" autocomplete="off">
                                <input type="text" :value="objNombres.cuenta" disabled>
                            </div>
                        </div>
                        <div v-if="strClasificadorCpc != ''" class="form-control campo-ancho">
                            <label class="form-label">CPC<span class="text-danger fw-bolder">*</span>:</label>
                            <div class="d-flex">
                                <input type="text" class="w-30 me-1 colordobleclik" title="Doble clic para buscar el CPC" v-model="objLinea.cpc" @change="buscarCodigo('cpc')" @dblclick="abrirCpc()" autocomplete="off">
                                <input type="text" :value="objNombres.cpc" disabled>
                            </div>
                        </div>
                        <div class="form-control campo-doble">
                            <label class="form-label">DIVIPOLA<span class="text-danger fw-bolder">*</span>:</label>
                            <div class="d-flex">
                                <input type="text" class="w-35 me-1 colordobleclik" title="Doble clic para buscar el DIVIPOLA" v-model="objLinea.divipola" @change="buscarCodigo('divipola')" @dblclick="abrirModal('divipola')" autocomplete="off">
                                <input type="text" :value="objNombres.divipola" disabled>
                            </div>
                        </div>
                        <div class="form-control">
                            <label class="form-label">CHIP<span class="text-danger fw-bolder">*</span>:</label>
                            <div class="d-flex">
                                <input type="text" class="w-35 me-1 colordobleclik" title="Doble clic para buscar el CHIP" v-model="objLinea.chip" @change="buscarCodigo('chip')" @dblclick="abrirModal('chip')" autocomplete="off">
                                <input type="text" :value="objNombres.chip" disabled>
                            </div>
                        </div>
                    </div>
                    <p class="celda-secundaria">Los clasificadores complementarios no afectan el saldo.</p>

                    <div class="rubro-elegido__valor">
                        <label class="campo-moneda">
                            <span>$</span>
                            <input ref="valorRubro" type="text" :value="conMiles(objLinea.value)" inputmode="decimal" placeholder="0.00" aria-label="Valor" @input="escribirMonto($event, objLinea, 'value')" @keyup.enter="agregarLinea()">
                        </label>
                        <button type="button" class="btn btn-primary" @click="agregarLinea()">Agregar a la lista</button>
                        <button type="button" class="btn btn-white" title="Descartar el rubro elegido" @click="quitarRubro()">Quitar</button>
                    </div>
                    <p class="celda-secundaria">No puede pasar del saldo disponible del rubro.</p>
                </div>
            </template>
        </section>
