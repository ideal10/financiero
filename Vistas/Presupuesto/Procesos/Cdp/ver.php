<?php headerAdmin($data); ?>
    <input type="hidden" ref="vigencia" value="<?= htmlspecialchars((string) $data['vigencia'], ENT_QUOTES, 'UTF-8') ?>">

    <div v-if="blnPuedeGuardar && objCdp.number" class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
        <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
    </div>
    <h2 class="titulos m-0">Certificado de disponibilidad presupuestal</h2>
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
            <input type="date" v-model="objCdp.date" :disabled="!objCdp.number">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Estado:</label>
            <span v-if="objCdp.statusName" :class="['badge', estados[objCdp.status] ?? 'badge-warning']">{{ objCdp.statusName }}</span>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Solicita<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" v-model="objCdp.requestedBy" :disabled="!objCdp.number">
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Objeto:</label>
            <textarea class="form-textarea" rows="2" v-model="objCdp.purpose" :disabled="!objCdp.number"></textarea>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Detalle del CDP<span v-if="objCdp.lines.length">: {{ objCdp.lines.length }} {{ objCdp.lines.length == 1 ? 'línea' : 'líneas' }}</span></h2>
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
                <tr v-for="(linea, index) in objCdp.lines" :key="index">
                    <td>{{ linea.budgetSection }} - {{ linea.budgetSectionName }}</td>
                    <td class="text-center">{{ linea.paymentMethod }}</td>
                    <td>{{ linea.expenseValidity }} - {{ linea.expenseValidityName }}</td>
                    <td>{{ linea.project }} - {{ linea.projectName }}</td>
                    <td>{{ linea.program }} - {{ linea.programName }}</td>
                    <td>{{ linea.account }} - {{ linea.accountName }}</td>
                    <td>{{ linea.source }} - {{ linea.sourceName }}</td>
                    <td>{{ linea.cpc }} - {{ linea.cpcName }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                </tr>
                <tr v-if="!objCdp.lines.length">
                    <td colspan="9" class="text-center">{{ isLoading ? 'Cargando…' : 'El movimiento no tiene detalle.' }}</td>
                </tr>
                <tr class="fw-bold bg-gray">
                    <td colspan="8" class="text-right">Total:</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(objCdp.total) }}</td>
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

    <h2 class="titulos m-0 mt-2">Vigencias futuras</h2>
    <div class="d-flex flex-wrap">
        <div class="form-control w-25">
            <label class="form-label">Número del acuerdo:</label>
            <input type="text" v-model="strNumeroAcuerdo" maxlength="30" :disabled="!objCdp.number">
        </div>
        <div class="form-control w-75">
            <label class="form-label">Objeto del acuerdo:</label>
            <input type="text" v-model="strObjetoAcuerdo" maxlength="500" :disabled="!objCdp.number">
        </div>
    </div>
    <div class="d-flex justify-end mt-1">
        <button type="button" class="btn btn-sm btn-primary" :aria-expanded="blnMostrarFormularioVigencia ? 'true' : 'false'" @click="blnMostrarFormularioVigencia = !blnMostrarFormularioVigencia">{{ blnMostrarFormularioVigencia ? 'Ocultar formulario' : 'Agregar vigencia futura' }}</button>
    </div>
    <div v-show="blnMostrarFormularioVigencia">
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Vigencia<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-center" v-model="objVigenciaFutura.year" maxlength="4" inputmode="numeric" :disabled="!objCdp.number">
            </div>
            <div class="form-control w-30">
                <label class="form-label">Sector<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="objVigenciaFutura.sector" maxlength="100" :disabled="!objCdp.number">
            </div>
            <div class="form-control w-30">
                <label class="form-label">Fuente<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="objVigenciaFutura.source" maxlength="100" :disabled="!objCdp.number">
            </div>
        </div>
        <div class="d-flex flex-wrap">
            <div class="form-control w-65">
                <label class="form-label">Proyecto<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="objVigenciaFutura.project" maxlength="500" :disabled="!objCdp.number">
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-right" v-model="objVigenciaFutura.value" inputmode="decimal" :disabled="!objCdp.number" @input="objVigenciaFutura.value = soloDecimal(objVigenciaFutura.value)" @keyup.enter="agregarVigenciaFutura()">
            </div>
            <div class="form-control justify-end" style="width: auto;">
                <button type="button" class="btn btn-primary" :disabled="!objCdp.number" @click="agregarVigenciaFutura()">Agregar</button>
            </div>
        </div>
    </div>
    <div class="table-responsive" style="height: auto;">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%;">Vigencia</th>
                    <th>Sector</th>
                    <th>Fuente</th>
                    <th>Proyecto</th>
                    <th class="text-nowrap" style="width: 1%;">Valor</th>
                    <th style="width: 1%;"></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(linea, index) in arrVigenciasFuturas" :key="index">
                    <td class="text-center">{{ linea.year }}</td>
                    <td>{{ linea.sector }}</td>
                    <td>{{ linea.source }}</td>
                    <td>{{ linea.project }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-danger" title="Quitar la vigencia futura" @click="eliminarVigenciaFutura(index)">Eliminar</button>
                    </td>
                </tr>
                <tr v-if="!arrVigenciasFuturas.length">
                    <td colspan="6" class="text-center">El CDP no tiene vigencias futuras.</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
