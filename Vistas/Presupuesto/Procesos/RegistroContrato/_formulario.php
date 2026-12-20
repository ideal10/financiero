<?php
/**
 * The form of Crear and Editar: the general information with its scope
 * items, the files of each stage and, when editing, the minuta and the
 * additions; with the search windows of CDPs, third parties, bank
 * accounts, principal registrations and warehouse articles.
 */
?>
    <div v-if="objHistorial" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Historial: {{ objHistorial.label }}</h5>
                    <button type="button" @click="objHistorial = null" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Nombre</th>
                                    <th>Subido por</th>
                                    <th style="width: 1%;">Subido el</th>
                                    <th>Estado</th>
                                    <th style="width: 1%;">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="version in arrHistorial[objHistorial.key] ?? []" :key="version.file">
                                    <td>{{ version.name }}</td>
                                    <td>{{ version.uploadedBy || '—' }}</td>
                                    <td class="text-center text-nowrap">{{ fechaHora(version.uploadedOn) }}</td>
                                    <td>
                                        <span v-if="version.status == 'N'" class="badge badge-danger">Eliminado</span>
                                        <span v-else-if="version.current" class="badge badge-success">{{ objHistorial.many ? 'Activo' : 'Actual' }}</span>
                                        <span v-else class="badge badge-warning">Anterior</span>
                                        <small v-if="version.status == 'N'" class="d-block">por {{ version.deletedBy || '—' }} el {{ fechaHora(version.deletedOn) }}</small>
                                    </td>
                                    <td>
                                        <div class="d-flex" style="gap: 4px;">
                                            <a v-if="version.url" :href="version.url" target="_blank" rel="noopener" class="btn btn-primary btn-sm text-white">Ver</a>
                                            <button v-if="version.status != 'N'" type="button" class="btn btn-danger btn-sm" :disabled="blnBloqueado" @click="cambiarArchivo('eliminar', objHistorial, version)">Eliminar</button>
                                            <button v-else type="button" class="btn btn-success btn-sm" :disabled="blnBloqueado" @click="cambiarArchivo('restaurar', objHistorial, version)">Restaurar</button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ tituloModal }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div v-if="strModal == 'cdp'" class="d-flex flex-wrap">
                        <div class="form-control w-25">
                            <label class="form-label">Área:</label>
                            <select v-model="objFiltroCdp.area" @change="buscarCdps()">
                                <option value="0">Todas</option>
                                <option v-for="area in arrAreas" :key="area.code" :value="area.code">{{ area.name }}</option>
                            </select>
                        </div>
                        <div class="form-control w-15">
                            <label class="form-label">Fecha inicial:</label>
                            <input type="date" v-model="objFiltroCdp.dateFrom" @change="buscarCdps()">
                        </div>
                        <div class="form-control w-15">
                            <label class="form-label">Fecha final:</label>
                            <input type="date" v-model="objFiltroCdp.dateTo" @change="buscarCdps()">
                        </div>
                        <div class="form-control w-15">
                            <label class="form-label">Número:</label>
                            <input type="search" v-model="objFiltroCdp.number" inputmode="numeric" @input="buscarConPausa(buscarCdps)">
                        </div>
                        <div class="form-control">
                            <label class="form-label">Buscar:</label>
                            <input type="search" v-model="strBuscarModal" placeholder="Objeto o BPIN" @input="buscarConPausa(buscarCdps)">
                        </div>
                    </div>
                    <div v-else-if="strModal == 'articulo'" class="d-flex flex-wrap">
                        <div class="form-control">
                            <label class="form-label">Buscar:</label>
                            <input type="search" v-model="strBuscarModal" placeholder="Inicio del código o parte del nombre" @input="buscarConPausa(buscarArticulos)">
                        </div>
                        <div class="form-control w-25">
                            <label class="form-label">UNSPSC:</label>
                            <input type="search" v-model="strUnspsc" placeholder="Inicio del código UNSPSC" @input="buscarConPausa(buscarArticulos)">
                        </div>
                        <div class="form-control justify-end" style="width: auto;">
                            <button type="button" class="btn btn-primary" @click="crearArticulo()">Crear artículo</button>
                        </div>
                    </div>
                    <div v-else-if="strModal != 'banco'" class="form-control">
                        <input type="search" v-model="strBuscarModal" :placeholder="strModal == 'principal' ? 'Consecutivo, contrato, código SECOP, objeto, tercero o supervisor' : 'Documento o nombre del tercero'"
                            @input="buscarConPausa(strModal == 'principal' ? buscarPrincipales : buscarTerceros)">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'cdp'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Vigencia</th>
                                    <th style="width: 1%;">Número</th>
                                    <th style="width: 1%;">Fecha</th>
                                    <th>Objeto</th>
                                    <th>BPIN</th>
                                    <th>Área</th>
                                    <th class="text-nowrap">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cdp in arrModal" :key="cdp.fiscalYear + '-' + cdp.number" class="cursor-pointer" title="Doble clic para escoger el CDP" @dblclick="elegirCdp(cdp)">
                                    <td class="text-center">{{ cdp.fiscalYear }}</td>
                                    <td class="text-center">{{ cdp.number }}</td>
                                    <td class="text-center">{{ fechaDmy(cdp.date) }}</td>
                                    <td>{{ cdp.purpose }}</td>
                                    <td class="text-center">{{ cdp.bpin }}</td>
                                    <td>{{ cdp.areaName }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(cdp.value) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else-if="strModal == 'principal'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Consecutivo</th>
                                    <th style="width: 1%;">Fecha</th>
                                    <th>Contrato</th>
                                    <th>Código SECOP</th>
                                    <th style="width: 35%;">Objeto</th>
                                    <th>Tercero</th>
                                    <th>Supervisor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="registro in arrModal" :key="registro.id" class="cursor-pointer" title="Doble clic para escoger el registro principal" @dblclick="elegirPrincipal(registro)">
                                    <td class="text-center">{{ registro.number }}</td>
                                    <td class="text-center">{{ fechaDmy(registro.date) }}</td>
                                    <td class="text-center">{{ registro.contractNumber }}</td>
                                    <td class="text-center">{{ registro.secopCode }}</td>
                                    <td>{{ registro.purpose }}</td>
                                    <td>{{ registro.thirdParty ? registro.thirdParty + ' - ' + registro.thirdPartyName : '' }}</td>
                                    <td>{{ registro.supervisor ? registro.supervisor + ' - ' + registro.supervisorName : '' }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else-if="strModal == 'articulo'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Código</th>
                                    <th style="width: 1%;">UNSPSC</th>
                                    <th>Nombre</th>
                                    <th style="width: 1%;">Unidad</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="articulo in arrModal" :key="articulo.code" class="cursor-pointer" title="Doble clic para escoger el artículo" @dblclick="elegirArticulo(articulo)">
                                    <td class="text-center">{{ articulo.code }}</td>
                                    <td class="text-center">{{ articulo.unspsc }}</td>
                                    <td>{{ articulo.name }}</td>
                                    <td class="text-center">{{ articulo.unit }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else-if="strModal == 'banco'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Tipo de cuenta</th>
                                    <th>Banco</th>
                                    <th style="width: 25%;">Número de cuenta</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in arrModal" :key="cuenta.number" class="cursor-pointer" title="Doble clic para escoger la cuenta" @dblclick="elegirCuenta(cuenta)">
                                    <td class="text-center">{{ cuenta.type }}</td>
                                    <td>{{ cuenta.bankName }}</td>
                                    <td class="text-center">{{ cuenta.number }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Documento</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="tercero in arrModal" :key="tercero.document" class="cursor-pointer" title="Doble clic para escoger el tercero" @dblclick="elegirTercero(tercero.document)">
                                    <td class="text-center">{{ tercero.document }}</td>
                                    <td>{{ tercero.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!arrModal.length" class="text-center fw-normal">{{ isLoading ? 'Buscando…' : mensajeModalVacio }}</p>
                    </div>
                    <div v-if="intPaginasModal > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaModal }} de {{ intPaginasModal }} - Resultados: {{ intTotalModal }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaModal > 1" @click="paginaModal(1)">&lt;&lt;</li>
                            <li v-show="intPaginaModal > 1" @click="paginaModal(intPaginaModal - 1)">&lt;</li>
                            <li v-for="pagina in botones(intPaginaModal, intPaginasModal)" :key="pagina" :class="intPaginaModal == pagina ? 'active' : ''" @click="paginaModal(pagina)">{{ pagina }}</li>
                            <li v-show="intPaginaModal < intPaginasModal" @click="paginaModal(intPaginaModal + 1)">&gt;</li>
                            <li v-show="intPaginaModal < intPaginasModal" @click="paginaModal(intPaginasModal)">&gt;&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-between align-items-center" style="margin: 4px 0;">
        <p class="ms-2 m-0">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
        <estado-formulario v-if="!blnBloqueado" :modo="intId ? 'edicion' : 'creacion'" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="nav-tabs bg-white p-1">
        <div class="nav-item" :class="strTab == 'general' ? 'active' : ''" @click="strTab = 'general'">Información general</div>
        <div class="nav-item" :class="strTab == 'precontractual' ? 'active' : ''" @click="strTab = 'precontractual'">Precontractual</div>
        <div class="nav-item" :class="strTab == 'contractual' ? 'active' : ''" @click="strTab = 'contractual'">Contractual</div>
        <div class="nav-item" :class="strTab == 'postcontractual' ? 'active' : ''" @click="strTab = 'postcontractual'">Postcontractual</div>
        <div v-if="intId" class="nav-item" :class="strTab == 'minuta' ? 'active' : ''" @click="strTab = 'minuta'">Minuta</div>
        <div v-if="intId && !objForm.isAddition && arrAdiciones.length" class="nav-item" :class="strTab == 'adiciones' ? 'active' : ''" @click="strTab = 'adiciones'">Adiciones</div>
    </div>

    <?php /* Only this part scrolls: the title, the tabs and each tab's heading stay in place. */ ?>
    <div class="page-scroll-body">
    <fieldset :disabled="blnBloqueado" style="border: 0; padding: 0; margin: 0; min-width: 0;">
    <?php /* v-show on a wrapper: .d-flex is display:flex !important and would beat v-show's display:none. */ ?>
    <div v-show="strTab == 'general'">
    <div class="d-flex flex-column gap-2">
        <h2 class="titulos m-0">Registro de contratos y/o resoluciones</h2>
        <div class="d-flex align-items-end">
            <div v-if="intId" class="form-control w-10">
                <label class="form-label">Consecutivo:</label>
                <div class="d-flex align-items-center">
                    <button type="button" class="btn btn-sm btn-white me-1" title="Anterior" :disabled="!objVecinos.previous" @click="irA(objVecinos.previous)">&lt;</button>
                    <input type="text" class="text-center" :value="intNumero" disabled>
                    <button type="button" class="btn btn-sm btn-white ms-1" title="Siguiente" :disabled="!objVecinos.next" @click="irA(objVecinos.next)">&gt;</button>
                </div>
            </div>
            <div v-if="intId" class="form-control" style="width: 6rem; flex-shrink: 0;">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="strVigencia" disabled>
            </div>
            <div v-if="intId" class="form-control" style="width: auto;">
                <label class="form-label">Estado:</label>
                <span :class="['badge', estados[strEstado]?.clase ?? 'badge-success']">{{ estados[strEstado]?.nombre ?? 'Aprobado' }}</span>
            </div>
            <div class="form-control w-fill">
                <label class="form-label text-nowrap">Fecha de registro<span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" class="text-center" v-model="objForm.date">
            </div>
            <div class="form-control w-fill">
                <label class="form-label text-nowrap">Fecha de inicio:</label>
                <input type="date" class="text-center" v-model="objForm.startDate">
            </div>
            <div class="form-control w-fill">
                <label class="form-label text-nowrap">Fecha de terminación:</label>
                <input type="date" class="text-center" :value="strFechaTerminacion" disabled>
            </div>
            <div class="form-control w-fill">
                <label class="form-label">CDP<span class="text-danger fw-bolder">*</span>:</label>
                <input v-if="!intId" type="text" class="colordobleclik text-center" title="Doble clic para buscar el CDP" :value="objForm.cdp || ''" @dblclick="abrirCdps()" readonly>
                <input v-else type="text" class="text-center" :value="objForm.cdp" disabled>
            </div>
            <div class="form-control" style="width: auto;">
                <label for="esAdicion" class="form-label text-nowrap">¿Es adición?</label>
                <div class="d-flex justify-center">
                    <label for="esAdicion" class="form-switch"><input type="checkbox" id="esAdicion" v-model="objForm.isAddition" @change="cambiarAdicion()"><span></span></label>
                </div>
            </div>
            <div v-show="objForm.isAddition" class="form-control w-10">
                <label class="form-label text-nowrap">Consecutivo principal<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="colordobleclik text-center" title="Doble clic para buscar el registro principal" :value="objForm.principalNumber" @dblclick="abrirPrincipales()" readonly>
            </div>
            <div class="form-control" style="width: auto;">
                <label for="esReserva" class="form-label text-nowrap">¿Es reserva?</label>
                <div class="d-flex justify-center">
                    <label for="esReserva" class="form-switch"><input type="checkbox" id="esReserva" v-model="objForm.isReserve"><span></span></label>
                </div>
            </div>
        </div>
        <div class="d-flex align-items-end">
            <div class="form-control w-fill">
                <label class="form-label">Contrato de gobernación:</label>
                <select v-model="objForm.governmentType">
                    <option v-for="tipo in arrTiposGobernacion" :key="tipo.id" :value="tipo.id">{{ tipo.code }}-{{ tipo.name }}</option>
                </select>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Tipo documento:</label>
                <select v-model="objForm.documentType">
                    <option :value="0"></option>
                    <option :value="1">Tipo de contrato</option>
                    <option :value="2">Acto administrativo</option>
                </select>
            </div>
            <div v-if="objForm.documentType == 1" class="form-control w-15">
                <label class="form-label">Tipo de contrato:</label>
                <select v-model="objForm.contractType">
                    <option :value="0">Seleccione</option>
                    <option v-for="tipo in arrTiposContrato" :key="tipo.value" :value="tipo.value">{{ tipo.label }}</option>
                </select>
            </div>
            <div v-if="objForm.documentType == 1" class="form-control w-10">
                <label class="form-label text-nowrap">Número contrato<span v-show="!objForm.isReserve" class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-center" v-model="objForm.contractNumber" maxlength="100">
            </div>
            <div v-if="objForm.documentType == 2" class="form-control w-10">
                <label class="form-label text-nowrap">Acto administrativo<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-center" v-model="objForm.actNumber" inputmode="numeric">
            </div>
            <div v-if="objForm.documentType == 2" class="form-control w-10">
                <label class="form-label text-nowrap">Fecha acto adm.<span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" class="text-center" v-model="objForm.actDate">
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Objeto<span class="text-danger fw-bolder">*</span>:</label>
                <textarea class="form-textarea resize-vertical" rows="2" v-model="objForm.purpose" maxlength="800"></textarea>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-10">
                <label class="form-label">Tercero<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="colordobleclik" title="Doble clic para buscar el tercero" v-model="objForm.thirdParty" @change="getTercero('tercero')" @dblclick="abrirTerceros('tercero')" autocomplete="off">
            </div>
            <div class="form-control w-fill">
                <label class="form-label">Nombre:</label>
                <div class="d-flex align-items-center">
                    <input type="text" :value="objForm.thirdPartyName" disabled>
                    <a href="#" class="btn btn-primary btn-sm ms-1 d-flex align-items-center" :style="{ flexShrink: 0, opacity: objForm.thirdPartyName ? 1 : 0.5, pointerEvents: objForm.thirdPartyName ? 'auto' : 'none' }"
                        title="Editar el tercero en otra pestaña" @click.prevent="editarTercero()">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="18" height="18" fill="currentColor"><path d="M200-200h57l391-391-57-57-391 391v57Zm-80 80v-170l528-527q12-11 26.5-17t30.5-6q16 0 31 6t26 18l55 56q12 11 17.5 26t5.5 30q0 16-5.5 30.5T817-647L290-120H120Zm640-584-56-56 56 56Zm-141 85-28-29 57 57-29-28Z"/></svg>
                    </a>
                </div>
            </div>
            <div class="form-control w-35">
                <label class="form-label">Cuenta bancaria<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="colordobleclik" title="Doble clic para escoger la cuenta del tercero" :value="objForm.bankAccount" @dblclick="abrirCuentas()" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-10">
                <label class="form-label">Supervisor:</label>
                <input type="text" class="colordobleclik" title="Doble clic para buscar el supervisor" v-model="objForm.supervisor" @change="getTercero('supervisor')" @dblclick="abrirTerceros('supervisor')" autocomplete="off">
            </div>
            <div class="form-control w-fill">
                <label class="form-label">Nombre del supervisor:</label>
                <input type="text" :value="objForm.supervisorName" disabled>
            </div>
            <div class="form-control w-35">
                <label class="form-label">Área (cargo del supervisor):</label>
                <input type="text" :value="objForm.supervisorPost" disabled>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-10">
                <label class="form-label text-nowrap">Cesión de contrato:</label>
                <input type="text" class="colordobleclik" title="Doble clic para buscar el tercero" v-model="objForm.assignee" @change="getTercero('cesion')" @dblclick="abrirTerceros('cesion')" autocomplete="off">
            </div>
            <div class="form-control w-fill">
                <label class="form-label">Nombre del cesionario:</label>
                <input type="text" :value="objForm.assigneeName" disabled>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-10">
                <label class="form-label">PAA:</label>
                <input type="text" class="text-center" :value="objForm.procurementPlan" disabled>
            </div>
            <div class="form-control w-fill">
                <label class="form-label">Modalidad:</label>
                <input type="text" :value="objForm.procurementMethod" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Valor contrato<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-right" v-model="strValor" @input="formatearValor()" inputmode="decimal">
            </div>
            <div class="form-control w-10">
                <label class="form-label text-nowrap">Duración (meses)<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-center" v-model="objForm.months" inputmode="decimal">
            </div>
            <div class="form-control w-10">
                <label class="form-label text-nowrap">Duración (días)<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-center" v-model="objForm.days" inputmode="numeric">
            </div>
            <div class="form-control w-10">
                <label class="form-label">Garantías:</label>
                <select v-model="objForm.guarantees">
                    <option value="">Seleccione</option>
                    <option value="S">Sí</option>
                    <option value="N">No</option>
                </select>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Forma de pago<span class="text-danger fw-bolder">*</span>:</label>
                <textarea class="form-textarea resize-vertical" rows="2" v-model="objForm.paymentTerms"></textarea>
            </div>
        </div>
        <div class="d-flex align-items-end">
            <div class="form-control w-15">
                <label class="form-label text-nowrap">Tipo contratación SECOP:</label>
                <select v-model="objForm.secopType">
                    <option v-for="tipo in arrTiposSecop" :key="tipo.id" :value="tipo.id">{{ tipo.code }}-{{ tipo.name }}</option>
                </select>
            </div>
            <div class="form-control w-fill">
                <label class="form-label">URL SECOP:</label>
                <div class="d-flex">
                    <input type="text" v-model="objForm.secopUrl" maxlength="255">
                    <a v-if="intId && strUrlGuardada" :href="strUrlGuardada" target="_blank" rel="noopener" class="btn btn-primary text-white ms-1 text-nowrap">Ver contrato</a>
                </div>
            </div>
            <div class="form-control w-10">
                <label class="form-label text-nowrap">Código SECOP<span v-show="objForm.documentType != 2 && !objForm.isReserve" class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="objForm.secopCode" maxlength="100">
            </div>
            <div class="form-control w-10">
                <label class="form-label">Ingresa almacén:</label>
                <select v-model="objForm.goesToWarehouse">
                    <option value="N">No ingresa</option>
                    <option value="S">Sí ingresa</option>
                </select>
            </div>
        </div>

        <template v-if="objForm.goesToWarehouse == 'N'">
            <h2 class="titulos m-0">Items</h2>
            <div class="d-flex align-items-end">
                <div class="form-control w-fill">
                    <label class="form-label">Descripción<span class="text-danger fw-bolder">*</span>:</label>
                    <input type="text" v-model="objItem.description" maxlength="300">
                </div>
                <div class="form-control w-10">
                    <label class="form-label text-nowrap">Unidad de medida<span class="text-danger fw-bolder">*</span>:</label>
                    <input type="text" class="text-center" v-model="objItem.unit" maxlength="50">
                </div>
                <div class="form-control w-10">
                    <label class="form-label">Cantidad<span class="text-danger fw-bolder">*</span>:</label>
                    <input type="text" class="text-center" v-model="objItem.quantity" inputmode="decimal">
                </div>
                <div class="form-control w-10">
                    <label class="form-label text-nowrap">Valor unitario<span class="text-danger fw-bolder">*</span>:</label>
                    <input type="text" class="text-right" v-model="objItem.unitValue" inputmode="decimal">
                </div>
                <div class="form-control w-10">
                    <label class="form-label">Subtotal:</label>
                    <input type="text" class="text-right" :value="'$' + $formatNumber(subtotal(objItem))" disabled>
                </div>
                <div class="form-control justify-end" style="width: auto; flex-shrink: 0;">
                    <button type="button" class="btn btn-primary text-nowrap" @click="agregarItem(false)">Agregar item</button>
                </div>
            </div>
            <div class="table-responsive" style="height: auto; max-height: 250px;">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th style="width: 1%;">No</th>
                            <th>Descripción</th>
                            <th>Unidad de medida</th>
                            <th>Valor unitario</th>
                            <th>Cantidad</th>
                            <th>Subtotal</th>
                            <th style="width: 1%;">Eliminar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item, index) in objForm.items" :key="index">
                            <td class="text-center">{{ index + 1 }}</td>
                            <td>{{ item.description }}</td>
                            <td class="text-center">{{ item.unit }}</td>
                            <td class="text-right">${{ $formatNumber(item.unit_value) }}</td>
                            <td class="text-center">{{ item.quantity }}</td>
                            <td class="text-right">${{ $formatNumber(subtotal(item)) }}</td>
                            <td class="text-center"><button type="button" class="btn btn-danger btn-sm" @click="objForm.items.splice(index, 1)">x</button></td>
                        </tr>
                        <tr v-if="!objForm.items.length">
                            <td colspan="7" class="text-center">No hay items agregados.</td>
                        </tr>
                        <tr class="fw-bold bg-gray">
                            <td colspan="5" class="text-right">Total:</td>
                            <td class="text-right">${{ $formatNumber(total(objForm.items)) }}</td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <template v-else>
            <h2 class="titulos m-0">Artículos de almacén</h2>
            <div class="d-flex flex-wrap align-items-end">
                <div class="form-control" style="width: auto;">
                    <button type="button" class="btn btn-primary btn-sm" @click="descargarPlantilla()">Descargar plantilla</button>
                </div>
                <div class="form-control w-35">
                    <input type="file" ref="plantilla" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                </div>
                <div class="form-control" style="width: auto;">
                    <button type="button" class="btn btn-primary btn-sm" @click="cargarPlantilla()">Cargar plantilla</button>
                </div>
            </div>
            <div class="d-flex align-items-end">
                <div class="form-control w-10">
                    <label class="form-label text-nowrap">Código artículo<span class="text-danger fw-bolder">*</span>:</label>
                    <input type="text" class="colordobleclik text-center" title="Doble clic para buscar el artículo" :value="objArticulo.article_code" @dblclick="abrirArticulos()" readonly>
                </div>
                <div class="form-control w-fill">
                    <label class="form-label">Descripción:</label>
                    <input type="text" :value="objArticulo.description" disabled>
                </div>
                <div class="form-control w-10">
                    <label class="form-label">Unidad:</label>
                    <input type="text" class="text-center" :value="objArticulo.unit" disabled>
                </div>
                <div class="form-control w-10">
                    <label class="form-label">Cantidad<span class="text-danger fw-bolder">*</span>:</label>
                    <input type="text" class="text-center" v-model="objArticulo.quantity" inputmode="decimal">
                </div>
                <div class="form-control w-10">
                    <label class="form-label text-nowrap">Valor unitario<span class="text-danger fw-bolder">*</span>:</label>
                    <input type="text" class="text-right" v-model="objArticulo.unitValue" inputmode="decimal">
                </div>
                <div class="form-control w-10">
                    <label class="form-label">Subtotal:</label>
                    <input type="text" class="text-right" :value="'$' + $formatNumber(subtotal(objArticulo))" disabled>
                </div>
                <div class="form-control justify-end" style="width: auto; flex-shrink: 0;">
                    <button type="button" class="btn btn-primary text-nowrap" @click="agregarItem(true)">Agregar artículo</button>
                </div>
            </div>
            <div class="table-responsive" style="height: auto; max-height: 250px;">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th style="width: 1%;">No</th>
                            <th>Código artículo</th>
                            <th>Descripción</th>
                            <th>Unidad de medida</th>
                            <th>Cantidad</th>
                            <th>Valor unitario</th>
                            <th>Subtotal</th>
                            <th style="width: 1%;">Eliminar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(articulo, index) in objForm.articles" :key="index">
                            <td class="text-center">{{ index + 1 }}</td>
                            <td class="text-center">{{ articulo.article_code }}</td>
                            <td>{{ articulo.description }}</td>
                            <td class="text-center">{{ articulo.unit }}</td>
                            <td class="text-center">{{ articulo.quantity }}</td>
                            <td class="text-right">${{ $formatNumber(articulo.unit_value) }}</td>
                            <td class="text-right">${{ $formatNumber(subtotal(articulo)) }}</td>
                            <td class="text-center"><button type="button" class="btn btn-danger btn-sm" @click="objForm.articles.splice(index, 1)">x</button></td>
                        </tr>
                        <tr v-if="!objForm.articles.length">
                            <td colspan="8" class="text-center">No hay artículos agregados.</td>
                        </tr>
                        <tr class="fw-bold bg-gray">
                            <td colspan="6" class="text-right">Total:</td>
                            <td class="text-right">${{ $formatNumber(total(objForm.articles)) }}</td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </div>
    </div>

    <div v-for="etapa in ['precontractual', 'contractual', 'postcontractual']" :key="etapa" v-show="strTab == etapa">
        <h2 class="titulos m-0">Anexos {{ etapa }}es</h2>
        <div class="table-responsive" style="height: auto;">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th style="width: 40%;">Documento</th>
                        <th>Archivo nuevo (PDF)</th>
                        <th style="width: 1%;" class="text-nowrap">Actual</th>
                    </tr>
                </thead>
                <tbody>
                    <template v-for="documento in arrDocumentos.filter((d) => d.stage == etapa)" :key="documento.key">
                        <tr v-if="!documento.many">
                            <td>{{ documento.label }}</td>
                            <td><input type="file" accept="application/pdf,.pdf" :key="documento.key + intArchivos" @change="elegirArchivo(documento.key, $event)"></td>
                            <td class="text-center">
                                <div v-if="objArchivos[documento.key]?.[0]" class="d-flex align-items-center justify-center" style="gap: 4px;">
                                    <a v-if="objArchivos[documento.key][0].url" :href="objArchivos[documento.key][0].url" target="_blank" rel="noopener" class="btn btn-primary btn-sm text-white text-nowrap">Archivo actual</a>
                                    <button type="button" class="btn btn-danger btn-sm text-nowrap" title="Eliminar el archivo guardado" @click="cambiarArchivo('eliminar', documento, objArchivos[documento.key][0])">Eliminar</button>
                                </div>
                                <a v-if="arrHistorial[documento.key]?.length" href="#" class="btn btn-white btn-sm text-nowrap mt-1 d-inline-block" @click.prevent="objHistorial = documento">Historial ({{ arrHistorial[documento.key].length }})</a>
                            </td>
                        </tr>
                        <tr v-else>
                            <td>{{ documento.label }} <small class="fw-normal">(varios archivos)</small></td>
                            <td colspan="2">
                                <div v-for="(archivo, index) in objArchivos[documento.key] ?? []" :key="'g' + index" class="d-flex align-items-center" style="gap: 6px; margin-bottom: 4px;">
                                    <a v-if="archivo.url" :href="archivo.url" target="_blank" rel="noopener" class="btn btn-primary btn-sm text-white text-nowrap">Ver</a>
                                    <span>{{ archivo.name }}</span>
                                    <button type="button" class="btn btn-danger btn-sm" title="Eliminar el archivo guardado" @click="cambiarArchivo('eliminar', documento, archivo)">Eliminar</button>
                                </div>
                                <div v-for="(pendiente, index) in objPendientes[documento.key] ?? []" :key="'p' + index" class="d-flex align-items-center" style="gap: 6px; margin-bottom: 4px;">
                                    <span class="badge badge-warning">Sin guardar</span>
                                    <span>{{ pendiente.name }} ({{ pendiente.file.name }})</span>
                                    <button type="button" class="btn btn-danger btn-sm" title="Quitar" @click="quitarPendiente(documento.key, index)">x</button>
                                </div>
                                <div class="d-flex align-items-center" style="gap: 6px;">
                                    <div class="form-control m-0" style="flex: 1 1 0;">
                                        <input type="text" v-model="objNombresNuevos[documento.key]" maxlength="200" placeholder="Nombre del documento">
                                    </div>
                                    <div class="form-control m-0" style="flex: 1 1 0;">
                                        <input type="file" accept="application/pdf,.pdf" :key="documento.key + intArchivos" :ref="'archivo_' + documento.key">
                                    </div>
                                    <button type="button" class="btn btn-primary btn-sm text-nowrap" style="flex-shrink: 0;" @click="agregarPendiente(documento.key)">Agregar archivo</button>
                                </div>
                                <a v-if="arrHistorial[documento.key]?.length" href="#" class="btn btn-white btn-sm text-nowrap mt-1 d-inline-block" @click.prevent="objHistorial = documento">Historial ({{ arrHistorial[documento.key].length }})</a>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
    </fieldset>

    <div v-if="intId" v-show="strTab == 'minuta'">
        <h2 class="titulos m-0">Generación de minuta de contrato</h2>
        <p class="ms-2">Se generan con los datos guardados del registro y las plantillas cargadas por la entidad.</p>
        <div class="d-flex flex-wrap">
            <div class="form-control" style="width: auto;">
                <button type="button" class="btn btn-primary" @click="descargarDocumento('minuta')">Generar minuta</button>
            </div>
            <div class="form-control" style="width: auto;">
                <button type="button" class="btn btn-success" @click="descargarDocumento('acta-inicio')">Descargar acta de inicio</button>
            </div>
        </div>
    </div>

    <div v-if="intId" v-show="strTab == 'adiciones'">
        <h2 class="titulos m-0">Adiciones del contrato</h2>
        <div class="table-responsive" style="height: auto;">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th style="width: 1%;">Consecutivo</th>
                        <th style="width: 1%;">CDP</th>
                        <th style="width: 45%;">Objeto</th>
                        <th class="text-nowrap">Valor</th>
                        <th style="width: 1%;">Fecha de creación</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="adicion in arrAdiciones" :key="adicion.id" class="cursor-pointer" title="Doble clic para abrir la adición" @dblclick="irA(adicion.id)">
                        <td class="text-center">{{ adicion.number }}</td>
                        <td class="text-center">{{ adicion.cdp }}</td>
                        <td>{{ adicion.purpose }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(adicion.value) }}</td>
                        <td class="text-center">{{ adicion.linkedOn }}</td>
                    </tr>
                    <tr class="fw-bold bg-gray">
                        <td colspan="3" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(arrAdiciones.reduce((suma, adicion) => suma + adicion.value, 0)) }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    </div>
