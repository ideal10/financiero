<?php
$isPayroll = ! empty($data['nomina']);
headerAdmin($data);
?>
    <div v-if="objEgreso">
        <div v-if="isEditable" class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
        <div class="d-flex">
            <div class="form-control w-25">
                <label class="form-label">No. egreso:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="goTo(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }">&lt;</button>
                    <input type="text" class="text-center" v-model="intEgreso" @change="goTo(intEgreso)">
                    <button type="button" class="btn btn-primary" @click="goTo(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }">&gt;</button>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" :value="objEgreso.fiscal_year" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha:</label>
                <input type="text" :value="formatDate(objEgreso.date)" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label"><?= $isPayroll ? 'Nómina' : 'Orden de pago' ?>:</label>
                <input type="text" :value="objEgreso.payment_order" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Estado:</label>
                <span class="badge" :class="objEgreso.status == 'S' ? 'badge-success' : 'badge-danger'">{{ objEgreso.status == 'S' ? 'Activo' : 'Anulado' }}</span>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-25">
                <label class="form-label">Tercero:</label>
                <input type="text" :value="objEgreso.third_party" readonly>
            </div>
            <div class="form-control">
                <label class="form-label">Nombre:</label>
                <input type="text" :value="objEgreso.third_party_name" readonly>
            </div>
            <?php if (! $isPayroll) { ?>
            <div class="form-control w-25">
                <label class="form-label">Cuenta del tercero:</label>
                <input type="text" :value="objEgreso.third_party_bank_account" readonly>
            </div>
            <?php } ?>
        </div>

        <h2 class="titulos m-0">{{ objEgreso.change ? 'Pago actual' : 'Pago' }}</h2>
        <p v-if="objEgreso.change_blocker" class="text-danger fw-bold m-0 mb-2">{{ objEgreso.change_blocker }}</p>
        <p v-else-if="!['Cheque', 'Transferencia'].includes(objEgreso.stored_method)" class="fw-bold m-0 mb-2">
            Este egreso está registrado como pago por {{ objEgreso.stored_method.toLowerCase() }} (cuenta {{ objEgreso.account }}). Seleccione la forma de pago y la cuenta bancaria a la que se cambia.
        </p>
        <div class="d-flex">
            <div class="form-control w-15">
                <label class="form-label">Forma de pago<span v-if="isEditable" class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objForm.forma_pago" :disabled="!isEditable" @change="checkAccount()">
                    <option value="cheque">Cheque</option>
                    <option value="transferencia">Transferencia</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label">Cuenta bancaria<span v-if="isEditable" class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objForm.cuenta" :disabled="!isEditable">
                    <option value="">Seleccione...</option>
                    <option v-for="cuenta in cuentasDisponibles" :key="cuenta.account" :value="cuenta.account">
                        {{ cuenta.number }} - {{ cuenta.bank }} - Cuenta {{ cuenta.type }}
                    </option>
                </select>
            </div>
            <div class="form-control w-25">
                <label class="form-label">{{ objForm.forma_pago == 'transferencia' ? 'No. transferencia' : 'No. cheque' }}:</label>
                <input type="text" v-model="objForm.referencia" :readonly="!isEditable">
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Causa del cambio<span v-if="isEditable" class="text-danger fw-bolder">*</span>:</label>
                <textarea class="resize-vertical" rows="2" v-model="objForm.causa" :readonly="!isEditable"></textarea>
            </div>
        </div>

        <template v-if="objEgreso.change">
            <h2 class="titulos m-0">Pago anterior</h2>
            <div class="d-flex">
                <div class="form-control w-15">
                    <label class="form-label">Forma de pago:</label>
                    <input type="text" :value="objEgreso.change.previous_method" readonly>
                </div>
                <div class="form-control">
                    <label class="form-label">Cuenta bancaria:</label>
                    <input type="text" :value="accountLabel(objEgreso.change.previous_account, objEgreso.change.previous_bank_account_number)" readonly>
                </div>
                <div class="form-control w-25">
                    <label class="form-label">No. cheque / transferencia:</label>
                    <input type="text" :value="objEgreso.change.previous_reference" readonly>
                </div>
            </div>
            <div class="d-flex">
                <div class="form-control w-15">
                    <label class="form-label">Fecha del cambio:</label>
                    <input type="text" :value="formatDate(objEgreso.change.changed_on)" readonly>
                </div>
                <div class="form-control w-25">
                    <label class="form-label">Usuario:</label>
                    <input type="text" :value="objEgreso.change.user" readonly>
                </div>
            </div>
        </template>

        <?php if ($isPayroll) { ?>
        <div class="d-flex">
            <div class="form-control w-25">
                <label class="form-label">Valor a pagar:</label>
                <input type="text" class="text-right" :value="$formatNumber(objEgreso.payable)" readonly>
            </div>
        </div>

        <h2 class="titulos m-0">Detalle egreso nómina</h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Tipo</th>
                        <th>Tercero</th>
                        <th>Cuenta</th>
                        <th>Nombre cuenta</th>
                        <th>CC</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(item, index) in objEgreso.items" :key="index">
                        <td class="text-center">{{ item.type }}</td>
                        <td>{{ item.third_party }} - {{ item.third_party_name }}</td>
                        <td>{{ item.account }}</td>
                        <td>{{ item.name }}</td>
                        <td class="text-center">{{ item.cost_center }}</td>
                        <td class="text-right">{{ $formatNumber(item.value) }}</td>
                    </tr>
                    <tr class="fw-bold">
                        <td colspan="5" class="text-right">Total:</td>
                        <td class="text-right">{{ $formatNumber(objEgreso.items_total) }}</td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Son:</td>
                        <td colspan="5">{{ strValorLetras }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php } else { ?>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Valor orden:</label>
                <input type="text" class="text-right" :value="$formatNumber(objEgreso.order_value)" readonly>
            </div>
            <div class="form-control">
                <label class="form-label">Retenciones:</label>
                <input type="text" class="text-right" :value="$formatNumber(objEgreso.withholdings)" readonly>
            </div>
            <div class="form-control">
                <label class="form-label">Valor a pagar:</label>
                <input type="text" class="text-right" :value="$formatNumber(objEgreso.payable)" readonly>
            </div>
        </div>

        <h2 class="titulos m-0">Detalle orden de pago</h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Cuenta</th>
                        <th>Nombre cuenta</th>
                        <th>Fuente</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(item, index) in objEgreso.items" :key="index">
                        <td>{{ item.account }}</td>
                        <td>{{ item.name }}</td>
                        <td>{{ item.source }} - {{ item.source_name }}</td>
                        <td class="text-right">{{ $formatNumber(item.value) }}</td>
                    </tr>
                    <tr class="fw-bold">
                        <td colspan="3" class="text-right">Total:</td>
                        <td class="text-right">{{ $formatNumber(objEgreso.items_total) }}</td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Son:</td>
                        <td colspan="3">{{ strValorLetras }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <?php } ?>
    </div>
    <p v-else-if="strError" class="text-danger fw-bold">{{ strError }}</p>
<?php footerAdmin($data); ?>
