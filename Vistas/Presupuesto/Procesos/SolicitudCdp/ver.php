<?php headerAdmin($data); ?>
    <input type="hidden" ref="vigencia" value="<?= htmlspecialchars((string) $data['vigencia'], ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" ref="consecutivo" value="<?= (int) $data['consecutivo'] ?>">

    <div v-if="blnPuedeGuardar && objSolicitud.number" class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
        <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
    </div>
    <h2 class="titulos m-0">Solicitud de certificado de disponibilidad presupuestal</h2>
    <div v-if="objSolicitud.number" class="d-flex flex-wrap">
        <div class="form-control" style="flex: 1 1 0; min-width: 9rem;">
            <label class="form-label">Número:</label>
            <div class="d-flex align-items-center">
                <button type="button" class="btn btn-sm btn-white me-1" title="Anterior" :disabled="!objSolicitud.previous" @click="ir(objSolicitud.previous)">&lt;</button>
                <input type="text" class="text-center" v-model="strNumero" @change="ir(Number(strNumero))" inputmode="numeric">
                <button type="button" class="btn btn-sm btn-white ms-1" title="Siguiente" :disabled="!objSolicitud.next" @click="ir(objSolicitud.next)">&gt;</button>
            </div>
        </div>
        <div class="form-control" style="flex: 1 1 0; min-width: 9rem;">
            <label class="form-label">Fecha solicitud<span class="text-danger fw-bolder">*</span></label>
            <input type="date" class="text-center" v-model="objEdicion.request_date" :readonly="!blnPuedeGuardar">
        </div>
        <div class="form-control" style="flex: 1 1 0; min-width: 9rem;">
            <label class="form-label">Fecha de vencimiento</label>
            <input type="date" class="text-center" :value="strVencimiento" readonly>
        </div>
        <div class="form-control" style="flex: 2 1 0; min-width: 12rem;">
            <label class="form-label">Área solicitante</label>
            <input type="text" readonly :value="objSolicitud.areaName">
        </div>
        <div class="form-control" style="flex: 0.8 1 0; min-width: 7rem;">
            <label class="form-label">Estado</label>
            <div><span :class="['badge', estados[objSolicitud.status]?.clase ?? 'badge-warning']">{{ estados[objSolicitud.status]?.nombre ?? objSolicitud.status }}</span></div>
        </div>
        <div class="form-control" style="flex: 0.8 1 0; min-width: 6rem;">
            <label class="form-label">CDP</label>
            <div><a v-if="objSolicitud.cdp" :href="urlCdp">{{ objSolicitud.cdp }}</a><span v-else>—</span></div>
        </div>
    </div>
    <div v-if="objSolicitud.number" class="d-flex flex-wrap">
        <div class="form-control" style="flex: 1 1 0; min-width: 8rem;">
            <label class="form-label">Código PAA</label>
            <input type="text" class="text-center" readonly :value="objSolicitud.procurement.code || 'NO APLICA'">
        </div>
        <div class="form-control" style="flex: 3 1 0; min-width: 14rem;">
            <label class="form-label">Plan de adquisiciones</label>
            <input type="text" readonly :value="objSolicitud.procurement.description + (objSolicitud.procurement.method ? ' · ' + objSolicitud.procurement.method : '')">
        </div>
        <div class="form-control" style="flex: 1.3 1 0; min-width: 10rem;">
            <label class="form-label">Tipo de presupuesto</label>
            <input type="text" readonly :value="tiposPresupuesto[objSolicitud.budgetType] ?? objSolicitud.budgetType">
        </div>
        <div v-if="objSolicitud.expenseType" class="form-control" style="flex: 2 1 0; min-width: 12rem;">
            <label class="form-label">Tipo de gasto</label>
            <input type="text" readonly :value="objSolicitud.expenseType + ' - ' + objSolicitud.expenseTypeName">
        </div>
        <div v-if="objSolicitud.sector" class="form-control" style="flex: 1.5 1 0; min-width: 10rem;">
            <label class="form-label">Sector</label>
            <input type="text" readonly :value="objSolicitud.sector + ' - ' + objSolicitud.sectorName">
        </div>
        <div class="form-control" style="flex: 1.5 1 0; min-width: 10rem;">
            <label class="form-label">{{ objSolicitud.documentType == 2 ? 'Acto administrativo' : 'Tipo de contrato' }}</label>
            <input type="text" readonly :value="objSolicitud.documentType == 2 ? objSolicitud.actNumber + ' del ' + dmy(objSolicitud.actDate) : (tiposContrato[objSolicitud.contractType] ?? '')">
        </div>
    </div>
    <div v-if="objSolicitud.number" class="d-flex flex-wrap">
        <div class="form-control" style="flex: 4 1 0; min-width: 16rem;">
            <label class="form-label">Objeto<span class="text-danger fw-bolder">*</span></label>
            <textarea rows="2" v-model="objEdicion.purpose" :readonly="!blnPuedeGuardar"></textarea>
        </div>
        <div class="form-control" style="flex: 1 1 0; min-width: 10rem;">
            <label class="form-label">Valor solicitud</label>
            <input type="text" class="text-right" readonly :value="'$' + $formatNumber(totalLineas)">
        </div>
    </div>

    <template v-if="objSolicitud.number">
        <h2 class="titulos m-0 mt-2">Cuenta CCPET y clasificadores complementarios</h2>
        <div class="nav-tabs p-1">
            <div :class="['nav-item', strTab === 'actual' ? 'active' : '']" @click="strTab = 'actual'">Vigencia actual</div>
            <div :class="['nav-item', strTab === 'futuras' ? 'active' : '']" @click="strTab = 'futuras'">Vigencias futuras</div>
        </div>
        <div v-show="strTab === 'actual'">
            <p v-if="blnPuedeGuardar && !blnPuedeEditarRubros && strMotivoRubros" class="m-0 mb-1 text-secondary">
                Los rubros no se pueden cambiar: {{ strMotivoRubros }}
            </p>
            <editor-lineas v-model="objEdicion.lines" :catalogos="objCatalogos" :tipo-presupuesto="objSolicitud.budgetType" :tipo-gasto="objSolicitud.expenseType"
                :sector="objSolicitud.sector" :solicitud="objSolicitud.id" :editable="blnPuedeEditarRubros"></editor-lineas>
        </div>
        <div v-show="strTab === 'futuras'">
            <vigencias-futuras v-model="objEdicion.future_years" :editable="blnPuedeGuardar"></vigencias-futuras>
        </div>
    </template>
    <p v-else-if="!isLoading" class="text-center mt-4">{{ strError }}</p>
<?php footerAdmin($data); ?>
