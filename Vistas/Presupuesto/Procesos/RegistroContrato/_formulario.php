<?php
/**
 * El registro de contrato en cinco pasos (contrato, contratista y pago, items,
 * anexos y revisar), como la solicitud de CDP. Lo usan Crear y Editar mientras
 * se pueda guardar. Datos y métodos:
 * assets/js/Presupuesto/Procesos/RegistroContrato/registro_contrato_formulario.js;
 * los pasos: assets/js/utils/pasos_formulario.js.
 *
 * @var array<string, mixed> $data  botones
 * @var string $textoGuardar  el botón del último paso
 */
?>
    <nav aria-label="Pasos del registro">
        <ol class="pasos-proceso pasos-proceso--en-linea pasos-proceso--cinco">
            <li v-for="paso in pasos" :key="paso.numero">
                <button type="button" class="pasos-proceso__paso" :class="{ 'pasos-proceso__paso--hecho': paso.hecho, 'pasos-proceso__paso--actual': paso.numero === intPaso }" :aria-current="paso.numero === intPaso ? 'step' : null" @click="irPaso(paso.numero)">
                    <span class="pasos-proceso__numero" aria-hidden="true">{{ paso.hecho && paso.numero !== intPaso ? '✓' : paso.numero }}</span>
                    <span class="pasos-proceso__texto"><strong>{{ paso.nombre }}</strong><span class="pasos-proceso__resumen">{{ paso.resumen }}</span></span>
                </button>
            </li>
        </ol>
    </nav>
    <div class="page-scroll-body" ref="cuerpo">
        <div v-show="intPaso === 1" class="pantalla-paneles paso-formulario">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>CDP y fecha</h2></header>
                <div class="panel-formulario__rejilla">
                    <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objForm.cdp, 'selector-catalogo--bloqueado': intId }" role="button" tabindex="0"
                        :aria-disabled="Boolean(intId)" :title="intId ? 'El CDP de un registro guardado no cambia' : null" @click="abrirCdps()" @keydown.enter.prevent="abrirCdps()" @keydown.space.prevent="abrirCdps()">
                        <span class="selector-catalogo__etiqueta">CDP<span class="text-danger">*</span></span>
                        <span v-if="objForm.cdp" class="selector-catalogo__valor"><strong>Nº {{ objForm.cdp }}{{ objForm.cdpFiscalYear ? ' de ' + objForm.cdpFiscalYear : '' }}</strong>{{ strPaa }}</span>
                        <span v-else class="selector-catalogo__vacio">Clic para buscar el CDP: trae el objeto, el valor y los datos de su solicitud</span>
                    </div>
                    <elegir-fecha v-model="objForm.date" campo="contrato-fecha" etiqueta="Fecha de registro" :minima="strFechaMinima" :maxima="strFechaMaxima"></elegir-fecha>
                    <div class="contrato-marcas campo-ancho">
                        <label class="contrato-marca" for="esAdicion"><span class="form-switch"><input type="checkbox" id="esAdicion" v-model="objForm.isAddition" @change="cambiarAdicion()"><span></span></span>Es adición de otro contrato</label>
                        <label class="contrato-marca" for="esReserva" title="Una reserva no pide el número de contrato ni el código SECOP"><span class="form-switch"><input type="checkbox" id="esReserva" v-model="objForm.isReserve"><span></span></span>Es reserva</label>
                    </div>
                    <div v-if="objForm.isAddition" class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objForm.principalNumber }" role="button" tabindex="0"
                        @click="abrirPrincipales()" @keydown.enter.prevent="abrirPrincipales()" @keydown.space.prevent="abrirPrincipales()">
                        <span class="selector-catalogo__etiqueta">Registro principal<span class="text-danger">*</span></span>
                        <span v-if="objForm.principalNumber" class="selector-catalogo__valor"><strong>Nº {{ objForm.principalNumber }}</strong>El registro que esta adición extiende</span>
                        <span v-else class="selector-catalogo__vacio">{{ objForm.cdp ? 'Clic para buscar el registro que extiende: trae su contratista, contrato y forma de pago' : 'Escoja primero el CDP' }}</span>
                    </div>
                </div>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>{{ isActo ? 'Acto administrativo' : 'Contrato' }}</h2></header>
                <div class="panel-formulario__rejilla">
                    <div class="form-control">
                        <span class="form-label">Se soporta con</span>
                        <div class="segmentado" role="radiogroup" aria-label="Se soporta con">
                            <button v-for="(nombre, codigo) in { 1: 'Contrato', 2: 'Acto adm.' }" :key="codigo" type="button" role="radio" :aria-checked="objForm.documentType == codigo"
                                :class="{ 'segmentado--activo': objForm.documentType == codigo }" :title="codigo == 2 ? 'Acto administrativo' : null" @click="objForm.documentType = Number(codigo)">{{ nombre }}</button>
                        </div>
                    </div>
                    <template v-if="!isActo">
                        <div class="form-control">
                            <label class="form-label" for="contrato-tipo">Tipo de contrato</label>
                            <select id="contrato-tipo" v-model="objForm.contractType">
                                <option :value="0">Seleccione</option>
                                <option v-for="tipo in arrTiposContrato" :key="tipo.value" :value="tipo.value">{{ tipo.label }}</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="contrato-numero">Número de contrato<span v-show="isContratoExigido" class="text-danger">*</span></label>
                            <input id="contrato-numero" type="text" v-model="objForm.contractNumber" maxlength="100">
                        </div>
                    </template>
                    <template v-else>
                        <div class="form-control">
                            <label class="form-label" for="contrato-acto">Número del acto</label>
                            <input id="contrato-acto" type="text" v-model="objForm.actNumber" inputmode="numeric">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="contrato-fecha-acto">Fecha del acto</label>
                            <input id="contrato-fecha-acto" type="date" v-model="objForm.actDate">
                        </div>
                    </template>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="contrato-objeto">Objeto<span class="text-danger">*</span></label>
                        <textarea id="contrato-objeto" class="form-textarea resize-vertical" rows="3" v-model="objForm.purpose" maxlength="800" placeholder="Se copia del CDP y se puede cambiar"></textarea>
                    </div>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="contrato-gobernacion">Clase de contrato para gobernación<span class="text-danger">*</span></label>
                        <select id="contrato-gobernacion" aria-describedby="contrato-gobernacion-aviso" v-model="objForm.governmentType">
                            <option v-for="tipo in arrTiposGobernacion" :key="tipo.id" :value="tipo.id">{{ tipo.code }}-{{ tipo.name }}</option>
                        </select>
                        <span id="contrato-gobernacion-aviso" class="celda-secundaria">Solo aplica para las entidades del departamento del Meta.</span>
                    </div>
                </div>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>SECOP</h2></header>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-doble">
                        <label class="form-label" for="contrato-secop-tipo">Tipo de contratación<span class="text-danger">*</span></label>
                        <select id="contrato-secop-tipo" v-model="objForm.secopType">
                            <option v-for="tipo in arrTiposSecop" :key="tipo.id" :value="tipo.id">{{ tipo.code }}-{{ tipo.name }}</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="contrato-secop-codigo">Código SECOP<span v-show="isContratoExigido" class="text-danger">*</span></label>
                        <input id="contrato-secop-codigo" type="text" v-model="objForm.secopCode" maxlength="100">
                    </div>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="contrato-secop-url">Enlace del proceso en SECOP</label>
                        <input id="contrato-secop-url" type="text" v-model="objForm.secopUrl" maxlength="255" placeholder="https://…">
                    </div>
                </div>
            </section>
        </div>
        <div v-show="intPaso === 2" class="pantalla-paneles paso-formulario">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Contratista y supervisor</h2></header>
                <div class="panel-formulario__rejilla">
                    <div class="contrato-persona campo-doble">
                        <selector-tercero class="w-100" etiqueta="Contratista" requerido :documento="objForm.thirdParty" :nombre="objForm.thirdPartyName" :url="urlTerceros" @elegir="elegirTercero('tercero', $event)"></selector-tercero>
                        <button v-if="objForm.thirdPartyName" type="button" class="btn btn-white" title="Editar el tercero en otra pestaña" @click="editarTercero()">Editar</button>
                    </div>
                    <div class="selector-catalogo" :class="{ 'selector-catalogo--elegido': objForm.bankAccount }" role="button" tabindex="0"
                        @click="abrirCuentas()" @keydown.enter.prevent="abrirCuentas()" @keydown.space.prevent="abrirCuentas()">
                        <span class="selector-catalogo__etiqueta">Cuenta bancaria</span>
                        <span v-if="objForm.bankAccount" class="selector-catalogo__valor"><strong>{{ objForm.bankAccount }}</strong></span>
                        <span v-else class="selector-catalogo__vacio">{{ objForm.thirdPartyName ? 'Clic para escogerla' : 'Escoja primero el contratista' }}</span>
                    </div>
                    <selector-tercero class="selector-catalogo--doble" etiqueta="Supervisor" :documento="objForm.supervisor" :nombre="objForm.supervisorName" :url="urlTerceros" @elegir="elegirTercero('supervisor', $event)" quitable @quitar="elegirTercero('supervisor', null)"></selector-tercero>
                    <dl class="datos-rubro">
                        <div class="datos-rubro__completo"><dt>Área (cargo del supervisor)</dt><dd>{{ objForm.supervisorPost || '—' }}</dd></div>
                    </dl>
                    <selector-tercero class="selector-catalogo--doble" etiqueta="Cesión de contrato" :documento="objForm.assignee" :nombre="objForm.assigneeName" :url="urlTerceros" @elegir="elegirTercero('cesion', $event)" quitable @quitar="elegirTercero('cesion', null)"></selector-tercero>
                </div>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Valor, plazo y pago</h2>
                    <span v-if="strFechaTerminacion" class="panel-formulario__etiqueta" title="Fecha de inicio más la duración">Termina el {{ fechaDmy(strFechaTerminacion) }}</span>
                </header>
                <div class="panel-formulario__rejilla">
                    <div class="form-control">
                        <label class="form-label" for="contrato-valor">Valor del contrato</label>
                        <input id="contrato-valor" type="text" class="text-right" :value="strValor" @input="escribirValor($event)" inputmode="decimal" placeholder="0.00">
                    </div>
                    <div class="form-control">
                        <span class="form-label">Garantías</span>
                        <div class="segmentado" role="radiogroup" aria-label="Garantías">
                            <button v-for="(nombre, codigo) in { S: 'Sí', N: 'No' }" :key="codigo" type="button" role="radio" :aria-checked="objForm.guarantees == codigo"
                                :class="{ 'segmentado--activo': objForm.guarantees == codigo }" @click="objForm.guarantees = codigo">{{ nombre }}</button>
                        </div>
                    </div>
                    <dl class="datos-rubro">
                        <div class="datos-rubro__completo"><dt>Items o artículos</dt><dd>${{ $formatNumber(total(listaItems)) }}<div class="celda-secundaria">Puede ser distinto del valor</div></dd></div>
                    </dl>
                    <div class="form-control">
                        <label class="form-label" for="contrato-inicio">Fecha de inicio</label>
                        <input id="contrato-inicio" type="date" v-model="objForm.startDate">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="contrato-meses">Duración en meses</label>
                        <input id="contrato-meses" type="text" class="text-center" v-model="objForm.months" inputmode="decimal">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="contrato-dias">Más días</label>
                        <input id="contrato-dias" type="text" class="text-center" v-model="objForm.days" inputmode="numeric">
                    </div>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="contrato-pago">Forma de pago</label>
                        <textarea id="contrato-pago" class="form-textarea resize-vertical" rows="3" v-model="objForm.paymentTerms"></textarea>
                    </div>
                </div>
            </section>
        </div>
        <div v-show="intPaso === 3" class="pantalla-paneles paso-formulario">
