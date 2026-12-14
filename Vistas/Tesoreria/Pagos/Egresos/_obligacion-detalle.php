<div v-if="tieneObligacion">
    <h2 class="titulos m-0">Información de la Obligación #{{ objForm.obligacion.consecutivo }}</h2>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label">RP:</label>
            <input type="text" class="text-right" :value="objForm.obligacion.rp" disabled>
        </div>
        <div class="form-control w-25">
            <label class="form-label">CDP:</label>
            <input type="text" class="text-right" :value="objForm.obligacion.cdp" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Fecha obligación:</label>
            <input type="date" :value="objForm.obligacion.fecha" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Medio de pago:</label>
            <select :value="objForm.obligacion.medio_pago" disabled>
                <option value="">Seleccione</option>
                <option value="1">CSF</option>
                <option value="2">SSF</option>
            </select>
        </div>
        <div class="form-control w-25">
            <div class="d-flex flex-column">
                <label class="mb-1">Anticipo:</label>
                <label class="form-switch">
                    <input type="checkbox" :checked="objForm.obligacion.anticipo" disabled>
                    <span></span>
                </label>
            </div>
        </div>
        <div class="form-control w-25">
            <div class="d-flex flex-column">
                <label class="mb-1">Comisión:</label>
                <label class="form-switch">
                    <input type="checkbox" :checked="objForm.obligacion.comision" disabled>
                    <span></span>
                </label>
            </div>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label">Objeto RP:</label>
        <input type="text" :value="objForm.obligacion.objeto" disabled>
    </div>
    <div class="form-control">
        <label class="form-label">Tercero:</label>
        <div class="d-flex">
            <input type="text" class="w-25" :value="objForm.obligacion.tercero ? objForm.obligacion.tercero.cedulanit : ''" disabled>
            <input type="text" :value="objForm.obligacion.tercero ? objForm.obligacion.tercero.nombre : ''" disabled>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in alertas" :key="index">{{data}}</li>
        </ul>
    </div>
    <div class="form-control">
        <label class="form-label">Detalle orden:</label>
        <input type="text" :value="objForm.obligacion.objeto_orden" disabled>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Valor RP:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.obligacion.valor_rp))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Saldo RP:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.obligacion.saldo_rp))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Base:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.obligacion.base))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">IVA:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.obligacion.iva))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Valor orden:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.valor_orden))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Retenciones:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.valor_retenciones))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Valor a pagar:</label>
            <input type="text" class="text-right fw-bold" :value="$formatNumber($parseDecimal(objForm.valor_pagar))" disabled>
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
        <div class="table-responsive" style="height:50vh">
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
                    <tr v-for="(data,index) in detalleObligacion" :key="index" v-if="detalleObligacion.length > 0">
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
                        <td class="text-right">{{$formatNumber($parseDecimal(data.saldo))}}</td>
                    </tr>
                    <tr v-else><td colspan="11" class="text-center fw-bold">No hay datos</td></tr>
                    <tr class="text-right fw-bold" v-if="detalleObligacion.length > 0">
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
                        <th>Amortizado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in pagosAnterioresObligacion" :key="index" v-if="pagosAnterioresObligacion.length > 0">
                        <td class="text-center">{{data.id}}</td>
                        <td class="text-center">{{data.fecha}}</td>
                        <td class="text-center">{{data.rp}}</td>
                        <td>{{data.tercero+" - "+data.tercero_nombre}}</td>
                        <td class="text-right">{{$formatNumber($parseDecimal(data.valor))}}</td>
                        <td class="text-center">
                            <span class="badge" :class="data.pagos ? 'badge-success' : 'badge-danger'">
                                {{ data.pagos ? 'Sí' : 'No' }}
                            </span>
                        </td>
                    </tr>
                    <tr v-else><td colspan="6" class="text-center fw-bold">No hay datos</td></tr>
                    <tr class="text-right fw-bold" v-if="pagosAnterioresObligacion.length > 0">
                        <td colspan="4">Total base</td>
                        <td>{{$formatNumber($parseDecimal(totalPagosAnteriores))}}</td>
                        <td></td>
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
                        <th>Descuento</th>
                        <th>Automático</th>
                        <th>%</th>
                        <th>Base</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in descuentosObligacion" :key="index" v-if="descuentosObligacion.length > 0">
                        <td>{{data.nombre}}</td>
                        <td class="text-center">
                            <span class="badge" :class="data.auto ? 'badge-success' : 'badge-primary'">
                                {{ data.auto ? 'Automático' : 'Manual' }}
                            </span>
                        </td>
                        <td class="text-center">{{data.porcentaje+"%"}}</td>
                        <td class="text-right">{{$formatNumber($parseDecimal(data.base))}}</td>
                        <td class="text-right">{{$formatNumber($parseDecimal(data.valor))}}</td>
                    </tr>
                    <tr v-else><td colspan="5" class="text-center fw-bold">No hay datos</td></tr>
                    <tr class="text-right fw-bold" v-if="descuentosObligacion.length > 0">
                        <td colspan="4">Total</td>
                        <td>{{$formatNumber($parseDecimal(totalRetenciones))}}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="nav-content">
        <div class="table-responsive" style="height:50vh">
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
                        <th>Cuenta débito (Oblig.)</th>
                        <th>Cuenta crédito / CxP (Déb. Egreso)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in detalleObligacion" :key="index" v-if="detalleObligacion.length > 0">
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
                        <td class="text-center">{{data.cuenta_destino ? data.cuenta_destino.debito_seleccionada : ''}}</td>
                        <td class="text-center fw-bold">{{data.cuenta_destino ? data.cuenta_destino.credito_seleccionada : ''}}</td>
                    </tr>
                    <tr v-else><td colspan="12" class="text-center fw-bold">No hay datos</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
