<?php headerAdmin($data); ?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '0' ?>" ref="isEditable">
    <template v-if="objSuperavit">
        <div class="d-flex justify-end align-items-center barra-estado" style="padding: 0 8px;">
            <estado-formulario v-if="isEditable" modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
        <div v-show="!isCabeceraOculta">
            <div class="d-flex flex-wrap">
                <div class="form-control w-15">
                    <label class="form-label">Consecutivo:</label>
                    <div class="d-flex">
                        <button type="button" class="btn btn-primary" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Superávit anterior">&lt;</button>
                        <input type="text" class="text-center" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                        <button type="button" class="btn btn-primary" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Superávit siguiente">&gt;</button>
                    </div>
                </div>
                <div class="form-control w-15">
                    <label class="form-label">Fecha<span v-if="isEditable" class="text-danger fw-bolder">*</span>:</label>
                    <input v-if="isEditable" type="date" v-model="strFecha">
                    <input v-else type="text" class="text-center" :value="fechaCorta(objSuperavit.date)" disabled>
                </div>
                <div class="form-control w-15">
                    <label class="form-label">Vigencia:</label>
                    <input type="text" class="text-center" :value="objSuperavit.fiscal_year" disabled>
                </div>
                <div class="form-control w-15">
                    <label class="form-label">Estado:</label>
                    <div class="d-flex align-items-center" style="height: 1.8rem;">
                        <span class="badge" :class="objSuperavit.status == 'S' ? 'badge-success' : 'badge-danger'">{{ objSuperavit.status_label }}</span>
                    </div>
                </div>
                <div class="form-control w-25" style="margin-left: auto;">
                    <label class="form-label">Valor total:</label>
                    <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(isEditable ? totalEdicion : objSuperavit.total)" disabled>
                </div>
            </div>
            <div class="d-flex">
                <div class="form-control">
                    <label class="form-label">Acuerdo:</label>
                    <input type="text" :value="objSuperavit.agreement + ' - ' + objSuperavit.agreement_name" :title="objSuperavit.agreement_name" disabled>
                </div>
            </div>
            <div class="d-flex">
                <div class="form-control">
                    <label class="form-label">Concepto<span v-if="isEditable" class="text-danger fw-bolder">*</span>:</label>
                    <textarea class="form-textarea" rows="2" v-model="strConcepto" maxlength="200" :disabled="!isEditable"></textarea>
                </div>
            </div>
        </div>
        <div class="filters-edge" :class="{ 'filters-edge-folded': isCabeceraOculta }">
            <button type="button" class="filters-handle" @click="isCabeceraOculta = !isCabeceraOculta" :title="isCabeceraOculta ? 'Mostrar la cabecera' : 'Recoger la cabecera'" :aria-label="isCabeceraOculta ? 'Mostrar la cabecera' : 'Recoger la cabecera'" :aria-expanded="String(!isCabeceraOculta)">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
            </button>
        </div>
        <h2 class="titulos m-0">Ingresos<span v-if="objSuperavit.lines.length">: {{ objSuperavit.lines.length }} {{ objSuperavit.lines.length == 1 ? 'línea' : 'líneas' }}</span></h2>
        <div class="table-responsive">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Rubro</th>
                        <th>Fuente</th>
                        <th class="text-nowrap">Vigencia del gasto</th>
                        <th class="text-nowrap">Cuin/Bienes/Servicios</th>
                        <th>Clasificador</th>
                        <th v-if="isEditable" class="text-nowrap">Valor adicionado</th>
                        <th class="text-nowrap" style="width: 18%;">Valor ingresos</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="linea in objSuperavit.lines" :key="linea.id">
                        <td>{{ linea.account }}</td>
                        <td>{{ linea.source }}</td>
                        <td class="text-center">{{ linea.expense_validity }}</td>
                        <td>{{ linea.classifier }}</td>
                        <td>{{ linea.surplus_classifier }}</td>
                        <template v-if="isEditable">
                            <td class="text-right text-nowrap">${{ $formatNumber(objTopes[linea.id] ?? linea.value) }}</td>
                            <td>
                                <div class="form-control p-0">
                                    <input type="text" class="text-right" inputmode="decimal" autocomplete="off" :value="pesos(linea.typed)" @input="escribirPesos($event, linea)" :class="{ 'text-danger fw-bold': fueraDeRango(linea.typed, objTopes[linea.id] ?? linea.value) }" :title="'Entre $0.00 y $' + $formatNumber(objTopes[linea.id] ?? linea.value)">
                                </div>
                            </td>
                        </template>
                        <td v-else class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                    </tr>
                    <tr v-if="!objSuperavit.lines.length">
                        <td :colspan="isEditable ? 7 : 6" class="text-center">El superávit no tiene ingresos.</td>
                    </tr>
                </tbody>
                <tfoot v-if="objSuperavit.lines.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                    <tr class="fw-bold bg-gray">
                        <td colspan="5" class="text-right">Total:</td>
                        <td v-if="isEditable" class="text-right text-nowrap">${{ $formatNumber(totalTopes) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(isEditable ? totalEdicion : objSuperavit.lines_total) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </template>
    <p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
    <p v-else class="text-center fw-normal">Cargando…</p>
<?php footerAdmin($data); ?>
