<?php 
    headerAdmin($data); 
    getModal("modalTerceros",$data);
    getModal("Presupuesto/modalRp",$data);
    getModal("Contabilidad/modalCuentasContables",$data);
?>
<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label" for="">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')">&lt;</button>
                <input type="text" style="text-align:center;" v-model="objForm.consecutivo" @change="nextItem()">
                <button type="button" class="btn btn-primary" @click="nextItem('next')">&gt;</button>
            </div>
        </div>
        <div class="form-control w-25">
            <label class="form-label" for="">RP <span class="text-danger fw-bolder">*</span>:</label>
            <input
                type="text"
                class="bg-warning cursor-pointer"
                v-model="objForm.rp"
                :disabled="objForm.estado != 'S'"
                @dblclick="if(objForm.estado == 'S'){ isModalRps=true; getSearch(1,'rps'); }"
                @change="buscarRp()"
                @keyup.enter="buscarRp()"
            >
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.rp" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control w-25">
            <label class="form-label" for="">CDP:</label>
            <input type="text" class="text-right" v-model="objForm.cdp" disabled>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Fecha <span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="objForm.fecha" :disabled="objForm.estado != 'S'">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Medio de pago <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="objForm.medio_pago" :disabled="objForm.estado != 'S'">
                <option value="">Seleccione</option>
                <option value="1">CSF</option>
                <option value="2">SSF</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.medio_pago" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control w-25">
            <div class="d-flex flex-column">
                <label for="labelCheckAnticipo" class="mb-1">Anticipo: </label>
                <label for="labelCheckAnticipo" class="form-switch">
                    <input type="checkbox" id="labelCheckAnticipo" v-model="objForm.anticipo" :disabled="objForm.estado != 'S'" @change="onChangeAnticipo()">
                    <span></span>
                </label>
            </div>
        </div>
        <div class="form-control w-25">
            <div class="d-flex flex-column">
                <label for="labelCheckComision" class="mb-1">Comisión: </label>
                <label for="labelCheckComision" class="form-switch">
                    <input type="checkbox" id="labelCheckComision" v-model="objForm.comision" :disabled="objForm.estado != 'S'">
                    <span></span>
                </label>
            </div>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Estado:</label>
            <span
                class="badge"
                :class="[objForm.estado == 'S' ? 'badge-success' : objForm.estado == 'P' ? 'badge-primary' : 'badge-danger']"
            >
                {{ objForm.estado == 'S' ? 'Activo' : objForm.estado == 'N' ? 'Anulado' : objForm.estado == 'P' ? 'Pagado' : 'Reversado' }}
            </span>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label" for="">Objeto RP:</label>
        <input type="text" v-model="objForm.objeto" disabled>
    </div>
    <div class="form-control">
        <label class="form-label">Tercero <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input
                type="text"
                class="bg-warning cursor-pointer w-25"
                v-model="objForm.tercero.cedulanit"
                :disabled="objForm.estado != 'S'"
                @dblclick="if(objForm.estado == 'S'){ isModalTercero=true; getSearch(1,'terceros'); }"
            >
            <input type="text" :value="objForm.tercero.nombre" disabled>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in alertas" :key="index">{{data}}</li>
            <li class="text-danger" v-for="(data,index) in errores.tercero" :key="index">{{data}}</li>
        </ul>
    </div>
    <div class="form-control">
        <label class="form-label" for="">Detalle orden <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="objForm.objeto_orden" :disabled="objForm.estado != 'S'">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.objeto_orden" :key="index">{{data}}</li></ul>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label" for="">Valor RP:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.valor_rp))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Saldo:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.saldo_rp))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Pago vig anterior:</label>
            <input type="text" class="text-right" v-model="objForm.pagos_vigencia_formato" :disabled="objForm.estado != 'S'" @input="formatInputNumber(objForm,'pagos_vigencia_formato','pagos_vigencia')" @change="updateBaseRete();">
        </div>
        <div class="form-control">
            <label class="form-label" for="">Base:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(totalBase))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Retenciones:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(totalRetenciones))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Iva:</label>
            <input type="text" class="text-right" v-model="objForm.iva_formato" :disabled="objForm.estado != 'S'" @input="formatInputNumber(objForm,'iva_formato','iva'); updateBaseRete();" @change="updateBaseRete();">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.iva" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Valor a pagar:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(totalPago))" disabled>
        </div>
        <div class="form-control" v-if="objForm.iva > 0">
            <label class="form-label" for="">Iva descontable:</label>
            <select v-model="objForm.iva_descontable" :disabled="objForm.estado != 'S'">
                <option value="1">No aplica</option>
                <option value="2">Si aplica</option>
            </select>
        </div>
        <div class="form-control" v-if="objForm.iva > 0">
            <label class="form-label" for="">Cuenta iva descontable:</label>
            <input 
                type="number" 
                class="bg-warning cursor-pointer" 
                v-model="objForm.iva_cuenta_descontable" 
                :disabled="objForm.estado != 'S'"
                @dblclick="if(objForm.estado == 'S'){ tipoCuenta='descontable'; isModalCuentasContables=true; getSearch(1,'cuentas_contables'); }" 
                readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.iva_cuenta_descontable" :key="index">{{data}}</li></ul>
        </div>
    </div>
