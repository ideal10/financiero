<?php
/**
 * Presupuesto > Registro presupuestal > Ver: el movimiento (tarjetas, si el
 * RP tiene reversiones), sus datos a la izquierda y el resumen a la derecha;
 * debajo, los rubros. Antes van las ventanas de terceros y cuentas. Estilos: "Pantallas en paneles", "Buscar y ver CDP" y "Registro
 * de contratos" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/RegistroPresupuestal/rp_ver.js.
 */
headerAdmin($data);
?>

    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ tituloModal }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div v-if="strModal != 'banco'" class="form-control">
                        <input type="search" placeholder="Documento o nombre del tercero" v-model="strBuscarModal" @keyup.enter="buscarTerceros()" @search="buscarTerceros()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'tercero'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Documento</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="tercero in arrTerceros" :key="tercero.document" class="cursor-pointer" title="Clic para escoger el tercero" @click="elegirTercero(tercero.document)">
                                    <td class="text-center">{{ tercero.document }}</td>
                                    <td>{{ tercero.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-if="strModal == 'banco'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Tipo de cuenta</th>
                                    <th>Banco</th>
                                    <th style="width: 25%;">Número de cuenta</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in arrCuentasBanco" :key="cuenta.number" class="cursor-pointer" title="Clic para escoger la cuenta" @click="elegirCuentaBanco(cuenta)">
                                    <td class="text-center">{{ cuenta.type }}</td>
                                    <td>{{ cuenta.bankName }}</td>
                                    <td class="text-center">{{ cuenta.number }}</td>
                                </tr>
                                <tr v-if="!arrCuentasBanco.length">
                                    <td colspan="3" class="text-center">El tercero no tiene cuentas bancarias registradas.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

<div class="pantalla-paneles">
    <input type="hidden" ref="vigencia" value="<?= htmlspecialchars((string) $data['vigencia'], ENT_QUOTES, 'UTF-8') ?>">

    <div v-if="objRp.number" class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">
            <template v-if="blnPuedeGuardar">Puede modificar la fecha, el contrato, el tercero y su cuenta, y el objeto (botón Guardar). El supervisor es el del registro de contrato. Los rubros y valores no se modifican aquí.</template>
            <template v-else>Solo puede consultar e imprimir el RP.</template>
            <template v-if="objAnulacion && objAnulacion.posible"> También puede anularlo con el botón Anular.</template>
        </p>
        <estado-formulario v-if="blnPuedeGuardar" modo="edicion" :cambios="hayCambios"></estado-formulario>
    </div>

    <div v-if="arrMovimientos.length > 1" class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Movimiento del RP">
        <button v-for="tipo in arrMovimientos" :key="tipo" type="button" role="radio" class="opciones-tarjeta__opcion" :title="'Movimiento ' + tipo"
            :class="{ 'opciones-tarjeta__opcion--activa': strMovimiento == tipo }" :aria-checked="strMovimiento == tipo" @click="elegirMovimiento(tipo)"><strong>{{ nombresMovimiento[tipo] ?? tipo }}</strong></button>
    </div>

    <div class="paneles-formulario">
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Registro presupuestal</h2>
                <div class="encabezado-acto">
                    <span class="campo-navegacion">
                        <button type="button" class="btn btn-primary btn-sm" title="RP anterior" :disabled="intNumero <= 1" @click="ir(intNumero - 1)">&lt;</button>
                        <input type="text" class="cdp-ver__numero" aria-label="Número del RP" title="Escriba otro número para abrirlo" v-model="strNumero" @change="ir(Number(strNumero))" inputmode="numeric">
                        <button type="button" class="btn btn-primary btn-sm" title="RP siguiente" :disabled="intNumero >= intUltimo" @click="ir(intNumero + 1)">&gt;</button>
                    </span>
                    <span class="panel-formulario__etiqueta">Vigencia {{ strVigencia }}</span>
                    <span v-if="objRp.statusName" :class="['badge', estados[objRp.status] ?? 'badge-warning']">{{ objRp.statusName }}</span>
                </div>
            </header>
            <div class="panel-formulario__rejilla">
                <div class="form-control">
                    <label class="form-label" for="rp-fecha">Fecha<span class="text-danger">*</span></label>
                    <input id="rp-fecha" type="date" v-model="objRp.date" :disabled="!blnEditable">
                </div>
                <div class="form-control campo-doble">
                    <label class="form-label" for="rp-tercero">Tercero<span class="text-danger">*</span></label>
                    <div class="contrato-persona">
                        <input id="rp-tercero" type="text" class="colordobleclik" placeholder="Documento" title="Escriba el documento, o doble clic para buscarlo" v-model="objRp.thirdParty" @change="getTercero()" @dblclick="abrirModal('tercero')" :disabled="!blnEditable" autocomplete="off">
                        <button v-if="blnEditable" type="button" class="btn btn-white" title="Buscar por documento o nombre" @click="abrirModal('tercero')">Buscar</button>
                        <input type="text" :value="objRp.thirdPartyName" :title="objRp.thirdPartyName" aria-label="Nombre del tercero" disabled>
                    </div>
                </div>
                <div class="form-control">
                    <label class="form-label" for="rp-contrato">Contrato</label>
                    <input id="rp-contrato" type="text" v-model="objRp.contract" maxlength="10" title="Hasta 10 caracteres" :disabled="!blnEditable">
                </div>
                <div class="selector-catalogo selector-catalogo--doble" :class="{ 'selector-catalogo--elegido': objRp.bankAccount, 'selector-catalogo--bloqueado': !blnEditable }" role="button" tabindex="0"
                    :aria-disabled="!blnEditable" @click="abrirCuentasBanco()" @keydown.enter.prevent="abrirCuentasBanco()" @keydown.space.prevent="abrirCuentasBanco()">
                    <span class="selector-catalogo__etiqueta">Cuenta bancaria<span class="text-danger">*</span></span>
                    <span v-if="objRp.bankAccount" class="selector-catalogo__valor" :title="objRp.bankAccountName">{{ objRp.bankAccountName || objRp.bankAccount }}</span>
                    <span v-else class="selector-catalogo__vacio">{{ !blnEditable ? 'Sin registrar' : objRp.thirdPartyName ? 'Clic para escoger una cuenta del tercero' : 'Escoja primero el tercero' }}</span>
                </div>
                <div class="form-control campo-ancho">
                    <label class="form-label" for="rp-supervisor">Supervisor <span v-if="objRp.contractRegistration" class="celda-secundaria">(del registro de contrato Nº {{ objRp.contractRegistration }})</span></label>
                    <input id="rp-supervisor" type="text" :value="textoSupervisor" :title="textoSupervisor" disabled>
                </div>
                <div class="form-control campo-ancho">
                    <label class="form-label" for="rp-objeto">Objeto</label>
                    <textarea id="rp-objeto" class="form-textarea" rows="4" v-model="objRp.purpose" :disabled="!blnEditable"></textarea>
                </div>
            </div>
        </section>

        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Resumen</h2>
                <span v-if="objRp.number" class="panel-formulario__etiqueta">{{ nombresMovimiento[objRp.movementType] ?? objRp.movementType }}</span>
            </header>
            <div class="resumen-modificacion">
                <div class="resumen-modificacion__cifra" :class="objRp.movementType == '201' ? 'resumen-modificacion__cifra--completa' : 'resumen-modificacion__cifra--error'">
                    <span>{{ objRp.movementType == '201' ? 'Valor del RP' : 'Valor reversado' }}</span>
                    <strong :title="'$' + $formatNumber(objRp.total)">${{ $formatNumber(objRp.total) }}</strong>
                </div>
            </div>
            <dl v-if="objRp.number" class="datos-rubro datos-rubro--fondo">
                <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                <div><dt>CDP</dt><dd><a :href="enlaceCdp" target="_blank" rel="noopener" title="Abrir el CDP en otra pestaña">Nº {{ objRp.cdp }}</a><template v-if="objRp.cdpDate"> del {{ fechaDmy(objRp.cdpDate) }}</template></dd></div>
                <div v-if="objRp.user"><dt>Usuario</dt><dd :title="objRp.user">{{ objRp.user }}</dd></div>
                <div class="datos-rubro__completo"><dt>Solicita</dt><dd>{{ objRp.requestedBy || 'Sin registrar' }}</dd></div>
            </dl>
        </section>
    </div>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Rubros <span class="panel-formulario__contador">{{ objRp.lines.length }}</span></h2>
        </header>
        <div v-if="!objRp.lines.length" class="panel-formulario__vacio">
            <strong>{{ isLoading ? 'Cargando…' : 'El movimiento no tiene rubros' }}</strong>
        </div>
        <div v-else class="overflow-auto">
            <table class="table fw-normal cdp-tabla">
                <thead>
                    <tr>
                        <th>Rubro</th>
                        <th>Fuente</th>
                        <th>Dependencia</th>
                        <th>Vig. del gasto</th>
                        <th class="text-center">Medio</th>
                        <th>CPC</th>
                        <th class="text-right">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in objRp.lines" :key="index">
                        <td>
                            <div class="fw-bold text-nowrap">{{ linea.account }}</div>
                            <div class="celda-secundaria">{{ linea.accountName }}</div>
                            <div v-if="linea.project" class="celda-secundaria">Proyecto {{ linea.project }}<template v-if="linea.projectName"> - {{ linea.projectName }}</template></div>
                            <div v-if="linea.program" class="celda-secundaria">Programático {{ linea.program }}<template v-if="linea.programName"> - {{ linea.programName }}</template></div>
                        </td>
                        <td>{{ linea.source }}<div class="celda-secundaria">{{ linea.sourceName }}</div></td>
                        <td>{{ linea.budgetSection }}<div class="celda-secundaria">{{ linea.budgetSectionName }}</div></td>
                        <td>{{ linea.expenseValidity }}<div class="celda-secundaria">{{ linea.expenseValidityName }}</div></td>
                        <td class="text-center">{{ linea.paymentMethod }}</td>
                        <td><template v-if="linea.cpc">{{ linea.cpc }}<div class="celda-secundaria">{{ linea.cpcName }}</div></template><span v-else class="celda-secundaria">No lleva</span></td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="6" class="text-right">Total</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objRp.total) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
