<?php headerAdmin($data); ?>
    <div v-if="objRecaudo">
        <div v-if="isEditable" class="d-flex align-items-center" style="margin: 4px 0;">
            <estado-formulario modo="edicion" :cambios="hayCambios" style="margin-left: auto;"></estado-formulario>
        </div>
        <div class="d-flex">
            <div class="form-control w-25">
                <label class="form-label">No. recaudo:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="goTo(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }">&lt;</button>
                    <input type="text" class="text-center" v-model="intRecaudo" @change="goTo(intRecaudo)">
                    <button type="button" class="btn btn-primary" @click="goTo(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }">&gt;</button>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" :value="objRecaudo.fiscal_year" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha:</label>
                <input type="text" :value="formatDate(objRecaudo.date)" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Liquidación:</label>
                <input type="text" :value="objRecaudo.settlement" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Medio de pago:</label>
                <input type="text" :value="objRecaudo.payment_medium" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Estado:</label>
                <span class="badge" :class="objRecaudo.status == 'S' ? 'badge-success' : 'badge-danger'">{{ objRecaudo.status_label }}</span>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-25">
                <label class="form-label">Tercero:</label>
                <input type="text" :value="objRecaudo.third_party" readonly>
            </div>
            <div class="form-control">
                <label class="form-label">Nombre:</label>
                <input type="text" :value="objRecaudo.third_party_name" readonly>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto:</label>
                <input type="text" :value="objRecaudo.concept" readonly>
            </div>
        </div>

        <h2 class="titulos m-0">Banco</h2>
        <p v-if="objRecaudo.change_blocker" class="text-danger fw-bold m-0 mb-2">{{ objRecaudo.change_blocker }}</p>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Cuenta bancaria<span v-if="isEditable" class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objForm.cuenta" :disabled="!isEditable">
                    <option value="">Seleccione...</option>
                    <option v-if="objRecaudo.account && !arrCuentas.some((cuenta) => cuenta.account === objRecaudo.account)" :value="objRecaudo.account">
                        {{ objRecaudo.bank_account_number || objRecaudo.account }}{{ objRecaudo.bank_name ? ' - ' + objRecaudo.bank_name : '' }} - Cuenta {{ objRecaudo.account }} ({{ objRecaudo.bank_name ? 'inactiva' : 'no registrada' }})
                    </option>
                    <option v-for="cuenta in arrCuentas" :key="cuenta.account" :value="cuenta.account">
                        {{ cuenta.number }} - {{ cuenta.bank }} - Cuenta {{ cuenta.type }}
                    </option>
                </select>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor:</label>
                <input type="text" class="text-right" :value="$formatNumber(objRecaudo.value)" readonly>
            </div>
        </div>
        <div v-if="isEditable" class="d-flex">
            <div class="form-control">
                <label class="form-label">Causa del cambio<span class="text-danger fw-bolder">*</span>:</label>
                <textarea class="resize-vertical" rows="2" v-model="objForm.causa"></textarea>
            </div>
        </div>

        <template v-if="objRecaudo.changes.length">
            <h2 class="titulos m-0">Cambios anteriores</h2>
            <div class="table-responsive" style="height: auto">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th>Fecha</th>
                            <th>Usuario</th>
                            <th>Cuenta anterior</th>
                            <th>Cuenta nueva</th>
                            <th>Causa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(cambio, index) in objRecaudo.changes" :key="index">
                            <td class="text-center">{{ formatDateTime(cambio.changed_at) }}</td>
                            <td>{{ cambio.user }}</td>
                            <td>{{ cambio.previous_bank_account_number }}</td>
                            <td>{{ cambio.new_bank_account_number }}</td>
                            <td>{{ cambio.reason }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <h2 class="titulos m-0">Detalle recaudo transferencia</h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Código</th>
                        <th>Ingreso</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(item, index) in objRecaudo.items" :key="index">
                        <td class="text-center">{{ item.code }}</td>
                        <td>{{ item.name }}</td>
                        <td class="text-right">{{ $formatNumber(item.value) }}</td>
                    </tr>
                    <tr class="fw-bold">
                        <td colspan="2" class="text-right">Total:</td>
                        <td class="text-right">{{ $formatNumber(objRecaudo.items_total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <p v-else-if="strError" class="text-danger fw-bold">{{ strError }}</p>
<?php footerAdmin($data); ?>
