<div v-if="tieneObligacion">
    <h2 class="titulos m-0">
        Información de la Obligación #{{ objForm.obligacion.consecutivo }}
        <span v-if="objForm.pagado_previo_bruto > 0" class="badge badge-primary">Con abonos previos</span>
        <span v-if="!permiteParcial" class="badge badge-danger">Pago total obligatorio (retenciones en egreso)</span>
    </h2>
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
            <label class="form-label">Valor obligación (Bruto):</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.valor_obligacion_bruto))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Pagos previos:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.pagado_previo_bruto))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Saldo disponible por pagar:</label>
            <input type="text" class="text-right fw-bold" :value="$formatNumber($parseDecimal(totalSaldoDisponible))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Valor a pagar (Bruto):</label>
            <input type="text" class="text-right fw-bold" :value="$formatNumber($parseDecimal(totalEgresoBruto))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Retenciones:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(totalEgresoRetenciones))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Neto a pagar:</label>
            <input type="text" class="text-right fw-bold" :value="$formatNumber($parseDecimal(totalEgresoNeto))" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">Saldo por pagar:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(saldoRestanteObligacion))" disabled>
        </div>
    </div>

    <div v-if="objForm.egresos_previos && objForm.egresos_previos.length > 0" class="mb-2">
        <h2 class="titulos m-0">Egresos previos activos sobre esta obligación ({{ objForm.egresos_previos.length }})</h2>
        <div class="table-responsive" style="max-height:18vh">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>N° Egreso</th>
                        <th>Fecha</th>
                        <th>Forma de pago</th>
                        <th>Cheque / Transf.</th>
                        <th>Valor bruto</th>
                        <th>Retenciones</th>
                        <th>Neto pagado</th>
                        <th>Ver</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(eg, idx) in objForm.egresos_previos" :key="eg.id_egreso ?? idx">
                        <td class="text-center">{{ eg.id_egreso }}</td>
                        <td class="text-center">{{ eg.fecha }}</td>
                        <td class="text-center">{{ eg.pago ? eg.pago : 'SSF' }}</td>
                        <td class="text-center">{{ eg.cheque }}</td>
                        <td class="text-right">{{ $formatNumber($parseDecimal(eg.valortotal)) }}</td>
                        <td class="text-right">{{ $formatNumber($parseDecimal(eg.retenciones)) }}</td>
                        <td class="text-right fw-bold">{{ $formatNumber($parseDecimal(eg.valorpago)) }}</td>
                        <td class="text-center">
                            <app-button btn="editar" size="sm" @click="view(eg.id_egreso)"></app-button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<ul class="m-0 p-0 fs-22 list-style-none fw-bold">
    <li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li>
</ul>