<?php require __DIR__.'/_items.php'; ?>
        </div>
        <div v-show="intPaso === 4" class="pantalla-paneles paso-formulario">
<?php require __DIR__.'/_anexos.php'; ?>
        </div>
        <div v-show="intPaso === 5" class="pantalla-paneles paso-formulario">
            <section v-if="arrFaltantes.length || strSinLlenar" class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>{{ arrFaltantes.length ? 'Falta para guardar' : 'Puede guardar, pero hay datos sin llenar' }}</h2></header>
                <ul v-if="arrFaltantes.length" class="lista-verificacion" aria-label="Lo que falta para guardar">
                    <li v-for="requisito in arrFaltantes" :key="requisito.nombre"><span aria-hidden="true"></span><a href="#" title="Ir a llenarlo" @click.prevent="mostrarPaso(requisito.paso)">{{ requisito.nombre }}</a></li>
                </ul>
                <p v-if="strSinLlenar" class="celda-secundaria m-0">Sin llenar: {{ strSinLlenar }}. El sistema deja guardar sin eso.</p>
            </section>
<?php require __DIR__.'/_resumen.php'; ?>
        </div>
    </div>
    <section class="panel-formulario pie-pasos" aria-label="Totales y botones">
        <dl class="datos-rubro">
            <div><dt>Valor del contrato</dt><dd class="fw-bold">${{ $formatNumber(objForm.value) }}</dd></div>
            <div><dt>{{ isAlmacen ? 'Artículos' : 'Items' }}</dt><dd>{{ listaItems.length }}</dd></div>
            <div><dt>Termina</dt><dd title="Fecha de inicio más la duración">{{ fechaDmy(strFechaTerminacion) || '—' }}</dd></div>
        </dl>
        <div class="pie-pasos__botones">
            <span v-if="strFaltaPaso" class="text-danger" role="alert">{{ strFaltaPaso }}</span>
            <button v-if="intPaso > 1" type="button" class="btn btn-white" @click="irPaso(intPaso - 1)">Atrás</button>
            <button v-if="!isUltimoPaso" type="button" class="btn btn-primary" @click="irPaso(intPaso + 1)">Siguiente: {{ pasos[intPaso].nombre.toLowerCase() }}</button>
<?php if (! empty($data['botones']['guardar']['mostrar'])) { ?>
            <button v-else type="button" class="btn btn-primary" :disabled="isLoading || !hayCambios" @click="save()"><?= $textoGuardar ?></button>
<?php } ?>
        </div>
    </section>
