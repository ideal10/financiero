<?php
/**
 * The budget line form of the CDP screens (CDP básico and the CDP view's
 * line edit): the line's classifiers, the available balance, the value and
 * the "Agregar" button, which calls the host's agregarLinea(). Its state and
 * methods come from assets/js/Presupuesto/Procesos/Cdp/cdp_rubro.js; the
 * search windows are in Basico/_modales.php.
 */
?>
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
