<?php headerAdmin($data); ?>
    <modal-lista v-if="blnModalPaa" titulo="Plan anual de adquisiciones" :filas="arrPaa" :columnas="columnasPaa" @elegir="elegirPaa" @cerrar="blnModalPaa = false">
    </modal-lista>

    <div class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <h2 class="titulos m-0">Solicitud de certificado de disponibilidad presupuestal</h2>
    <div class="d-flex flex-wrap">
        <div class="form-control" style="flex: 1 1 0; min-width: 9rem;">
            <label class="form-label">Fecha solicitud<span class="text-danger fw-bolder">*</span></label>
            <input type="date" class="text-center" v-model="objSolicitud.request_date" :min="strFechaMinima">
        </div>
        <div class="form-control" style="flex: 1 1 0; min-width: 9rem;">
            <label class="form-label">Fecha de vencimiento</label>
            <input type="date" class="text-center" :value="strVencimiento" readonly>
        </div>
        <div class="form-control" style="flex: 2 1 0; min-width: 12rem;">
            <label class="form-label">Área solicitante<span class="text-danger fw-bolder">*</span></label>
            <select v-model="objSolicitud.area">
                <option value="">Seleccione</option>
                <option v-for="area in objCatalogos.areas" :key="area.code" :value="area.code">{{ area.name }}</option>
            </select>
        </div>
        <div class="form-control" style="flex: 1 1 0; min-width: 8rem;">
            <label class="form-label">Código PAA<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="text-center colordobleclik" readonly :value="objPaa ? objPaa.code || 'NO APLICA' : ''" placeholder="Doble clic" @dblclick="blnModalPaa = true">
        </div>
        <div class="form-control" style="flex: 3 1 0; min-width: 14rem;">
            <label class="form-label">Plan de adquisiciones</label>
            <input type="text" readonly :value="objPaa ? objPaa.description + (objPaa.method ? ' · ' + objPaa.method : '') : ''">
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control" style="flex: 1.3 1 0; min-width: 11rem;">
            <label class="form-label">Tipo de presupuesto<span class="text-danger fw-bolder">*</span></label>
            <select v-model="objSolicitud.budget_type" @change="cambiarTipoPresupuesto()">
                <option value="">Seleccione</option>
                <option v-for="(nombre, codigo) in tiposPresupuesto" :key="codigo" :value="codigo">{{ nombre }}</option>
            </select>
        </div>
        <div v-if="requiereTipoGasto" class="form-control" style="flex: 2 1 0; min-width: 12rem;">
            <label class="form-label">Tipo de gasto<span class="text-danger fw-bolder">*</span></label>
            <select v-model="objSolicitud.expense_type">
                <option value="">Seleccione</option>
                <option v-for="tipo in arrTiposGasto" :key="tipo.code" :value="tipo.code">{{ tipo.code }} - {{ tipo.name }}</option>
            </select>
        </div>
        <div v-if="['2', '3'].includes(objSolicitud.budget_type)" class="form-control" style="flex: 1.5 1 0; min-width: 10rem;">
            <label class="form-label">Sector<span v-if="objSolicitud.budget_type === '2'" class="text-danger fw-bolder">*</span></label>
            <input type="text" readonly :value="objSolicitud.sector ? objSolicitud.sector + ' - ' + strNombreSector : ''" placeholder="Lo toma del rubro de inversión">
        </div>
        <div class="form-control" style="flex: 1.3 1 0; min-width: 10rem;">
            <label class="form-label">Contrato / Act. Adm<span class="text-danger fw-bolder">*</span></label>
            <select v-model="objSolicitud.document_type">
                <option value="1">Contrato</option>
                <option value="2">Acto administrativo</option>
            </select>
        </div>
        <div v-if="objSolicitud.document_type === '1'" class="form-control" style="flex: 1.5 1 0; min-width: 10rem;">
            <label class="form-label">Tipo de contrato<span class="text-danger fw-bolder">*</span></label>
            <select v-model="objSolicitud.contract_type">
                <option value="">Seleccione</option>
                <option v-for="(nombre, codigo) in tiposContrato" :key="codigo" :value="codigo">{{ nombre }}</option>
            </select>
        </div>
        <template v-else>
            <div class="form-control" style="flex: 1 1 0; min-width: 7rem;">
                <label class="form-label">Número acto<span class="text-danger fw-bolder">*</span></label>
                <input type="text" class="text-center" v-model="objSolicitud.act_number" inputmode="numeric">
            </div>
            <div class="form-control" style="flex: 1 1 0; min-width: 9rem;">
                <label class="form-label">Fecha acto<span class="text-danger fw-bolder">*</span></label>
                <input type="date" class="text-center" v-model="objSolicitud.act_date">
            </div>
        </template>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control" style="flex: 4 1 0; min-width: 16rem;">
            <label class="form-label">Objeto<span class="text-danger fw-bolder">*</span></label>
            <textarea rows="2" v-model="objSolicitud.purpose"></textarea>
        </div>
        <div class="form-control" style="flex: 1 1 0; min-width: 10rem;">
            <label class="form-label">Valor solicitud<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="text-right" :value="objSolicitud.requested_value" @input="objSolicitud.requested_value = enMiles($event)" inputmode="decimal" placeholder="0.00">
            <small v-if="arrLineas.length && diferencia !== 0" class="text-danger">Difiere del total de los rubros en ${{ $formatNumber(diferencia) }}</small>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Cuenta CCPET y clasificadores complementarios</h2>
    <div class="nav-tabs p-1">
        <div :class="['nav-item', strTab === 'actual' ? 'active' : '']" @click="strTab = 'actual'">Vigencia actual</div>
        <div :class="['nav-item', strTab === 'futuras' ? 'active' : '']" @click="strTab = 'futuras'">Vigencias futuras</div>
    </div>
    <div v-show="strTab === 'actual'">
        <editor-lineas v-model="arrLineas" :catalogos="objCatalogos" :tipo-presupuesto="objSolicitud.budget_type" :tipo-gasto="objSolicitud.expense_type"
            :sector="objSolicitud.sector" @sector="elegirSector"></editor-lineas>
    </div>
    <div v-show="strTab === 'futuras'">
        <vigencias-futuras v-model="objVigencias"></vigencias-futuras>
    </div>
<?php footerAdmin($data); ?>
