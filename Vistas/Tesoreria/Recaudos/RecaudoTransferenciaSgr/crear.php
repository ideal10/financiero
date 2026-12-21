<?php headerAdmin($data); ?>
<?php require __DIR__.'/_modal.php'; ?>
<div class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
    <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
</div>
<div v-show="!isCabeceraOculta">
    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label">No. recaudo:</label>
            <input type="text" class="text-center" :value="intConsecutivo" title="El número se asigna al guardar" disabled>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" class="text-center" v-model="strFecha">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Vigencia:</label>
            <input type="text" class="text-center" :value="strVigencia" disabled>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Destino<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="strDestino" @change="cambiarDestino()">
                <option value="">Seleccione...</option>
                <option value="N">Nacional</option>
                <option value="D">Departamental</option>
                <option value="M">Municipal</option>
            </select>
        </div>
        <div class="form-control w-30">
            <label class="form-label">Centro de costo<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="strCentroCosto">
                <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
            </select>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control w-50">
            <label class="form-label">Recaudado en<span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="w-30 me-1 colordobleclik" title="Doble clic para buscar la cuenta bancaria" :value="objCuenta ? objCuenta.number : ''" @dblclick="abrirModal('cuentas')" autocomplete="off" readonly>
                <input type="text" :value="objCuenta ? objCuenta.holder_name + ' - ' + objCuenta.account : ''" :title="objCuenta ? objCuenta.account_name : ''" disabled>
            </div>
        </div>
        <div class="form-control w-50">
            <label class="form-label">Contribuyente<span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="w-30 me-1 colordobleclik" title="Doble clic para buscar el tercero" v-model="objTercero.documento" @change="buscarTercero()" @dblclick="abrirModal('terceros')" autocomplete="off">
                <input type="text" :value="objTercero.nombre" :title="objTercero.nombre" disabled>
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Concepto recaudo<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" v-model="strConcepto" maxlength="200" placeholder="Descripción del recaudo">
        </div>
    </div>
</div>
<div class="filters-edge" :class="{ 'filters-edge-folded': isCabeceraOculta }">
    <button type="button" class="filters-handle" @click="isCabeceraOculta = !isCabeceraOculta" :title="isCabeceraOculta ? 'Mostrar la cabecera' : 'Recoger la cabecera'" :aria-label="isCabeceraOculta ? 'Mostrar la cabecera' : 'Recoger la cabecera'" :aria-expanded="String(!isCabeceraOculta)">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
    </button>
</div>
<div class="nav-tabs p-1">
    <div class="nav-item" :class="{ active: strTab == 'ingresos' }" @click="strTab = 'ingresos'">Recaudo transferencia<span v-if="arrIngresos.length"> ({{ arrIngresos.length }})</span></div>
    <div class="nav-item" :class="{ active: strTab == 'retenciones' }" @click="strTab = 'retenciones'">Retención ingresos propios<span v-if="arrRetenciones.length"> ({{ arrRetenciones.length }})</span></div>
</div>
<div class="nav-tabs-content">
    <div class="nav-content" :class="{ active: strTab == 'ingresos' }">
        <div class="d-flex">
            <div class="form-control w-50">
                <label class="form-label">Fuente de recurso<span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1 colordobleclik" title="Doble clic para buscar la fuente de recurso" :value="objFuente ? objFuente.code : ''" @dblclick="abrirModal('fuentes')" autocomplete="off" readonly>
                    <input type="text" :value="objFuente ? objFuente.name : ''" disabled>
                </div>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-right" v-model="strValorIngreso" inputmode="decimal" @input="strValorIngreso = soloDecimal(strValorIngreso)" @keyup.enter="agregarIngreso()">
            </div>
            <div class="form-control justify-end w-25">
                <button type="button" class="btn btn-primary w-100" @click="agregarIngreso()">Agregar ingreso</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th class="text-nowrap" style="width: 1%;">Código</th>
                        <th>Fuente de recurso</th>
                        <th class="text-nowrap" style="width: 1%;">Valor</th>
                        <th style="width: 1%;"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(ingreso, index) in arrIngresos" :key="index">
                        <td class="text-center">{{ ingreso.fuente }}</td>
                        <td>{{ ingreso.nombre }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(ingreso.valor) }}</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-danger" title="Eliminar el ingreso" @click="eliminar(arrIngresos, index)">Eliminar</button>
                        </td>
                    </tr>
                    <tr v-if="!arrIngresos.length">
                        <td colspan="4" class="text-center">{{ strDestino ? 'Agregue las fuentes de recurso que se recaudan.' : 'Seleccione el destino y agregue las fuentes de recurso que se recaudan.' }}</td>
                    </tr>
                </tbody>
                <tfoot class="position-sticky" style="bottom: 0; z-index: 2;">
                    <tr class="fw-bold bg-gray">
                        <td colspan="2" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalIngresos) }}</td>
                        <td></td>
                    </tr>
                    <tr class="bg-gray">
                        <td class="text-right fw-bold">Son:</td>
                        <td colspan="3">{{ strLetras }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <div class="nav-content" :class="{ active: strTab == 'retenciones' }">
        <div class="d-flex">
            <div class="form-control w-50">
                <label class="form-label">Retención y descuento<span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="strRetencion">
                    <option value="">{{ strDestino ? 'Seleccione ...' : 'Seleccione primero el destino' }}</option>
                    <option v-for="retencion in arrOpcionesRetencion" :key="retencion.id" :value="retencion.id">{{ retencion.code }} - {{ retencion.name }}</option>
                </select>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-right" v-model="strValorRetencion" inputmode="decimal" @input="strValorRetencion = soloDecimal(strValorRetencion)" @keyup.enter="agregarRetencion()">
            </div>
            <div class="form-control justify-end w-25">
                <button type="button" class="btn btn-primary w-100" @click="agregarRetencion()">Agregar retención</button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Descuento</th>
                        <th class="text-nowrap" style="width: 1%;">Valor</th>
                        <th style="width: 1%;"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(retencion, index) in arrRetenciones" :key="index">
                        <td>{{ retencion.nombre }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(retencion.valor) }}</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-danger" title="Eliminar la retención" @click="eliminar(arrRetenciones, index)">Eliminar</button>
                        </td>
                    </tr>
                    <tr v-if="!arrRetenciones.length">
                        <td colspan="3" class="text-center">{{ strDestino == 'M' ? 'Un recaudo municipal debe llevar retenciones por el valor del recaudo.' : 'Sin retenciones.' }}</td>
                    </tr>
                </tbody>
                <tfoot class="position-sticky" style="bottom: 0; z-index: 2;">
                    <tr class="fw-bold bg-gray">
                        <td class="text-right">Total descuentos:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalRetenciones) }}</td>
                        <td></td>
                    </tr>
                    <tr v-if="strDestino == 'M'" class="fw-bold bg-gray">
                        <td class="text-right">Diferencia con el recaudo:</td>
                        <td class="text-right text-nowrap" :class="isTotalesIguales ? 'text-success' : 'text-danger'">${{ $formatNumber(totalIngresos - totalRetenciones) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
