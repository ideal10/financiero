<?php
/**
 * Radicar destino de compra: las pestañas con el destino de cada rubro, su
 * programación contable y las retenciones, y la ventana de cuentas débito. La
 * incluyen Crear y Ver; en un radicado anulado, o sin permiso, solo se lee.
 * Datos y métodos: assets/js/Contabilidad/Procesos/radicar_destino.js.
 */
?>
<div class="d-flex justify-between align-items-center gap-2 mb-2">
    <div class="segmentado w-50" role="tablist" aria-label="Partes del radicado">
        <button v-for="pestana in arrPestanas" :key="pestana.numero" type="button" role="tab" class="text-nowrap" :class="{ 'segmentado--activo': intPestana === pestana.numero }" :aria-selected="String(intPestana === pestana.numero)" @click="intPestana = pestana.numero">{{ pestana.nombre }} {{ pestana.avance }}</button>
    </div>
    <div v-if="isEditable && intPestana === 1 && arrDetalleRp.length > 1" class="d-flex align-items-center gap-2">
        <label class="text-nowrap" for="destinoTodos">Aplicar a todos:</label>
        <div class="form-control p-0">
            <select id="destinoTodos" title="Pone el mismo destino de compra en todos los rubros" v-model="selectDestinoCompraGlobal" @change="aplicarDestinoCompraGlobal()">
                <option value="">Seleccionar destino de compra</option>
                <option v-for="dest in arrDestinosCompra" :key="dest.codigo" :value="dest.codigo">{{ dest.nombre }}</option>
            </select>
        </div>
    </div>
</div>
<?php /* The table ends each tab, so the layout stretches it to the height left in the window. */ ?>
<div class="nav-tabs-content">
    <div class="nav-content" role="tabpanel" :class="{ active: intPestana === 1 }">
        <div class="table-responsive">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th style="min-width: 170px">Rubro</th>
                        <th>Fuente</th>
                        <th>Dependencia</th>
                        <th title="Producto o servicio">Producto</th>
                        <th title="Indicador de producto">Indicador</th>
                        <th>Vig. del gasto</th>
                        <th style="width: 1%" title="Medio de pago">Medio</th>
                        <th style="width: 1%">Valor</th>
                        <th style="min-width: 170px">Destino de compra<span v-if="isEditable" class="text-danger">*</span></th>
                        <th style="width: 1%">Contabiliza</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="!arrDetalleRp.length">
                        <td colspan="10" class="text-center">{{ strSinRubros }}</td>
                    </tr>
                    <tr v-for="(item, index) in arrDetalleRp" :key="index">
<?php require __DIR__.'/_rubro.php'; ?>
                        <td>
                            <div v-if="isEditable" class="form-control p-0">
                                <select v-model="item.destino_compra" :aria-label="'Destino de compra de ' + item.cuenta" @change="cambiarDestinoCompra(item)">
                                    <option value="">Seleccionar destino de compra</option>
                                    <option v-for="dest in arrDestinosCompra" :key="dest.codigo" :value="dest.codigo">{{ dest.nombre }}</option>
                                </select>
                            </div>
                            <template v-else>{{ nombreDestino(item.destino_compra) }}</template>
                        </td>
                        <td class="text-center">
                            <div v-if="isEditable" class="d-flex justify-center">
                                <label :for="'chkContabiliza' + index" class="form-switch">
                                    <input type="checkbox" :id="'chkContabiliza' + index" v-model="item.contabiliza" true-value="S" false-value="N" :aria-label="'Contabiliza ' + item.cuenta">
                                    <span></span>
                                </label>
                            </div>
                            <template v-else>{{ item.contabiliza === 'N' ? 'No' : 'Sí' }}</template>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="nav-content" role="tabpanel" :class="{ active: intPestana === 2 }">
        <div class="table-responsive">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th style="min-width: 170px">Rubro</th>
                        <th>Fuente</th>
                        <th>Dependencia</th>
                        <th title="Producto o servicio">Producto</th>
                        <th title="Indicador de producto">Indicador</th>
                        <th>Vig. del gasto</th>
                        <th style="width: 1%" title="Medio de pago">Medio</th>
                        <th style="width: 1%">Valor</th>
                        <th style="min-width: 130px">Cuenta débito<span v-if="isEditable" class="text-danger">*</span></th>
                        <th style="width: 1%">Cuenta crédito</th>
                        <th v-if="isEditable" style="width: 1%"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="!arrDetalleRp.length">
                        <td :colspan="isEditable ? 11 : 10" class="text-center">{{ strSinRubros }}</td>
                    </tr>
                    <tr v-for="(item, index) in arrDetalleRp" :key="index">
