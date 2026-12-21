<?php headerAdmin($data); ?>
<?php require __DIR__.'/Basico/_modales.php'; ?>
    <input type="hidden" ref="vigencia" value="<?= htmlspecialchars((string) $data['vigencia'], ENT_QUOTES, 'UTF-8') ?>">

    <div v-if="blnPuedeGuardar && objCdp.number" class="d-flex align-items-center" style="margin: 4px 0;">
        <p class="nota-ayuda nota-ayuda--en-linea">
            En este CDP puede modificar la fecha, quién solicita, el objeto y las vigencias futuras (botón Guardar).
            <template v-if="objRubros">Con Editar rubros puede agregar o quitar rubros y cambiar sus valores, si el CDP se creó en CDP básico, está activo, no tiene reversiones ni RP y el saldo lo permite.</template>
            <template v-if="objAnulacion">También puede anularlo con el botón Anular.</template>
        </p>
        <estado-formulario modo="edicion" :cambios="hayCambios" style="flex-shrink: 0;"></estado-formulario>
    </div>
    <h2 class="titulos m-0">Certificado de disponibilidad presupuestal</h2>
    <?php /* Only this part scrolls: the note and the title above stay in place. */ ?>
    <div class="page-scroll-body">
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
        <div class="form-control w-15">
            <label class="form-label">Solicitud de CDP:</label>
            <a v-if="objSolicitud" :href="objSolicitud.url" target="_blank" rel="noopener" title="Abrir la solicitud con la que se creó este CDP">Nº {{ objSolicitud.number }} de {{ objSolicitud.fiscalYear }}</a>
            <span v-else-if="objCdp.number" style="font-style: italic;">Creado en CDP básico</span>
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

    <div class="d-flex justify-between align-items-center mt-2">
        <h2 class="titulos m-0">Detalle del CDP<span v-if="objCdp.lines.length">: {{ objCdp.lines.length }} {{ objCdp.lines.length == 1 ? 'línea' : 'líneas' }}</span></h2>
        <div v-if="objRubros && objRubros.posible && !blnEditandoRubros" style="flex-shrink: 0;">
            <button type="button" class="btn btn-sm btn-primary text-nowrap" title="Agregar o quitar rubros, o cambiar sus valores" @click="editarRubros()">Editar rubros</button>
        </div>
    </div>
    <p v-if="objRubros && !objRubros.posible" class="ms-2 me-2 mt-1 mb-1" style="font-style: italic;">
        {{ objRubros.motivo }}
        <a v-if="objRubros.solicitud" :href="objRubros.solicitud" target="_blank" rel="noopener" style="font-style: normal;">Ver la solicitud</a>
    </p>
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
                    <th v-if="blnEditandoRubros" class="text-nowrap" style="width: 1%;" title="Lo que le queda al rubro presupuestal con los cambios en pantalla">Saldo disponible</th>
                    <th class="text-nowrap" style="width: 1%;">Valor</th>
                    <th v-if="blnEditandoRubros" style="width: 1%;"></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(linea, index) in objCdp.lines" :key="'l' + index" :style="blnEditandoRubros && linea.quitada ? 'text-decoration: line-through; opacity: 0.6;' : ''">
                    <td>{{ linea.budgetSection }} - {{ linea.budgetSectionName }}</td>
                    <td class="text-center">{{ linea.paymentMethod }}</td>
                    <td>{{ linea.expenseValidity }} - {{ linea.expenseValidityName }}</td>
                    <td>{{ linea.project }} - {{ linea.projectName }}</td>
                    <td>{{ linea.program }} - {{ linea.programName }}</td>
                    <td>{{ linea.account }} - {{ linea.accountName }}</td>
                    <td>{{ linea.source }} - {{ linea.sourceName }}</td>
                    <td>{{ linea.cpc }} - {{ linea.cpcName }}</td>
                    <td v-if="blnEditandoRubros" class="text-right text-nowrap" :class="{ 'text-danger fw-bold': !linea.quitada && excedeSaldo(index) }">
                        <span v-if="!linea.quitada">${{ $formatNumber(saldoRestante(index)) }}</span>
                    </td>
                    <td class="text-right text-nowrap">
                        <input v-if="blnEditandoRubros && !linea.quitada" type="text" class="text-right" style="min-width: 8rem;" :value="conMiles(linea.nuevoValor)" inputmode="decimal" @input="escribirMonto($event, linea, 'nuevoValor')" @change="validarValorRubro(index)">
                        <span v-else>${{ $formatNumber(linea.value) }}</span>
                    </td>
                    <td v-if="blnEditandoRubros" class="text-center">
                        <button v-if="!linea.quitada" type="button" class="btn btn-sm btn-danger" title="Quitar el rubro" @click="linea.quitada = true">Quitar</button>
                        <button v-else type="button" class="btn btn-sm btn-white text-nowrap" title="Conservar el rubro" @click="linea.quitada = false">Deshacer</button>
                    </td>
                </tr>
                <tr v-for="(linea, index) in arrRubrosNuevos" :key="'n' + index">
                    <td>{{ linea.budget_section }} - {{ linea.names.budget_section }}</td>
                    <td class="text-center">{{ linea.payment_method }}</td>
                    <td>{{ linea.names.expense_validity }}</td>
                    <td>{{ linea.project }}<span v-if="linea.project"> - {{ linea.names.proyecto }}</span></td>
                    <td>{{ linea.program }}<span v-if="linea.program"> - {{ linea.names.programatico }}</span></td>
                    <td>{{ linea.account }} - {{ linea.names.cuenta }}</td>
                    <td>{{ linea.source }} - {{ linea.names.fuente }}</td>
                    <td>{{ linea.cpc }}</td>
                    <td></td>
                    <td class="text-right text-nowrap"><span class="badge badge-warning me-1">Nuevo</span>${{ $formatNumber(linea.value) }}</td>
                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger" title="Quitar el rubro nuevo" @click="arrRubrosNuevos.splice(index, 1)">Quitar</button></td>
                </tr>
                <tr v-if="!objCdp.lines.length && !arrRubrosNuevos.length">
                    <td :colspan="blnEditandoRubros ? 11 : 9" class="text-center">{{ isLoading ? 'Cargando…' : 'El movimiento no tiene detalle.' }}</td>
                </tr>
                <tr class="fw-bold bg-gray">
                    <td :colspan="blnEditandoRubros ? 9 : 8" class="text-right">{{ blnEditandoRubros ? 'Total con los cambios:' : 'Total:' }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(blnEditandoRubros ? totalRubros : objCdp.total) }}</td>
                    <td v-if="blnEditandoRubros"></td>
                </tr>
            </tbody>
        </table>
    </div>
    <div v-if="blnEditandoRubros">