</div>
<ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
<ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.pagos_anteriores" :key="index">{{data}}</li></ul>
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Orden de pago</div>
    <div class="nav-item" @click="showTab(2)">Pagos anteriores</div>
    <div class="nav-item" @click="showTab(3)">Retenciones</div>
    <div class="nav-item" @click="showTab(4)">Contabilidad</div>
</div>

<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
        <div class="table-responsive" style="height:55vh">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Vig. gasto</th>
                        <th>Dependencia</th>
                        <th>Medio pago</th>
                        <th>Cuenta</th>
                        <th>Fuente</th>
                        <th>Producto/Servicio</th>
                        <th>Indicador</th>
                        <th>BPIM</th>
                        <th>Meta</th>
                        <th>Saldo actual</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in objForm.detalle" :key="index" v-if="objForm.detalle.length > 0">
                        <td>{{data.vigencia_gasto.codigo+"-"+data.vigencia_gasto.nombre}}</td>
                        <td>{{data.dependencia.codigo+"-"+data.dependencia.nombre}}</td>
                        <td>{{data.medio_pago}}</td>
                        <td>{{data.cuenta.codigo+"-"+data.cuenta.nombre}}</td>
                        <td>{{data.fuente.codigo+"-"+data.fuente.nombre}}</td>
                        <td>{{data.producto_servicio.codigo+"-"+data.producto_servicio.nombre}}</td>
                        <td>{{data.indicador.codigo+"-"+data.indicador.nombre}}</td>
                        <td>{{data.bpim.codigo+"-"+data.bpim.nombre}}</td>
                        <td>{{data.meta.codigo+"-"+data.meta.nombre}}</td>
                        <td class="text-right">{{$formatNumber($parseDecimal(data.saldo_actual !== undefined ? data.saldo_actual : data.saldo))}}</td>
                        <td class="text-right w-25">
                            <div class="form-control">
                                <input
                                    type="text"
                                    class="text-right"
                                    v-model="data.saldo_formato"
                                    :disabled="objForm.estado != 'S'"
                                    @input="formatInputNumber(data,'saldo_formato','saldo'); validarRubroSaldo(data);"
                                    @change="validarRubroSaldo(data); updateBaseRete();"
                                    :aria-invalid="data.errores && data.errores.saldo && data.errores.saldo.length > 0 ? 'true' : 'false'"
                                >
                                <ul class="m-0 p-0 fs-22 list-style-none fw-bold" role="alert" v-if="data.errores && data.errores.saldo && data.errores.saldo.length > 0">
                                    <li class="text-danger" v-for="(error,e) in data.errores.saldo" :key="e">{{error}}</li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    <tr v-else><td colspan="11" class="text-center fw-bold">No hay datos</td></tr>
                    <tr class="text-right fw-bold">
                        <td colspan="9">Total</td>
                        <td>{{$formatNumber($parseDecimal(totalSaldoActual))}}</td>
                        <td>{{$formatNumber($parseDecimal(totalOrden))}}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="nav-content">
        <div class="table-responsive" style="height:45vh">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>No. orden</th>
                        <th>Fecha</th>
                        <th>RP</th>
                        <th>Tercero</th>
                        <th>Valor</th>
                        <th>Opciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in objForm.pagos_anteriores" :key="index" v-if="objForm.pagos_anteriores.length > 0">
                        <td>{{data.id}}</td>
                        <td>{{data.fecha}}</td>
                        <td>{{data.rp}}</td>
                        <td>{{data.tercero+" - "+data.tercero_nombre}}</td>
                        <td>
                            <div class="form-control">
                                <input
                                    type="text"
                                    class="text-right"
                                    v-model="data.valor_formato"
                                    :disabled="objForm.estado != 'S' || !puedeAmortizarPagoAnterior(data)"
                                    @input="formatInputNumber(data,'valor_formato','valor'); validarPagoAnterior(data);"
                                    @change="validarPagoAnterior(data); updateBaseRete();"
                                    :aria-invalid="data.errores && data.errores.length > 0 ? 'true' : 'false'"
                                >
                                <ul class="m-0 p-0 fs-22 list-style-none fw-bold" role="alert" v-if="data.errores && data.errores.length > 0">
                                    <li class="text-danger" v-for="(error,e) in data.errores" :key="e">{{error}}</li>
                                </ul>
                            </div>
                        </td>
                        <td>
                            <div class="form-control w-50">
                                <div class="d-flex flex-column">
                                    <label :for="'labelCheckPago'+index" class="form-switch">
                                        <input type="checkbox" :id="'labelCheckPago'+index" v-model="data.pagos" :disabled="objForm.estado != 'S' || !puedeAmortizarPagoAnterior(data)" @change="validarPagoAnterior(data); updateBaseRete();">
                                        <span></span>
                                    </label>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr v-else><td colspan="6" class="text-center fw-bold">No hay datos</td></tr>
                    <tr class="text-right fw-bold">
                        <td colspan="4">Total base</td>
                        <td>{{$formatNumber($parseDecimal(totalPagosAnteriores))}}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="nav-content">
        <div class="d-flex" v-if="objForm.estado == 'S'">
            <div class="d-flex w-50">
                <div class="form-control">
                    <label class="form-label" for="">Retención y descuento:</label>
                    <select v-model="selectRetencion" @change="onSelectRetencion()">
                        <option value="">Seleccione ...</option>
                        <option v-for="(data,index) in arrRetenciones" :key="index" :value="data.id">{{data.codigo+" - "+data.nombre}}</option>
                    </select>
                </div>
                <div class="form-control w-50">
                    <div class="d-flex flex-column">
                        <label for="labelCheckAuto" class="mb-1">Automático: </label>
                        <label for="labelCheckAuto" class="form-switch">
                            <input type="checkbox" id="labelCheckAuto" v-model="objRetencion.auto" @change="calcularRetencion('auto',objRetencion)">
                            <span></span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="d-flex w-50">
                <div class="form-control">
                    <label class="form-label" for="">Porcentaje (%):</label>
                    <input type="text" class="text-right" :value="objRetencion.porcentaje" disabled>
                </div>
                <div class="form-control">
                    <label class="form-label" for="">Valor:</label>
                    <input type="text" class="text-right" :disabled="objRetencion.auto" v-model="objRetencion.valor_formato" @input="formatInputNumber(objRetencion,'valor_formato','valor')">
                </div>
                <div class="form-control">
                    <label class="form-label" for="">&nbsp;</label>
                    <app-button color="primary" @click="addItem()" class="justify-center">Agregar</app-button>
                </div>
            </div>
        </div>
        <div class="table-responsive" style="height:45vh">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Descuento</th>
                        <th>Automático</th>
                        <th>%</th>
                        <th>Base</th>
                        <th>Valor</th>
                        <th v-if="objForm.estado == 'S'">Opciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in objForm.descuentos" :key="index" v-if="objForm.descuentos.length > 0">
                        <td>{{data.nombre}}</td>
                        <td>
                            <div class="d-flex justify-center">
                                <div class="d-flex flex-column">
                                    <label :for="'labelCheckManual'+index" class="form-switch">
                                        <input type="checkbox" :id="'labelCheckManual'+index" v-model="data.auto" :disabled="objForm.estado != 'S'" @change="calcularRetencion('auto',data)">
                                        <span></span>
                                    </label>
                                </div>
                            </div>
                        </td>
                        <td class="text-center">{{data.porcentaje+"%"}}</td>
                        <td>
                            <div class="form-control">
                                <input
                                    type="text"
                                    class="text-right"
                                    v-model="data.base_formato"
                                    :disabled="objForm.estado != 'S'"
                                    @input="calcularRetencion('base', data)"
                                    @blur="formatInputNumber(data,'base_formato','base')"
                                >
                            </div>
                            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(error,e) in data.errores" :key="e">{{error}}</li></ul>
                        </td>
                        <td class="text-right">
                            <div class="form-control">
                                <input
                                    type="text"
                                    class="text-right"
                                    :disabled="objForm.estado != 'S' || data.auto"
                                    v-model="data.valor_formato"
                                    @input="calcularRetencion('valor', data)"
                                    @blur="formatInputNumber(data,'valor_formato','valor')"
                                >
                            </div>
                            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(error,e) in data.errores" :key="e">{{error}}</li></ul>
                        </td>
                        <td v-if="objForm.estado == 'S'">
                            <div class="d-flex justify-center">
                                <app-button btn="eliminar" @click="delItem(data.id)"></app-button>
                            </div>
                        </td>
                    </tr>
                    <tr v-else><td :colspan="objForm.estado == 'S' ? 6 : 5" class="text-center fw-bold">No hay datos</td></tr>
                    <tr class="text-right fw-bold">
                        <td colspan="4">Total</td>
                        <td>{{$formatNumber($parseDecimal(totalRetenciones))}}</td>
                        <td v-if="objForm.estado == 'S'"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="nav-content">
        <div class="table-responsive" style="height:55vh">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Vig. gasto</th>
                        <th>Dependencia</th>
                        <th>Medio pago</th>
                        <th>Cuenta</th>
                        <th>Fuente</th>
                        <th>Producto/Servicio</th>
                        <th>Indicador</th>
                        <th>BPIM</th>
                        <th>Meta</th>
                        <th>Valor</th>
                        <th>Cuenta débito</th>
                        <th>Cuenta crédito</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in objForm.detalle" :key="index" v-if="objForm.detalle.length > 0">
                        <td>{{data.vigencia_gasto.codigo+"-"+data.vigencia_gasto.nombre}}</td>
                        <td>{{data.dependencia.codigo+"-"+data.dependencia.nombre}}</td>
                        <td>{{data.medio_pago}}</td>
                        <td>{{data.cuenta.codigo+"-"+data.cuenta.nombre}}</td>
                        <td>{{data.fuente.codigo+"-"+data.fuente.nombre}}</td>
                        <td>{{data.producto_servicio.codigo+"-"+data.producto_servicio.nombre}}</td>
                        <td>{{data.indicador.codigo+"-"+data.indicador.nombre}}</td>
                        <td>{{data.bpim.codigo+"-"+data.bpim.nombre}}</td>
                        <td>{{data.meta.codigo+"-"+data.meta.nombre}}</td>
                        <td class="text-right">{{$formatNumber($parseDecimal(data.saldo))}}</td>
                        <td class="w-50">
                            <div class="form-control">
                                <select v-model="data.cuenta_destino.debito_seleccionada" :disabled="objForm.estado != 'S'">
                                    <option value="">Seleccione</option>
                                    <option v-for="(cuenta,j) in data.cuenta_destino.cuentas" :key="j" :value="cuenta.cuenta_debito">{{cuenta.cuenta_debito}}</option>
                                </select>
                                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                                    <li class="text-danger" v-for="(data,index) in data.errores.debito" :key="index">{{data}}</li>
                                </ul>
                            </div>
                        </td>
                        <td class="w-50">
                            <div class="form-control">
                                <input type="text" :value="data.cuenta_destino.credito_seleccionada" disabled>
                                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                                    <li class="text-danger" v-for="(data,index) in data.errores.credito" :key="index">{{data}}</li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    <tr v-else><td colspan="12" class="text-center fw-bold">No hay datos</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>
