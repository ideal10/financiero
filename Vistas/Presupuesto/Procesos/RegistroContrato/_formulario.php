<?php
/**
 * El formulario de Crear y Editar, armado en paneles. Arriba, las partes del
 * registro y, al editar, el consecutivo con sus flechas. En "Información
 * general": los datos en cinco pasos, a la derecha el resumen con lo que
 * falta para guardar y, debajo, los items o artículos. En las demás partes,
 * los anexos de cada etapa, la minuta y las adiciones. Antes van las
 * ventanas de búsqueda (CDP, terceros, cuentas, registro principal,
 * artículos) y el historial de anexos. Estilos: "Pantallas en paneles", "RP
 * básico" y "Registro de contratos" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/RegistroContrato/registro_contrato_formulario.js.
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
                                <tr v-for="cdp in arrModal" :key="cdp.fiscalYear + '-' + cdp.number" class="cursor-pointer" title="Clic para escoger el CDP" @click="elegirCdp(cdp)">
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
                                <tr v-for="registro in arrModal" :key="registro.id" class="cursor-pointer" title="Clic para escoger el registro principal" @click="elegirPrincipal(registro)">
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
                                <tr v-for="articulo in arrModal" :key="articulo.code" class="cursor-pointer" title="Clic para escoger el artículo" @click="elegirArticulo(articulo)">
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
                                <tr v-for="cuenta in arrModal" :key="cuenta.number" class="cursor-pointer" title="Clic para escoger la cuenta" @click="elegirCuenta(cuenta)">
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
                                <tr v-for="tercero in arrModal" :key="tercero.document" class="cursor-pointer" title="Clic para escoger el tercero" @click="elegirTercero(tercero.document)">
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

    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">
            <template v-if="intId && strEstado == 'N'">El registro está anulado: solo se puede consultar e imprimir.</template>
            <template v-else-if="blnBloqueado">Solo puede consultar e imprimir el registro.</template>
            <template v-else-if="intId">Cambie los datos o los anexos y guarde. El PDF, la minuta y el acta usan lo guardado.</template>
            <template v-else>Escoja el CDP: trae el objeto, el valor y los datos de su solicitud. El consecutivo se asigna al guardar.</template>
        </p>
        <estado-formulario v-if="!blnBloqueado" :modo="intId ? 'edicion' : 'creacion'" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="contrato-barra">
        <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Partes del registro">
            <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strTab == 'general' }" :aria-checked="strTab == 'general'" @click="strTab = 'general'"><strong>Información general</strong></button>
            <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strTab == 'precontractual' }" :aria-checked="strTab == 'precontractual'" @click="strTab = 'precontractual'"><strong>Precontractual{{ contarAnexos('precontractual') }}</strong></button>
            <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strTab == 'contractual' }" :aria-checked="strTab == 'contractual'" @click="strTab = 'contractual'"><strong>Contractual{{ contarAnexos('contractual') }}</strong></button>
            <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strTab == 'postcontractual' }" :aria-checked="strTab == 'postcontractual'" @click="strTab = 'postcontractual'"><strong>Postcontractual{{ contarAnexos('postcontractual') }}</strong></button>
            <button v-if="intId" type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strTab == 'minuta' }" :aria-checked="strTab == 'minuta'" @click="strTab = 'minuta'"><strong>Minuta</strong></button>
            <button v-if="intId && !objForm.isAddition && arrAdiciones.length" type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strTab == 'adiciones' }" :aria-checked="strTab == 'adiciones'" @click="strTab = 'adiciones'"><strong>Adiciones ({{ arrAdiciones.length }})</strong></button>
        </div>
        <div v-if="intId" class="encabezado-acto">
            <span class="campo-navegacion">
                <button type="button" class="btn btn-primary btn-sm" title="Registro anterior" :disabled="!objVecinos.previous" @click="irA(objVecinos.previous)">&lt;</button>
                <strong class="contrato-barra__numero" title="Consecutivo">Nº {{ intNumero }}</strong>
                <button type="button" class="btn btn-primary btn-sm" title="Registro siguiente" :disabled="!objVecinos.next" @click="irA(objVecinos.next)">&gt;</button>
            </span>
            <span class="panel-formulario__etiqueta">Vigencia {{ strVigencia }}</span>
            <span :class="['badge', estados[strEstado]?.clase ?? 'badge-success']">{{ estados[strEstado]?.nombre ?? 'Aprobado' }}</span>
        </div>
    </div>

    <?php /* Solo esta parte se desplaza: el título y las partes del registro quedan a la vista. */ ?>
    <div class="page-scroll-body">
    <fieldset :disabled="blnBloqueado" class="contrato-campos">
    <div v-show="strTab == 'general'" class="pantalla-paneles">
        <div class="paneles-formulario">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Registro de contrato o resolución</h2>
                    <span v-if="strFechaTerminacion" class="panel-formulario__etiqueta" title="Fecha de inicio más la duración">Termina el {{ fechaDmy(strFechaTerminacion) }}</span>
                </header>

                <p class="panel-formulario__paso"><span>1</span>CDP y fechas</p>
                <div class="panel-formulario__rejilla">
                    <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objForm.cdp, 'selector-catalogo--bloqueado': blnBloqueado || intId }" role="button" tabindex="0"
                        :aria-disabled="Boolean(blnBloqueado || intId)" @click="abrirCdps()" @keydown.enter.prevent="abrirCdps()" @keydown.space.prevent="abrirCdps()">
                        <span class="selector-catalogo__etiqueta">CDP<span class="text-danger">*</span></span>
                        <span v-if="objForm.cdp" class="selector-catalogo__valor"><strong>Nº {{ objForm.cdp }}{{ objForm.cdpFiscalYear ? ' de ' + objForm.cdpFiscalYear : '' }}</strong>{{ objForm.purpose }}</span>
                        <span v-else class="selector-catalogo__vacio">Clic para buscar el CDP</span>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="contrato-fecha">Fecha de registro<span class="text-danger">*</span></label>
                        <input id="contrato-fecha" type="date" v-model="objForm.date">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="contrato-inicio">Fecha de inicio</label>
                        <input id="contrato-inicio" type="date" v-model="objForm.startDate">
                    </div>
                    <div class="contrato-marcas">
                        <label class="contrato-marca" for="esAdicion"><span class="form-switch"><input type="checkbox" id="esAdicion" v-model="objForm.isAddition" @change="cambiarAdicion()"><span></span></span>Es adición</label>
                        <label class="contrato-marca" for="esReserva"><span class="form-switch"><input type="checkbox" id="esReserva" v-model="objForm.isReserve"><span></span></span>Es reserva</label>
                    </div>
                    <template v-if="objForm.isAddition">
                    <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objForm.principalNumber, 'selector-catalogo--bloqueado': blnBloqueado }" role="button" tabindex="0"
                        :aria-disabled="Boolean(blnBloqueado)" @click="abrirPrincipales()" @keydown.enter.prevent="abrirPrincipales()" @keydown.space.prevent="abrirPrincipales()">
                        <span class="selector-catalogo__etiqueta">Registro principal<span class="text-danger">*</span></span>
                        <span v-if="objForm.principalNumber" class="selector-catalogo__valor"><strong>Nº {{ objForm.principalNumber }}</strong>El registro que esta adición extiende</span>
                        <span v-else class="selector-catalogo__vacio">{{ objForm.cdp ? 'Clic para buscar el registro que extiende' : 'Escoja primero el CDP' }}</span>
                    </div>
                    </template>
                </div>

                <p class="panel-formulario__paso"><span>2</span>Contrato o acto</p>
                <div class="panel-formulario__rejilla">
                    <div class="form-control">
                        <span class="form-label">Se soporta con</span>
                        <div class="segmentado" role="radiogroup" aria-label="Se soporta con">
                            <button v-for="(nombre, codigo) in { 1: 'Contrato', 2: 'Acto adm.' }" :key="codigo" type="button" role="radio" :aria-checked="objForm.documentType == codigo"
                                :class="{ 'segmentado--activo': objForm.documentType == codigo }" :title="codigo == 2 ? 'Acto administrativo' : ''" @click="objForm.documentType = Number(codigo)">{{ nombre }}</button>
                        </div>
                    </div>
                    <template v-if="objForm.documentType == 1">
                        <div class="form-control">
                            <label class="form-label" for="contrato-tipo">Tipo de contrato</label>
                            <select id="contrato-tipo" v-model="objForm.contractType">
                                <option :value="0">Seleccione</option>
                                <option v-for="tipo in arrTiposContrato" :key="tipo.value" :value="tipo.value">{{ tipo.label }}</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="contrato-numero">Número de contrato<span v-show="!objForm.isReserve" class="text-danger">*</span></label>
                            <input id="contrato-numero" type="text" v-model="objForm.contractNumber" maxlength="100">
                        </div>
                    </template>
                    <template v-if="objForm.documentType == 2">
                        <div class="form-control">
                            <label class="form-label" for="contrato-acto">Número del acto<span class="text-danger">*</span></label>
                            <input id="contrato-acto" type="text" v-model="objForm.actNumber" inputmode="numeric">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="contrato-fecha-acto">Fecha del acto<span class="text-danger">*</span></label>
                            <input id="contrato-fecha-acto" type="date" v-model="objForm.actDate">
                        </div>
                    </template>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="contrato-gobernacion">Contrato de gobernación</label>
                        <select id="contrato-gobernacion" v-model="objForm.governmentType">
                            <option v-for="tipo in arrTiposGobernacion" :key="tipo.id" :value="tipo.id">{{ tipo.code }}-{{ tipo.name }}</option>
                        </select>
                    </div>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="contrato-objeto">Objeto<span class="text-danger">*</span></label>
                        <textarea id="contrato-objeto" class="form-textarea resize-vertical" rows="3" v-model="objForm.purpose" maxlength="800" placeholder="Se copia del CDP y se puede cambiar"></textarea>
                    </div>
                </div>

                <p class="panel-formulario__paso"><span>3</span>Contratista y supervisor</p>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-doble">
                        <label class="form-label" for="contrato-tercero">Tercero<span class="text-danger">*</span></label>
                        <div class="contrato-persona">
                            <input id="contrato-tercero" type="text" class="colordobleclik" placeholder="Documento" title="Escriba el documento, o doble clic para buscarlo" v-model="objForm.thirdParty" @change="getTercero('tercero')" @dblclick="abrirTerceros('tercero')" autocomplete="off">
                            <button type="button" class="btn btn-white" title="Buscar por documento o nombre" @click="abrirTerceros('tercero')">Buscar</button>
                            <input type="text" :value="objForm.thirdPartyName" :title="objForm.thirdPartyName" aria-label="Nombre" disabled>
                            <button type="button" class="btn btn-white" title="Editar el tercero en otra pestaña" :disabled="!objForm.thirdPartyName" @click="editarTercero()">Editar</button>
                        </div>
                    </div>
                    <div class="selector-catalogo " :class="{ 'selector-catalogo--elegido': objForm.bankAccount, 'selector-catalogo--bloqueado': blnBloqueado }" role="button" tabindex="0"
                        :aria-disabled="Boolean(blnBloqueado)" @click="abrirCuentas()" @keydown.enter.prevent="abrirCuentas()" @keydown.space.prevent="abrirCuentas()">
                        <span class="selector-catalogo__etiqueta">Cuenta bancaria<span class="text-danger">*</span></span>
                        <span v-if="objForm.bankAccount" class="selector-catalogo__valor"><strong>{{ objForm.bankAccount }}</strong></span>
                        <span v-else class="selector-catalogo__vacio">{{ objForm.thirdPartyName ? 'Clic para escogerla' : 'Escoja primero el tercero' }}</span>
                    </div>
                    <div class="form-control campo-doble">
                        <label class="form-label" for="contrato-supervisor">Supervisor</label>
                        <div class="contrato-persona">
                            <input id="contrato-supervisor" type="text" class="colordobleclik" placeholder="Documento" title="Escriba el documento, o doble clic para buscarlo" v-model="objForm.supervisor" @change="getTercero('supervisor')" @dblclick="abrirTerceros('supervisor')" autocomplete="off">
                            <button type="button" class="btn btn-white" title="Buscar por documento o nombre" @click="abrirTerceros('supervisor')">Buscar</button>
                            <input type="text" :value="objForm.supervisorName" :title="objForm.supervisorName" aria-label="Nombre" disabled>
                        </div>
                    </div>
                    <div class="form-control">
                        <span class="form-label">Área (cargo del supervisor)</span>
                        <input type="text" :value="objForm.supervisorPost" :title="objForm.supervisorPost" aria-label="Área" disabled>
                    </div>
                    <div class="form-control campo-doble">
                        <label class="form-label" for="contrato-cesion">Cesión de contrato</label>
                        <div class="contrato-persona">
                            <input id="contrato-cesion" type="text" class="colordobleclik" placeholder="Documento" title="Escriba el documento, o doble clic para buscarlo" v-model="objForm.assignee" @change="getTercero('cesion')" @dblclick="abrirTerceros('cesion')" autocomplete="off">
                            <button type="button" class="btn btn-white" title="Buscar por documento o nombre" @click="abrirTerceros('cesion')">Buscar</button>
                            <input type="text" :value="objForm.assigneeName" :title="objForm.assigneeName" aria-label="Nombre" disabled>
                        </div>
                    </div>
                </div>

                <p class="panel-formulario__paso"><span>4</span>Valor, plazo y pago</p>
                <div class="panel-formulario__rejilla contrato-plazo">
                    <div class="form-control">
                        <label class="form-label" for="contrato-valor">Valor del contrato<span class="text-danger">*</span></label>
                        <input id="contrato-valor" type="text" class="text-right" v-model="strValor" @input="formatearValor()" inputmode="decimal" placeholder="0.00">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="contrato-meses">Meses<span class="text-danger">*</span></label>
                        <input id="contrato-meses" type="text" class="text-center" v-model="objForm.months" inputmode="decimal">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="contrato-dias">Días<span class="text-danger">*</span></label>
                        <input id="contrato-dias" type="text" class="text-center" v-model="objForm.days" inputmode="numeric">
                    </div>
                    <div class="form-control">
                        <span class="form-label">Garantías</span>
                        <div class="segmentado" role="radiogroup" aria-label="Garantías">
                            <button v-for="(nombre, codigo) in { S: 'Sí', N: 'No' }" :key="codigo" type="button" role="radio" :aria-checked="objForm.guarantees == codigo"
                                :class="{ 'segmentado--activo': objForm.guarantees == codigo }" @click="objForm.guarantees = codigo">{{ nombre }}</button>
                        </div>
                    </div>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="contrato-pago">Forma de pago<span class="text-danger">*</span></label>
                        <textarea id="contrato-pago" class="form-textarea resize-vertical" rows="2" v-model="objForm.paymentTerms"></textarea>
                    </div>
                </div>

                <p class="panel-formulario__paso"><span>5</span>SECOP</p>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-doble">
                        <label class="form-label" for="contrato-secop-tipo">Tipo de contratación</label>
                        <select id="contrato-secop-tipo" v-model="objForm.secopType">
                            <option v-for="tipo in arrTiposSecop" :key="tipo.id" :value="tipo.id">{{ tipo.code }}-{{ tipo.name }}</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="contrato-secop-codigo">Código<span v-show="objForm.documentType != 2 && !objForm.isReserve" class="text-danger">*</span></label>
                        <input id="contrato-secop-codigo" type="text" v-model="objForm.secopCode" maxlength="100">
                    </div>
                    <div class="form-control campo-ancho">
                        <label class="form-label" for="contrato-secop-url">URL</label>
                        <div class="contrato-persona">
                            <input id="contrato-secop-url" type="text" v-model="objForm.secopUrl" maxlength="255" placeholder="Enlace del proceso en SECOP">
                            <a v-if="intId && strUrlGuardada" :href="strUrlGuardada" target="_blank" rel="noopener" class="btn btn-white">Ver contrato</a>
                        </div>
                    </div>
                </div>
            </section>

            <section class="panel-formulario rp-basico__resumen">
                <header class="panel-formulario__encabezado">
                    <h2>Resumen</h2>
                    <span v-if="listaItems.length" class="panel-formulario__contador">{{ listaItems.length }} {{ objForm.goesToWarehouse == 'S' ? (listaItems.length == 1 ? 'artículo' : 'artículos') : (listaItems.length == 1 ? 'item' : 'items') }}</span>
                </header>
                <div class="resumen-modificacion">
                    <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--completa': Number(objForm.value) > 0 }">
                        <span>Valor del contrato</span>
                        <strong>${{ $formatNumber(objForm.value) }}</strong>
                    </div>
                    <div class="resumen-modificacion__cifra">
                        <span>Total de {{ objForm.goesToWarehouse == 'S' ? 'los artículos' : 'los items' }}</span>
                        <strong>${{ $formatNumber(total(listaItems)) }}</strong>
                    </div>
                </div>
                <dl class="datos-rubro datos-rubro--fondo">
                    <div class="datos-rubro__completo"><dt>Plan de adquisiciones</dt><dd>{{ objForm.procurementPlan || '—' }}</dd></div>
                    <div class="datos-rubro__completo"><dt>Modalidad</dt><dd>{{ objForm.procurementMethod || '—' }}</dd></div>
                </dl>
                <template v-if="!blnBloqueado">
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <p v-if="strSinLlenar" class="celda-secundaria m-0">Sin llenar: {{ strSinLlenar }}. El sistema deja guardar sin eso.</p>
<?php if (!empty($data['botones']['guardar']['mostrar'])) { ?>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">{{ intId ? 'Guardar cambios' : 'Guardar registro' }}</button>
<?php } ?>
                </template>
            </section>
        </div>

        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>{{ objForm.goesToWarehouse == 'S' ? 'Artículos de almacén' : 'Items del contrato' }}</h2>
                <div class="segmentado contrato-items__tipo" role="radiogroup" aria-label="¿Ingresa al almacén?">
                    <button v-for="(nombre, codigo) in { N: 'No ingresa al almacén', S: 'Ingresa al almacén' }" :key="codigo" type="button" role="radio" :aria-checked="objForm.goesToWarehouse == codigo"
                        :class="{ 'segmentado--activo': objForm.goesToWarehouse == codigo }" @click="objForm.goesToWarehouse = codigo">{{ nombre }}</button>
                </div>
            </header>
            <template v-if="objForm.goesToWarehouse == 'N'">
                <div v-if="!blnBloqueado" class="contrato-items__nuevo">
                    <div class="form-control contrato-items__descripcion">
                        <label class="form-label" for="item-descripcion">Descripción<span class="text-danger">*</span></label>
                        <input id="item-descripcion" type="text" v-model="objItem.description" maxlength="300">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="item-unidad">Unidad de medida<span class="text-danger">*</span></label>
                        <input id="item-unidad" type="text" v-model="objItem.unit" maxlength="50">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="item-cantidad">Cantidad<span class="text-danger">*</span></label>
                        <input id="item-cantidad" type="text" class="text-right" v-model="objItem.quantity" inputmode="decimal">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="item-valor">Valor unitario<span class="text-danger">*</span></label>
                        <input id="item-valor" type="text" class="text-right" v-model="objItem.unitValue" inputmode="decimal" @keyup.enter="agregarItem(false)">
                    </div>
                    <div class="contrato-items__subtotal"><span class="celda-secundaria">Subtotal</span><strong>${{ $formatNumber(subtotal(objItem)) }}</strong></div>
                    <button type="button" class="btn btn-primary" @click="agregarItem(false)">Agregar item</button>
                </div>
                <div v-if="!objForm.items.length" class="panel-formulario__vacio">
                    <strong>Sin items</strong>
                    <span>Llene los datos y pulse «Agregar item».</span>
                </div>
                <div v-else class="cdp-buscar__contenedor">
                    <table class="table table-hover fw-normal cdp-tabla">
                        <thead>
                            <tr>
                                <th class="text-center">No.</th><th>Descripción</th><th class="text-center">Unidad</th><th class="text-right">Cantidad</th>
                                <th class="text-right">Valor unitario</th><th class="text-right">Subtotal</th><th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in objForm.items" :key="index">
                                <td class="text-center">{{ index + 1 }}</td>
                                <td>{{ item.description }}</td>
                                <td class="text-center">{{ item.unit }}</td>
                                <td class="text-right">{{ item.quantity }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(item.unit_value) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(subtotal(item)) }}</td>
                                <td class="text-center"><button type="button" class="btn btn-danger btn-sm" title="Quitar de la lista" @click="objForm.items.splice(index, 1)">Quitar</button></td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="5" class="text-right">Total</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(total(objForm.items)) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </template>
            <template v-else>
                <div v-if="!blnBloqueado" class="contrato-items__nuevo">
                    <div class="selector-catalogo contrato-items__articulo" :class="{ 'selector-catalogo--elegido': objArticulo.article_code, 'selector-catalogo--bloqueado': blnBloqueado }" role="button" tabindex="0"
                        :aria-disabled="Boolean(blnBloqueado)" @click="abrirArticulos()" @keydown.enter.prevent="abrirArticulos()" @keydown.space.prevent="abrirArticulos()">
                        <span class="selector-catalogo__etiqueta">Artículo<span class="text-danger">*</span></span>
                        <span v-if="objArticulo.article_code" class="selector-catalogo__valor"><strong>{{ objArticulo.article_code }}</strong>{{ objArticulo.description }} · {{ objArticulo.unit }}</span>
                        <span v-else class="selector-catalogo__vacio">Clic para buscar el artículo</span>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="item-cantidad">Cantidad<span class="text-danger">*</span></label>
                        <input id="item-cantidad" type="text" class="text-right" v-model="objArticulo.quantity" inputmode="decimal">
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="item-valor">Valor unitario<span class="text-danger">*</span></label>
                        <input id="item-valor" type="text" class="text-right" v-model="objArticulo.unitValue" inputmode="decimal" @keyup.enter="agregarItem(true)">
                    </div>
                    <div class="contrato-items__subtotal"><span class="celda-secundaria">Subtotal</span><strong>${{ $formatNumber(subtotal(objArticulo)) }}</strong></div>
                    <button type="button" class="btn btn-primary" @click="agregarItem(true)">Agregar artículo</button>
                </div>
                <div v-if="!objForm.articles.length" class="panel-formulario__vacio">
                    <strong>Sin artículos</strong>
                    <span>Búsquelos uno por uno o cárguelos con la plantilla de Excel.</span>
                </div>
                <div v-else class="cdp-buscar__contenedor">
                    <table class="table table-hover fw-normal cdp-tabla">
                        <thead>
                            <tr>
                                <th class="text-center">No.</th><th class="text-center">Código</th><th>Descripción</th><th class="text-center">Unidad</th><th class="text-right">Cantidad</th>
                                <th class="text-right">Valor unitario</th><th class="text-right">Subtotal</th><th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in objForm.articles" :key="index">
                                <td class="text-center">{{ index + 1 }}</td>
                                <td class="text-center">{{ item.article_code }}</td>
                                <td>{{ item.description }}</td>
                                <td class="text-center">{{ item.unit }}</td>
                                <td class="text-right">{{ item.quantity }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(item.unit_value) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(subtotal(item)) }}</td>
                                <td class="text-center"><button type="button" class="btn btn-danger btn-sm" title="Quitar de la lista" @click="objForm.articles.splice(index, 1)">Quitar</button></td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="6" class="text-right">Total</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(total(objForm.articles)) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div v-if="!blnBloqueado" class="panel-formulario__pie">
                    <span class="celda-secundaria">Para cargar muchos artículos: descargue la plantilla, llénela y cárguela. Reemplaza la lista.</span>
                    <div class="contrato-items__plantilla">
                        <button type="button" class="btn btn-white" @click="descargarPlantilla()">Descargar plantilla</button>
                        <input type="file" ref="plantilla" aria-label="Plantilla llena" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet">
                        <button type="button" class="btn btn-primary" @click="cargarPlantilla()">Cargar plantilla</button>
                    </div>
                </div>
            </template>
        </section>
    </div>

    <section v-for="etapa in ['precontractual', 'contractual', 'postcontractual']" :key="etapa" v-show="strTab == etapa" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Anexos {{ etapa }}es</h2>
            <span v-if="intNuevosArchivos" class="badge badge-warning">{{ intNuevosArchivos }} sin guardar</span>
        </header>
        <p class="celda-secundaria m-0">Solo PDF. Los archivos nuevos se suben al guardar el registro; eliminar o restaurar tiene efecto de una vez.</p>
        <div class="overflow-auto">
            <table class="table fw-normal cdp-tabla contrato-anexos">
                <thead>
                    <tr><th>Documento</th><th>Guardado</th><th>Archivo nuevo</th></tr>
                </thead>
                <tbody>
                    <tr v-for="documento in arrDocumentos.filter((d) => d.stage == etapa)" :key="documento.key">
                        <td>{{ documento.label }}<div v-if="documento.many" class="celda-secundaria">Admite varios archivos</div></td>
                        <td>
                            <div v-for="archivo in documento.many ? objArchivos[documento.key] ?? [] : (objArchivos[documento.key] ?? []).slice(0, 1)" :key="archivo.file" class="contrato-anexos__archivo">
                                <span v-if="documento.many">{{ archivo.name }}</span>
                                <a v-if="archivo.url" :href="archivo.url" target="_blank" rel="noopener">{{ documento.many ? 'Ver' : 'Ver archivo' }}</a>
                                <button type="button" class="btn btn-danger btn-sm" title="Eliminar el archivo guardado; se puede restaurar" @click="cambiarArchivo('eliminar', documento, archivo)">Eliminar</button>
                            </div>
                            <span v-if="!objArchivos[documento.key]?.length" class="celda-secundaria">Sin archivo</span>
                            <button v-if="arrHistorial[documento.key]?.length" type="button" class="btn btn-white btn-sm" @click="objHistorial = documento">Historial ({{ arrHistorial[documento.key].length }})</button>
                        </td>
                        <td>
                            <input v-if="!documento.many" type="file" accept="application/pdf,.pdf" :aria-label="documento.label" :key="documento.key + intArchivos" @change="elegirArchivo(documento.key, $event)">
                            <template v-else>
                                <div v-for="(pendiente, index) in objPendientes[documento.key] ?? []" :key="'p' + index" class="contrato-anexos__archivo">
                                    <span class="badge badge-warning">Sin guardar</span>
                                    <span>{{ pendiente.name }} ({{ pendiente.file.name }})</span>
                                    <button type="button" class="btn btn-danger btn-sm" title="Quitar de la lista" @click="quitarPendiente(documento.key, index)">Quitar</button>
                                </div>
                                <div v-if="!blnBloqueado" class="contrato-anexos__nuevo">
                                    <div class="form-control"><input type="text" v-model="objNombresNuevos[documento.key]" maxlength="200" placeholder="Nombre del documento" aria-label="Nombre del documento"></div>
                                    <input type="file" accept="application/pdf,.pdf" :aria-label="documento.label" :key="documento.key + intArchivos" :ref="'archivo_' + documento.key">
                                    <button type="button" class="btn btn-primary btn-sm" @click="agregarPendiente(documento.key)">Agregar archivo</button>
                                </div>
                            </template>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
    </fieldset>

    <section v-if="intId" v-show="strTab == 'minuta'" class="panel-formulario">
        <header class="panel-formulario__encabezado"><h2>Minuta y acta de inicio</h2></header>
        <p class="celda-secundaria m-0">Se generan en Word con los datos guardados del registro y las plantillas cargadas por la entidad.</p>
        <div class="contrato-documentos">
            <button type="button" class="btn btn-primary" :disabled="isLoading" @click="descargarDocumento('minuta')">Generar minuta</button>
            <button type="button" class="btn btn-primary" :disabled="isLoading" @click="descargarDocumento('acta-inicio')">Descargar acta de inicio</button>
        </div>
    </section>

    <section v-if="intId" v-show="strTab == 'adiciones'" class="panel-formulario">
        <header class="panel-formulario__encabezado"><h2>Adiciones del contrato <span class="panel-formulario__contador">{{ arrAdiciones.length }}</span></h2></header>
        <div class="overflow-auto">
            <table class="table table-hover fw-normal cdp-tabla">
                <thead>
                    <tr><th class="text-center">Consecutivo</th><th class="text-center">Fecha</th><th class="text-center">CDP</th><th>Objeto</th><th class="text-right">Valor</th></tr>
                </thead>
                <tbody>
                    <tr v-for="adicion in arrAdiciones" :key="adicion.id" title="Doble clic para abrir la adición" @dblclick="irA(adicion.id)">
                        <td class="text-center"><a href="#" class="fw-bold" title="Abrir la adición" @click.prevent="irA(adicion.id)" @dblclick.stop>{{ adicion.number }}</a></td>
                        <td class="text-center text-nowrap">{{ adicion.linkedOn }}</td>
                        <td class="text-center">{{ adicion.cdp }}</td>
                        <td>{{ adicion.purpose }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(adicion.value) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="4" class="text-right">Total</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(arrAdiciones.reduce((suma, adicion) => suma + adicion.value, 0)) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
    </div>
