<?php headerAdmin($data); ?>
    <div v-if="objRetencion">
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Código:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Retención anterior">&lt;</button>
                    <input type="text" class="text-center" v-model="strCodigoVer" @keyup.enter="irA(strCodigoVer)" @change="irA(strCodigoVer)">
                    <button type="button" class="btn btn-primary" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Retención siguiente">&gt;</button>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label">Nombre:</label>
                <input type="text" :value="objRetencion.name" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Valor de retención:</label>
                <input type="text" class="text-right" :value="objRetencion.value" readonly>
            </div>
        </div>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Tipo:</label>
                <input type="text" class="text-center" :value="objRetencion.type_label" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Destino:</label>
                <input type="text" class="text-center" :value="objRetencion.destination_label" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Terceros:</label>
                <input type="text" class="text-center" :value="objRetencion.third_parties ? 'Sí' : 'No'" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">IVA:</label>
                <input type="text" class="text-center" :value="objRetencion.vat ? 'Sí' : 'No'" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Nómina:</label>
                <input type="text" class="text-center" :value="objRetencion.payroll ? 'Sí' : 'No'" readonly>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Estado:</label>
                <div class="d-flex align-items-center gap-2" style="height: 1.8rem;">
                    <span class="badge" :class="objRetencion.status == 'S' ? 'badge-success' : 'badge-danger'">{{ objRetencion.status_label }}</span>
<?php if ($data['puede_editar']) { ?>
                    <button type="button" class="btn btn-sm btn-primary" @click="editar(objRetencion.code)">Editar</button>
<?php } ?>
                </div>
            </div>
        </div>
        <h2 class="titulos m-0 mt-2">Detalle</h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Concepto causación</th>
                        <th>Concepto ingreso</th>
                        <th>Concepto SGR</th>
                        <th>Cuenta CCPET</th>
                        <th>Sección presupuestal</th>
                        <th>Fuente</th>
                        <th>Cuenta clasificadora</th>
                        <th>Destino</th>
                        <th>Porcentaje</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="linea in objRetencion.lines" :key="linea.id">
                        <td>{{ etiqueta(linea.causation, linea.stored.causation) }}</td>
                        <td>{{ etiqueta(linea.income, linea.stored.income) }}</td>
                        <td>{{ etiqueta(linea.sgr, linea.stored.sgr) }}</td>
                        <td>{{ etiqueta(linea.account, linea.stored.account) }}</td>
                        <td>{{ etiqueta(linea.section, linea.stored.section) }}</td>
                        <td>{{ etiqueta(linea.source, linea.stored.source) }}</td>
                        <td>{{ etiqueta(linea.classifier_account, linea.stored.classifier_account) }}</td>
                        <td class="text-center">{{ linea.destination_label }}</td>
                        <td class="text-right">{{ linea.percentage }}%</td>
                    </tr>
                    <tr v-if="!objRetencion.lines.length">
                        <td colspan="9" class="text-center">La retención no tiene detalle.</td>
                    </tr>
                    <tr v-else class="fw-bold bg-gray">
                        <td colspan="8" class="text-right">Total:</td>
                        <td class="text-right">{{ objRetencion.percentage_total }}%</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
<?php footerAdmin($data); ?>