<?php require __DIR__.'/_rubro.php'; ?>
        <div class="d-flex justify-end mt-1" style="gap: 6px;">
            <button type="button" class="btn btn-white text-nowrap" @click="cancelarRubros()">Cancelar</button>
            <button type="button" class="btn btn-primary text-nowrap" @click="guardarRubros()">Guardar rubros</button>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Son:</label>
            <input type="text" :value="strLetras" disabled>
        </div>
    </div>

    <?php /* Not a .dropdown-container: css/programas.js adds d-none to those on any click outside them, which v-show cannot undo. */ ?>
    <div>
        <button type="button" class="titulo-desplegable" :aria-expanded="blnMostrarFormularioVigencia ? 'true' : 'false'" :title="blnMostrarFormularioVigencia ? 'Ocultar las vigencias futuras' : 'Ver o agregar vigencias futuras'" @click="blnMostrarFormularioVigencia = !blnMostrarFormularioVigencia">
            <span>
                Vigencias futuras
                <span class="badge" :class="arrVigenciasFuturas.length ? 'badge-success' : 'badge-warning'">{{ arrVigenciasFuturas.length }}</span>
                <span v-if="!blnMostrarFormularioVigencia" class="titulo-desplegable__ayuda">clic para ver o agregar</span>
            </span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="22" height="22"><path d="M480-360 280-560h400L480-360Z"/></svg>
        </button>
        <div v-show="blnMostrarFormularioVigencia" class="contenido-desplegable">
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
        <div>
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
        </div>
    </div>
    </div>
<?php footerAdmin($data); ?>
