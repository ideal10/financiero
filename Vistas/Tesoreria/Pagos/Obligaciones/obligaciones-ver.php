<?php headerAdmin($data); ?>
<div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label" for="">Código:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="nextItem('prev')">&lt;</button>
                    <input type="text" style="text-align:center;" v-model="objForm.consecutivo" @change="nextItem()">
                    <button type="button" class="btn btn-primary" @click="nextItem('next')">&gt;</button>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Fecha:</label>
                <input type="date" v-model="objForm.fecha" disabled>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Medio de pago:</label>
                <select v-model="objForm.medio_pago" disabled>
                    <option value="">Seleccione</option>
                    <option value="1">CSF</option>
                    <option value="2">SSF</option>
                </select>
            </div>
        </div>
        <div class="d-flex w-50">
            <div class="form-control w-50">
                <div class="d-flex flex-column">
                    <label for="labelCheckAnticipo" class="mb-1">Anticipo: </label>
                    <label for="labelCheckAnticipo" class="form-switch">
                        <input type="checkbox" id="labelCheckAnticipo" v-model="objForm.anticipo" disabled>
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control w-50">
                <div class="d-flex flex-column">
                    <label for="labelCheckComision" class="mb-1">Comisión: </label>
                    <label for="labelCheckComision" class="form-switch">
                        <input type="checkbox" id="labelCheckComision" v-model="objForm.comision" disabled>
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
    </div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label" for="">RP:</label>
                <input type="text" class="text-right" v-model="objForm.rp" disabled>
            </div>
            <div class="form-control">
                <label class="form-label" for="">CDP:</label>
                <input type="text" class="text-right" v-model="objForm.cdp" disabled>
            </div>
        </div>
        <div class="form-control w-50">
            <label class="form-label" for="">Objeto RP:</label>
            <input type="text" v-model="objForm.objeto" disabled>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label">Tercero:</label>
        <div class="d-flex">
            <input type="text" class="w-25" v-model="objForm.tercero.cedulanit" disabled>
            <input type="text" :value="objForm.tercero.nombre" disabled>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in alertas" :key="index">{{data}}</li>
        </ul>
    </div>
    <div class="form-control">
        <label class="form-label" for="">Detalle orden:</label>
        <input type="text" v-model="objForm.objeto_orden" disabled>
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
            <input type="text" class="text-right" v-model="objForm.pagos_vigencia_formato" disabled>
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
            <input type="text" class="text-right" v-model="objForm.iva_formato" disabled>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Valor a pagar:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(totalPago))" disabled>
        </div>
        <div class="form-control" v-if="objForm.iva > 0">
            <label class="form-label" for="">Iva descontable:</label>
            <select v-model="objForm.iva_descontable" disabled>
                <option value="1">No aplica</option>
                <option value="2">Si aplica</option>
            </select>
        </div>
        <div class="form-control" v-if="objForm.iva > 0">
            <label class="form-label" for="">Cuenta iva descontable:</label>
            <input type="text" v-model="objForm.iva_cuenta_descontable" disabled>
        </div>
    </div>
</div>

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
                        <td class="text-right w-25">
                            <div class="form-control">
                                <input type="text" class="text-right" v-model="data.saldo_formato" disabled>
                            </div>
                        </td>
                    </tr>
                    <tr v-else><td colspan="10" class="text-center fw-bold">No hay datos</td></tr>
                    <tr class="text-right fw-bold">
                        <td colspan="9">Total</td>
                        <td>{{$formatNumber($parseDecimal(totalOrden))}}</td>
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
                                <input type="text" class="text-right" v-model="data.valor_formato" disabled>
                            </div>
                        </td>
                        <td>
                            <div class="form-control w-50">
                                <div class="d-flex flex-column">
                                    <label :for="'labelCheckPago'+index" class="form-switch">
                                        <input type="checkbox" :id="'labelCheckPago'+index" v-model="data.pagos" disabled>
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
        <div class="table-responsive" style="height:55vh">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Descuento</th>
                        <th>Automático</th>
                        <th>%</th>
                        <th>Base</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in objForm.descuentos" :key="index" v-if="objForm.descuentos.length > 0">
                        <td>{{data.nombre}}</td>
                        <td>
                            <div class="d-flex justify-center">
                                <div class="d-flex flex-column">
                                    <label :for="'labelCheckManual'+index" class="form-switch">
                                        <input type="checkbox" :id="'labelCheckManual'+index" v-model="data.auto" disabled>
                                        <span></span>
                                    </label>
                                </div>
                            </div>
                        </td>
                        <td class="text-center">{{data.porcentaje+"%"}}</td>
                        <td>
                            <div class="form-control">
                                <input type="text" class="text-right" v-model="data.base_formato" disabled>
                            </div>
                        </td>
                        <td class="text-right">
                            <div class="form-control">
                                <input type="text" class="text-right" v-model="data.valor_formato" disabled>
                            </div>
                        </td>
                    </tr>
                    <tr v-else><td colspan="5" class="text-center fw-bold">No hay datos</td></tr>
                    <tr class="text-right fw-bold">
                        <td colspan="4">Total</td>
                        <td>{{$formatNumber($parseDecimal(totalRetenciones))}}</td>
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
                                <input type="text" :value="data.cuenta_destino.debito_seleccionada" disabled>
                            </div>
                        </td>
                        <td class="w-50">
                            <div class="form-control">
                                <input type="text" :value="data.cuenta_destino.credito_seleccionada" disabled>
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
