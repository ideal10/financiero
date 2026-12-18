<?php headerAdmin($data); ?>
<?php require __DIR__.'/_modales.php'; ?>
    <div class="d-flex flex-wrap">
        <div class="form-control w-35">
            <label class="form-label">Tipo de movimiento:</label>
            <select v-model="strTipoMovimiento">
                <option v-for="tipo in arrTiposMovimiento" :key="tipo.code" :value="tipo.code">{{ tipo.code }} - {{ tipo.name }}</option>
            </select>
        </div>
        <div class="d-flex align-items-center" style="margin-left: auto; padding: 0 8px;">
            <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
        </div>
    </div>

    <!-- Crear (201) -->
    <div v-show="strTipoMovimiento == '201'">
        <h2 class="titulos m-0 mt-2">Certificado de disponibilidad presupuestal</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Consecutivo:</label>
                <input type="text" class="text-center" :value="intConsecutivo" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFecha" @change="cambiarFecha()">
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="vigencia" disabled>
            </div>
            <div class="form-control w-55">
                <label class="form-label">Solicita:</label>
                <input type="text" v-model="strSolicita">
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Objeto<span class="text-danger fw-bolder">*</span>:</label>
                <textarea class="form-textarea" rows="2" v-model="strObjeto"></textarea>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Rubro presupuestal</h2>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Código del rubro:</label>
                <input type="text" placeholder="Cuenta-fuente-dependencia-vigencia del gasto-medio de pago, o programático-BPIM-fuente-dependencia-vigencia del gasto-medio de pago" title="Escriba el código completo del rubro y presione Enter para llenar la línea" v-model="strRubro" @change="leerRubro()" autocomplete="off">
            </div>
        </div>
        <div class="d-flex flex-wrap">
            <div class="form-control w-25">
                <label class="form-label">Tipo de gasto<span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objLinea.expense_type" @change="cambiarTipoGasto()">
                    <option v-for="tipo in arrTiposGasto" :key="tipo.id" :value="tipo.id">{{ tipo.name }}</option>
                </select>
            </div>
            <div class="form-control w-35">
                <label class="form-label">Dependencia<span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objLinea.budget_section" @change="calcularSaldo()">
                    <option v-for="seccion in arrSecciones" :key="seccion.code" :value="seccion.code">{{ seccion.code }} - {{ seccion.name }}</option>
                </select>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Vigencia del gasto<span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objLinea.expense_validity" @change="calcularSaldo()">
                    <option v-for="vigenciaGasto in arrVigenciasGasto" :key="vigenciaGasto.id" :value="vigenciaGasto.id">{{ vigenciaGasto.code }} - {{ vigenciaGasto.name }}</option>
                </select>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Medio de pago<span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objLinea.payment_method" @change="calcularSaldo()">
                    <option value="CSF">CSF</option>
                    <option value="SSF">SSF</option>
                </select>
            </div>
        </div>
        <div v-if="esInversion" class="d-flex flex-wrap">
            <div class="form-control w-50">
                <label class="form-label">Proyecto<span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1 colordobleclik" title="Doble clic para buscar el proyecto" v-model="objLinea.project" @change="buscarCodigo('proyecto')" @dblclick="abrirModal('proyecto')" autocomplete="off">
                    <input type="text" :value="objNombres.proyecto" disabled>
                </div>
            </div>
            <div class="form-control w-50">
                <label class="form-label">Programático<span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1 colordobleclik" title="Doble clic para buscar el programático" v-model="objLinea.program" @change="buscarCodigo('programatico')" @dblclick="abrirModal('programatico')" autocomplete="off">
                    <input type="text" :value="objNombres.programatico" disabled>
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap">
            <div class="form-control w-50">
                <label class="form-label">Cuenta CCPET<span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1 colordobleclik" title="Doble clic para buscar la cuenta" v-model="objLinea.account" @change="buscarCuenta()" @dblclick="abrirModal('cuenta')" autocomplete="off">
                    <input type="text" :value="objNombres.cuenta" disabled>
                </div>
            </div>
            <div class="form-control w-50">
                <label class="form-label">Fuente<span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1 colordobleclik" title="Doble clic para buscar la fuente" v-model="objLinea.source" @change="buscarCodigo('fuente')" @dblclick="abrirModal('fuente')" autocomplete="off">
                    <input type="text" :value="objNombres.fuente" disabled>
                </div>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Clasificadores complementarios <span class="fw-normal">(no afectan el saldo)</span></h2>
        <div class="d-flex flex-wrap">
            <div v-if="strClasificadorCpc != ''" class="form-control w-35">
                <label class="form-label">CPC<span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="w-35 me-1 colordobleclik" title="Doble clic para buscar el CPC" v-model="objLinea.cpc" @change="buscarCodigo('cpc')" @dblclick="abrirCpc()" autocomplete="off">
                    <input type="text" :value="objNombres.cpc" disabled>
                </div>
            </div>
            <div class="form-control" :class="strClasificadorCpc != '' ? 'w-30' : 'w-50'">
                <label class="form-label">DIVIPOLA<span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="w-35 me-1 colordobleclik" title="Doble clic para buscar el DIVIPOLA" v-model="objLinea.divipola" @change="buscarCodigo('divipola')" @dblclick="abrirModal('divipola')" autocomplete="off">
                    <input type="text" :value="objNombres.divipola" disabled>
                </div>
            </div>
            <div class="form-control" :class="strClasificadorCpc != '' ? 'w-35' : 'w-50'">
                <label class="form-label">CHIP<span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="w-35 me-1 colordobleclik" title="Doble clic para buscar el CHIP" v-model="objLinea.chip" @change="buscarCodigo('chip')" @dblclick="abrirModal('chip')" autocomplete="off">
                    <input type="text" :value="objNombres.chip" disabled>
                </div>
            </div>
        </div>
        <div class="d-flex flex-wrap justify-end">
            <div class="form-control w-25">
                <label class="form-label">Saldo disponible:</label>
                <input type="text" class="text-right" :value="'$' + $formatNumber(saldoDisponible)" disabled>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-right" :value="conMiles(objLinea.value)" inputmode="decimal" @input="escribirMonto($event, objLinea, 'value')" @keyup.enter="agregarLinea()">
            </div>
            <div class="form-control justify-end" style="width: auto;">
                <button type="button" class="btn btn-primary" @click="agregarLinea()">Agregar</button>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Detalle del CDP<span v-if="arrLineas.length">: {{ arrLineas.length }} {{ arrLineas.length == 1 ? 'línea' : 'líneas' }}</span></h2>
        <div class="table-responsive" style="height: auto;">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Tipo de gasto</th>
                        <th>Dependencia</th>
                        <th>Medio pago</th>
                        <th>Vig. del gasto</th>
                        <th>Proyecto</th>
                        <th>Programático</th>
                        <th>Cuenta</th>
                        <th>Fuente</th>
                        <th>CPC</th>
                        <th>DIVIPOLA</th>
                        <th>CHIP</th>
                        <th class="text-nowrap" style="width: 1%;">Valor</th>
                        <th style="width: 1%;"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in arrLineas" :key="index">
                        <td>{{ linea.names.expense_type }}</td>
                        <td>{{ linea.budget_section }} - {{ linea.names.budget_section }}</td>
                        <td class="text-center">{{ linea.payment_method }}</td>
                        <td>{{ linea.names.expense_validity }}</td>
                        <td>{{ linea.project }}<span v-if="linea.project"> - {{ linea.names.proyecto }}</span></td>
                        <td>{{ linea.program }}<span v-if="linea.program"> - {{ linea.names.programatico }}</span></td>
                        <td>{{ linea.account }} - {{ linea.names.cuenta }}</td>
                        <td>{{ linea.source }}</td>
                        <td>{{ linea.cpc }}</td>
                        <td>{{ linea.divipola }}</td>
                        <td>{{ linea.chip }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-danger" title="Quitar la línea" @click="arrLineas.splice(index, 1)">Eliminar</button>
                        </td>
                    </tr>
                    <tr v-if="!arrLineas.length">
                        <td colspan="13" class="text-center">Agregue las cuentas que se certifican.</td>
                    </tr>
                    <tr class="fw-bold bg-gray">
                        <td colspan="11" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalLineas) }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Reversar (401 total, 402 parcial) -->
    <div v-show="strTipoMovimiento != '201'">
        <h2 class="titulos m-0 mt-2">Reversión</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFechaReversion" @change="limpiarReversion()">
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="vigenciaReversion" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">N° CDP<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-center colordobleclik" title="Doble clic para buscar el CDP" v-model="strCdpReversion" @change="getCdp()" @dblclick="abrirModal('cdp')" autocomplete="off">
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Descripción<span class="text-danger fw-bolder">*</span>:</label>
                <textarea class="form-textarea" rows="2" v-model="strDescripcion"></textarea>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">CDP que se reversa</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Fecha CDP:</label>
                <input type="text" class="text-center" :value="objCdp ? fechaDmy(objCdp.date) : ''" disabled>
            </div>
            <div class="form-control w-85">
                <label class="form-label">Solicita:</label>
                <input type="text" :value="objCdp ? objCdp.requestedBy : ''" disabled>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Objeto:</label>
                <textarea class="form-textarea" rows="2" :value="objCdp ? objCdp.purpose : ''" disabled></textarea>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Detalle a reversar<span v-if="arrLineasReversion.length">: {{ arrLineasReversion.length }} {{ arrLineasReversion.length == 1 ? 'línea' : 'líneas' }}</span></h2>
        <div class="table-responsive" style="height: auto;">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Tipo de gasto</th>
                        <th>Dependencia</th>
                        <th>Medio pago</th>
                        <th>Vig. del gasto</th>
                        <th>Proyecto</th>
                        <th>Programático</th>
                        <th>Cuenta</th>
                        <th>Fuente</th>
                        <th>CPC</th>
                        <th>DIVIPOLA</th>
                        <th>CHIP</th>
                        <th class="text-nowrap" style="width: 1%;">Saldo</th>
                        <th class="text-nowrap" style="width: 12%;">Valor a reversar</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="linea in arrLineasReversion" :key="linea.id">
                        <td>{{ linea.expenseType }}</td>
                        <td class="text-center">{{ linea.budgetSection }}</td>
                        <td class="text-center">{{ linea.paymentMethod }}</td>
                        <td class="text-center">{{ linea.expenseValidity }}</td>
                        <td>{{ linea.project }}</td>
                        <td>{{ linea.program }}</td>
                        <td>{{ linea.account }}</td>
                        <td>{{ linea.source }}</td>
                        <td>{{ linea.productOrService }}<span v-if="linea.cpcName"> - {{ linea.cpcName }}</span></td>
                        <td>{{ linea.divipola }}</td>
                        <td>{{ linea.chip }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.balance) }}</td>
                        <td>
                            <input type="text" class="text-right" :value="conMiles(objValoresReversion[linea.id])" inputmode="decimal" @input="escribirMonto($event, objValoresReversion, linea.id)" @change="validarValorReversion(linea)">
                        </td>
                    </tr>
                    <tr v-if="!arrLineasReversion.length">
                        <td colspan="13" class="text-center">Escoja el CDP que se reversa.</td>
                    </tr>
                    <tr v-else class="fw-bold bg-gray">
                        <td colspan="12" class="text-right">Total a reversar:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalReversion) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
<?php footerAdmin($data); ?>
