<?php headerAdmin($data); ?>
    <input type="hidden" ref="vigencia" value="<?= htmlspecialchars((string) $data['vigencia'], ENT_QUOTES, 'UTF-8') ?>">

    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ tituloModal }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div v-if="strModal != 'banco'" class="form-control">
                        <input type="search" :placeholder="strModal == 'tercero' ? 'Documento o nombre del tercero' : 'Documento, nombre o cargo'" v-model="strBuscarModal" @keyup.enter="buscarTerceros()" @search="buscarTerceros()">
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
                                <tr v-for="tercero in arrTerceros" :key="tercero.document" class="cursor-pointer" title="Doble clic para escoger el tercero" @dblclick="elegirTercero(tercero.document)">
                                    <td class="text-center">{{ tercero.document }}</td>
                                    <td>{{ tercero.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-if="strModal == 'supervisor'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Documento</th>
                                    <th>Nombre</th>
                                    <th>Cargo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(funcionario, index) in supervisoresFiltrados" :key="index" class="cursor-pointer" title="Doble clic para escoger el supervisor" @dblclick="elegirSupervisor(funcionario)">
                                    <td class="text-center">{{ funcionario.document }}</td>
                                    <td>{{ funcionario.name }}</td>
                                    <td>{{ funcionario.post }}</td>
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
                                <tr v-for="cuenta in arrCuentasBanco" :key="cuenta.number" class="cursor-pointer" title="Doble clic para escoger la cuenta" @dblclick="elegirCuentaBanco(cuenta)">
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

    <div v-if="blnPuedeGuardar && objRp.number" class="d-flex align-items-center" style="margin: 4px 0;">
        <p class="nota-ayuda nota-ayuda--en-linea">
            En este RP puede modificar la fecha, el contrato, el tercero y su cuenta bancaria, el supervisor y el objeto (botón Guardar). Los rubros y valores no se modifican aquí.
            <template v-if="objAnulacion">También puede anularlo con el botón Anular.</template>
        </p>
        <estado-formulario modo="edicion" :cambios="hayCambios" style="flex-shrink: 0;"></estado-formulario>
    </div>
    <h2 class="titulos m-0">Certificado de registro presupuestal</h2>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Número:</label>
            <div class="d-flex align-items-center">
                <button type="button" class="btn btn-sm btn-white me-1" title="Anterior" :disabled="intNumero <= 1" @click="ir(intNumero - 1)">&lt;</button>
                <input type="text" class="text-center" v-model="strNumero" @change="ir(Number(strNumero))" inputmode="numeric">
                <button type="button" class="btn btn-sm btn-white ms-1" title="Siguiente" :disabled="intNumero >= intUltimo" @click="ir(intNumero + 1)">&gt;</button>
            </div>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Vigencia:</label>
            <input type="text" class="text-center" :value="strVigencia" disabled>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Movimiento:</label>
            <select v-model="strMovimiento" @change="cambiarMovimiento()">
                <option v-for="tipo in arrMovimientos" :key="tipo" :value="tipo">{{ nombresMovimiento[tipo] ?? tipo }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="objRp.date" :disabled="!objRp.number">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Contrato:</label>
            <input type="text" v-model="objRp.contract" maxlength="10" :disabled="!objRp.number">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Estado:</label>
            <span v-if="objRp.statusName" :class="['badge', estados[objRp.status] ?? 'badge-warning']">{{ objRp.statusName }}</span>
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Número CDP:</label>
            <input type="text" class="text-center" :value="objRp.cdp || ''" disabled>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha CDP:</label>
            <input type="text" class="text-center" :value="fechaDmy(objRp.cdpDate)" disabled>
        </div>
        <div class="form-control w-70">
            <label class="form-label">Solicita:</label>
            <input type="text" :value="objRp.requestedBy" disabled>
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Tercero<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" class="colordobleclik" title="Doble clic para buscar el tercero" v-model="objRp.thirdParty" @change="getTercero()" @dblclick="abrirModal('tercero')" :disabled="!objRp.number" autocomplete="off">
        </div>
        <div class="form-control w-40">
            <label class="form-label">Nombre:</label>
            <input type="text" :value="objRp.thirdPartyName" disabled>
        </div>
        <div class="form-control w-45">
            <label class="form-label">Cuenta bancaria<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" class="colordobleclik cursor-pointer" title="Doble clic para escoger la cuenta del tercero" :value="objRp.bankAccountName" @dblclick="abrirCuentasBanco()" :disabled="!objRp.number" readonly>
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Supervisor:</label>
            <input type="text" class="colordobleclik" title="Doble clic para escoger el supervisor" v-model="objRp.supervisor" @change="getSupervisor()" @dblclick="abrirModal('supervisor')" :disabled="!objRp.number" autocomplete="off">
        </div>
        <div class="form-control w-85">
            <label class="form-label">Nombre del supervisor:</label>
            <input type="text" :value="objRp.supervisorName" disabled>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Objeto:</label>
            <textarea class="form-textarea" rows="2" v-model="objRp.purpose" :disabled="!objRp.number"></textarea>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Detalle del RP<span v-if="objRp.lines.length">: {{ objRp.lines.length }} {{ objRp.lines.length == 1 ? 'línea' : 'líneas' }}</span></h2>
    <div class="table-responsive" style="height: auto;">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Dependencia</th>
                    <th>Medio de pago</th>
                    <th>Vig. del gasto</th>
                    <th>Proyecto</th>
                    <th>Programático</th>
                    <th>Cuenta CCPET</th>
                    <th>Fuente</th>
                    <th>CPC</th>
                    <th class="text-nowrap" style="width: 1%;">Valor</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(linea, index) in objRp.lines" :key="index">
                    <td>{{ linea.budgetSection }} - {{ linea.budgetSectionName }}</td>
                    <td class="text-center">{{ linea.paymentMethod }}</td>
                    <td>{{ linea.expenseValidity }} - {{ linea.expenseValidityName }}</td>
                    <td>{{ linea.project }}</td>
                    <td>{{ linea.program }}</td>
                    <td>{{ linea.account }} - {{ linea.accountName }}</td>
                    <td>{{ linea.source }} - {{ linea.sourceName }}</td>
                    <td>{{ linea.cpc }} - {{ linea.cpcName }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                </tr>
                <tr v-if="!objRp.lines.length">
                    <td colspan="9" class="text-center">{{ isLoading ? 'Cargando…' : 'El movimiento no tiene detalle.' }}</td>
                </tr>
                <tr class="fw-bold bg-gray">
                    <td colspan="8" class="text-right">Total:</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(objRp.total) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Son:</label>
            <input type="text" :value="strLetras" disabled>
        </div>
    </div>
<?php footerAdmin($data); ?>