<?php require __DIR__.'/_rubro.php'; ?>
                        <td>
                            <template v-for="(cta, idxCta) in item.cuentas_contables" :key="idxCta">
                                <div v-if="isEditable" class="selector-catalogo mb-1" :class="{ 'selector-catalogo--elegido': cta.cuenta_debito }" role="button" tabindex="0" :aria-label="'Cuenta débito de ' + item.cuenta"
                                    @click="getDataCuentasDebito(index, idxCta)" @keydown.enter.prevent="getDataCuentasDebito(index, idxCta)" @keydown.space.prevent="getDataCuentasDebito(index, idxCta)">
                                    <span v-if="cta.cuenta_debito" class="selector-catalogo__valor">{{ cta.cuenta_debito }}</span>
                                    <span v-else class="selector-catalogo__vacio">{{ item.destino_compra ? 'Clic para buscarla' : 'Escoja primero el destino' }}</span>
                                </div>
                                <div v-else class="campo-lectura">{{ cta.cuenta_debito }}</div>
                            </template>
                        </td>
                        <td>
                            <div v-for="(cta, idxCta) in item.cuentas_contables" :key="idxCta" class="campo-lectura mb-1">{{ cta.cuenta_credito || '—' }}</div>
                        </td>
                        <td v-if="isEditable">
                            <div class="d-flex gap-1">
                                <button v-if="item.cuentas_contables.length < 3" type="button" class="btn btn-sm btn-white" @click="agregarInputCuenta(index)" title="Agregar otra pareja de cuentas" aria-label="Agregar otra pareja de cuentas"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"/></svg></button>
                                <button v-if="item.cuentas_contables.length > 1" type="button" class="btn btn-sm btn-white" @click="quitarInputCuenta(index)" title="Quitar la última pareja de cuentas" aria-label="Quitar la última pareja de cuentas"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M200-440v-80h560v80H200Z"/></svg></button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="nav-content" role="tabpanel" :class="{ active: intPestana === 3 }">
        <div v-if="isEditable" class="formulario-fila">
            <template v-if="!noAplicaRetenciones">
                <multiselect class="campo-xl" tag="retencion" title="Retención y descuento" all="false" search="true" placeholder="Seleccione una retención" :values="['id']" :showup="['nombre_completo']" :options="arrRetenciones" v-model="selectRetencion" @change="seleccionarRetencion()">
                    <template v-slot="{options}">
                        <multiselect-option v-for="data in options" :key="data.id" :checked="data.is_checked" :tag="'retencion' + data.id" :data="data">{{ data.nombre_completo }}</multiselect-option>
                    </template>
                </multiselect>
                <div class="form-control campo-xs">
                    <span class="form-label">Porcentaje</span>
                    <div class="campo-lectura">{{ retencionForm.porcentajeFormat || '—' }}</div>
                </div>
                <div class="form-control campo-md">
                    <span class="form-label">Valor retención</span>
                    <div class="campo-lectura">{{ retencionForm.valorFormat || '—' }}</div>
                </div>
                <div class="form-control campo-accion">
                    <button type="button" class="btn btn-md btn-primary" @click="agregarRetencion()">Agregar</button>
                </div>
            </template>
            <div class="form-control campo-md">
                <label class="form-label" for="chkNoAplicaRetenciones">No aplica retenciones</label>
                <div class="campo-lectura">
                    <label for="chkNoAplicaRetenciones" class="form-switch">
                        <input type="checkbox" id="chkNoAplicaRetenciones" v-model="noAplicaRetenciones" @change="cambiarNoAplicaRetenciones()">
                        <span></span>
                    </label>
                </div>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th style="width: 1%">Código</th>
                        <th>Nombre de retención</th>
                        <th style="width: 10%">Porcentaje</th>
                        <th style="width: 15%">Valor retención</th>
                        <th style="width: 1%"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="!arrRetencionesAgregadas.length">
                        <td colspan="5" class="text-center">{{ noAplicaRetenciones ? 'No aplica retenciones.' : 'No se han agregado retenciones.' }}</td>
                    </tr>
                    <tr v-for="(item, index) in arrRetencionesAgregadas" :key="item.id">
                        <td class="text-center">{{ item.codigo }}</td>
                        <td>{{ item.nombre }}</td>
                        <td class="text-center">{{ item.porcentaje }}%</td>
                        <td class="text-right text-nowrap">{{ formatNumber(item.valor) }}</td>
                        <td>
                            <div class="d-flex justify-center gap-1">
                                <button type="button" class="btn btn-sm btn-white" @click="editarRetencion(item)" title="Abrir la retención en otra pestaña" aria-label="Abrir la retención en otra pestaña"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M200-200h57l391-391-57-57-391 391v57Zm-80 80v-170l528-527q12-11 26.5-17t30.5-6q16 0 31 6t26 18l55 56q12 11 17.5 26t5.5 30q0 16-5.5 30.5T817-647L290-120H120Zm640-584-56-56 56 56Zm-141 85-28-29 57 57-29-28Z"/></svg></button>
                                <button v-if="isEditable" type="button" class="btn btn-sm btn-danger" @click="eliminarRetencion(index)" title="Quitar la retención" aria-label="Quitar la retención"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg></button>
                            </div>
                        </td>
                    </tr>
                </tbody>
                <tfoot v-if="arrRetencionesAgregadas.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                    <tr class="fw-bold">
                        <td class="text-right" colspan="3">Total:</td>
                        <td class="text-right text-nowrap">{{ formatNumber(totalRetenciones) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<div v-show="modalCuentaDebito" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cuentas contables débito</h5>
                <button type="button" @click="modalCuentaDebito = false;" class="btn btn-close">
                    <div></div>
                    <div></div>
                </button>
            </div>
            <div class="modal-body">
                <div class="overflow-auto max-vh-50 overflow-x-hidden">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Item</th>
                                <th>Cuenta contable</th>
                                <th>Nombre de cuenta</th>
                                <th>Centro de costos</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-show="arrCuentasDebito.length == 0">
                                <td colspan="4">
                                    <div style="text-align: center; font-size:large" class="h4 text-center">
                                        Cuentas contables no encontradas
                                    </div>
                                </td>
                            </tr>

                            <tr v-for="(data, index) in arrCuentasDebito" :key="index" @click="selectCuentaDebito(data)">
                                <td class="text-center w-10">{{ index + 1 }}</td>
                                <td class="text-center w-20">{{ data.cuenta }}</td>
                                <td>{{ data.nombre_cuenta }}</td>
                                <td class="text-center w-15">{{ data.cc }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