<div class="d-flex justify-between align-items-center">
    <div ref="rTabs" class="nav-tabs p-1">
        <div class="nav-item active" @click="showTab(1)">Orden de pago</div>
        <div class="nav-item" @click="showTab(2)">Retenciones</div>
        <div class="nav-item" @click="showTab(3)">Contabilidad</div>
    </div>
    <div v-if="tieneObligacion && puedeEditar && permiteParcial" class="p-1">
        <button type="button" class="btn btn-primary" @click="saldarTotal()">Saldar total</button>
    </div>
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
                        <th>Obligación</th>
                        <th>Pagos previos</th>
                        <th>Saldo disponible</th>
                        <th>Valor a pagar (Bruto)</th>
                        <th>Retención prop.</th>
                        <th>Neto a pagar</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in detalleObligacion" :key="data.id_orden_det ?? index" v-if="detalleObligacion.length > 0">
                        <td>{{data.vigencia_gasto.codigo+"-"+data.vigencia_gasto.nombre}}</td>
                        <td>{{data.dependencia.codigo+"-"+data.dependencia.nombre}}</td>
                        <td>{{data.medio_pago}}</td>
                        <td>{{data.cuenta.codigo+"-"+data.cuenta.nombre}}</td>
                        <td>{{data.fuente.codigo+"-"+data.fuente.nombre}}</td>
                        <td>{{data.producto_servicio.codigo+"-"+data.producto_servicio.nombre}}</td>
                        <td>{{data.indicador.codigo+"-"+data.indicador.nombre}}</td>
                        <td>{{data.bpim.codigo+"-"+data.bpim.nombre}}</td>
                        <td>{{data.meta.codigo+"-"+data.meta.nombre}}</td>
                        <td class="text-right">{{$formatNumber($parseDecimal(data.valor_obligado !== undefined ? data.valor_obligado : data.saldo))}}</td>
                        <td class="text-right">{{$formatNumber($parseDecimal(data.pagado_previo_bruto || 0))}}</td>
                        <td class="text-right fw-bold">{{$formatNumber($parseDecimal(data.saldo_disponible !== undefined ? data.saldo_disponible : data.saldo))}}</td>
                        <td class="text-right w-25">
                            <div class="form-control">
                                <input
                                    type="text"
                                    class="text-right"
                                    v-model="data.valor_aplicar_formato"
                                    :disabled="!puedeEditar || !permiteParcial || (data.saldo_disponible <= 0 && data.valor_aplicar <= 0)"
                                    @input="onInputValorRubro(data)"
                                    @change="onInputValorRubro(data)"
                                    :aria-invalid="data.errores_egreso && data.errores_egreso.length > 0 ? 'true' : 'false'"
                                >
                                <ul class="m-0 p-0 fs-22 list-style-none fw-bold" role="alert" v-if="data.errores_egreso && data.errores_egreso.length > 0">
                                    <li class="text-danger" v-for="(err,e) in data.errores_egreso" :key="e">{{err}}</li>
                                </ul>
                            </div>
                        </td>
                        <td class="text-right">{{$formatNumber($parseDecimal(data.valor_retencion_egreso || 0))}}</td>
                        <td class="text-right fw-bold">{{$formatNumber($parseDecimal(data.valor_neto_egreso || 0))}}</td>
                    </tr>
                    <tr v-else><td colspan="15" class="text-center fw-bold">No hay datos</td></tr>
                    <tr class="text-right fw-bold" v-if="detalleObligacion.length > 0">
                        <td colspan="9">Total</td>
                        <td>{{$formatNumber($parseDecimal(totalObligado))}}</td>
                        <td>{{$formatNumber($parseDecimal(totalPagadoPrevio))}}</td>
                        <td>{{$formatNumber($parseDecimal(totalSaldoDisponible))}}</td>
                        <td>{{$formatNumber($parseDecimal(totalEgresoBruto))}}</td>
                        <td>{{$formatNumber($parseDecimal(totalEgresoRetenciones))}}</td>
                        <td>{{$formatNumber($parseDecimal(totalEgresoNeto))}}</td>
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
                        <th>Base obligación</th>
                        <th>Valor obligación</th>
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
                        <td colspan="4">Total retenciones obligación</td>
                        <td>{{$formatNumber($parseDecimal(totalRetencionesObligacion))}}</td>
                    </tr>
                    <tr class="text-right fw-bold" v-if="descuentosObligacion.length > 0">
                        <td colspan="4">Retenciones aplicadas a este egreso</td>
                        <td>{{$formatNumber($parseDecimal(totalEgresoRetenciones))}}</td>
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
                        <th>Bruto este egreso</th>
                        <th>Neto a girar</th>
                        <th>Cuenta débito (Oblig.)</th>
                        <th>Cuenta crédito / CxP (Déb. Egreso)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in detalleObligacion" :key="data.id_orden_det ?? index" v-if="detalleObligacion.length > 0">
                        <td>{{data.vigencia_gasto.codigo+"-"+data.vigencia_gasto.nombre}}</td>
                        <td>{{data.dependencia.codigo+"-"+data.dependencia.nombre}}</td>
                        <td>{{data.medio_pago}}</td>
                        <td>{{data.cuenta.codigo+"-"+data.cuenta.nombre}}</td>
                        <td>{{data.fuente.codigo+"-"+data.fuente.nombre}}</td>
                        <td>{{data.producto_servicio.codigo+"-"+data.producto_servicio.nombre}}</td>
                        <td>{{data.indicador.codigo+"-"+data.indicador.nombre}}</td>
                        <td>{{data.bpim.codigo+"-"+data.bpim.nombre}}</td>
                        <td>{{data.meta.codigo+"-"+data.meta.nombre}}</td>
                        <td class="text-right">{{$formatNumber($parseDecimal(data.valor_aplicar || 0))}}</td>
                        <td class="text-right fw-bold">{{$formatNumber($parseDecimal(data.valor_neto_egreso || 0))}}</td>
                        <td class="text-center">{{data.cuenta_destino ? data.cuenta_destino.debito_seleccionada : ''}}</td>
                        <td class="text-center fw-bold">{{data.cuenta_destino ? data.cuenta_destino.credito_seleccionada : ''}}</td>
                    </tr>
                    <tr v-else><td colspan="13" class="text-center fw-bold">No hay datos</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
