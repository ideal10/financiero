<?php 
    headerAdmin($data); 
    getModal("modalTerceros",$data);
?>
<div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label " for="">Fecha <span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="objForm.fecha" @change="cambiaFecha()">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Medio de pago <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objForm.medioDePago">
                    <option value="-1">Seleccione...</option>
                    <option value="1">Con SF</option>
                    <option value="2">Sin SF</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.medioDePago" :key="index">{{data}}</li></ul>
            </div>
        </div>
        <div class="d-flex w-50">
            <div class="form-control w-50">
                <div class="d-flex flex-column">
                    <label for="labelCheckAnticipo" class="mb-1">Anticipo: </label>
                    <label for="labelCheckAnticipo" class="form-switch">
                        <input type="checkbox" id="labelCheckAnticipo" v-model="objForm.anticipo" @change="validar()">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control w-50">
                <div class="d-flex flex-column">
                    <label for="labelCheckComision" class="mb-1">Comisión: </label>
                    <label for="labelCheckComision" class="form-switch">
                        <input type="checkbox" id="labelCheckComision" v-model="objForm.comision" @change="validar()">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Tipo de entrada <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objForm.selectipo" @change="refrescar()">
                    <option value="rp">Registro Presupuestal</option>
                    <option value="servicio">Entrada de Servicio</option>
                </select>
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control" v-if="objForm.selectipo == 'rp'">
                <label class="form-label" for="">Registro <span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="bg-warning cursor-pointer" v-model="objForm.rp" @change="buscarp()">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.rp" :key="index">{{data}}</li></ul>
            </div>
            <div class="form-control" v-else>
                <label class="form-label" for="">Servicio <span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="bg-warning cursor-pointer" v-model="objForm.servicio" @change="buscarp()" disabled>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.servicio" :key="index">{{data}}</li></ul>
            </div>
            <div class="form-control">
                <label class="form-label" for="">CDP:</label>
                <input type="text" class="text-right" v-model="objForm.cdp" disabled>
            </div>
        </div>
        <div class="form-control w-50">
            <label class="form-label" for="">Detalle RP:</label>
            <input type="text" v-model="objForm.detallecdp" disabled>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label">Tercero <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" class="bg-warning cursor-pointer w-25" v-model="objForm.tercero.cedulanit" @dblclick="isModalTercero=true;getSearch(1,'terceros')">
            <input type="text" :value="objForm.tercero.nombre" disabled>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tercero" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label " for="">Detalle orden <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="objForm.detallegreso">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detallegreso" :key="index">{{data}}</li></ul>
    </div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label " for="">Valor RP:</label>
                <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.valorrp))" disabled>
            </div>
            <div class="form-control">
                <label class="form-label " for="">Saldo:</label>
                <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.saldorp))" disabled>
            </div>
            <div class="form-control">
                <label class="form-label " for="">Pagos vig. anterior:</label>
                <input type="text" class="text-right" v-model="objForm.pvigant" @blur="sumapagosant()">
            </div>
            <div class="form-control">
                <label class="form-label " for="">Valor a pagar:</label>
                <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.valor))" disabled>
            </div>
        </div>
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label " for="">Base:</label>
                <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.base))" disabled>
            </div>
            <div class="form-control">
                <label class="form-label " for="">Iva:</label>
                <input type="text" class="text-right" v-model="objForm.iva" @change="calcularpago()" @blur="calcularpago()">
            </div>
            <div class="form-control" v-if="objForm.iva > 0">
                <label class="form-label" for="">Iva descontable:</label>
                <select v-model="objForm.ivaDescontable">
                    <option value="1">No aplica</option>
                    <option value="2">Si aplica</option>
                </select>
            </div>
            <div class="form-control" v-if="objForm.iva > 0">
                <label class="form-label " for="">Cuenta iva descontable:</label>
                <input type="number" class="bg-warning cursor-pointer" v-model="objForm.cuentaIvaDescontable" @dblclick="isModalCuentaIva=true" readonly>
            </div>
        </div>
    </div>
</div>
<ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Orden de pago</div>
    <div class="nav-item" @click="showTab(2)">Retenciones</div>
    <div class="nav-item" @click="showTab(3)">Cuenta por pagar</div>
    <div class="nav-item" v-show="objForm.selectipo == 'servicio'" @click="showTab(4)">Pagos autorizados</div>
    <div class="nav-item" @click="showTab(5)">Pagos anteriores</div>
    <div class="nav-item" @click="showTab(6)">Contabilidad</div>
</div>

<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
        <div class="table-responsive" style="height:55vh">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Vig. gasto</th>
                        <th>Sec. presupuestal</th>
                        <th>Medio pago</th>
                        <th>Cuenta</th>
                        <th>Nombre cuenta</th>
                        <th>Fuente</th>
                        <th>Producto/Servicio</th>
                        <th>Programático MGA</th>
                        <th>BPIM</th>
                        <th>Meta</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in objForm.detalle" :key="index" v-if="objForm.detalle.length > 0">
                        <td>{{data.dvigenciaGasto}}</td>
                        <td>{{data.dseccion_presupuestal+" - "+data.dnombreseccion_presupuestal}}</td>
                        <td>{{data.medio_pago}}</td>
                        <td>{{data.dcuentas}}</td>
                        <td>{{data.dncuentas}}</td>
                        <td>{{data.drecursos+" - "+data.dnrecursos}}</td>
                        <td>{{data.productoServicio+" - "+data.nombreProductoServicio}}</td>
                        <td>{{data.indicador_producto}}</td>
                        <td>{{data.bpim}}</td>
                        <td class="text-center">{{data.dmeta}}</td>
                        <td class="text-right">{{$formatNumber($parseDecimal(data.dvalores))}}</td>
                    </tr>
                    <tr v-else><td colspan="11" class="text-center fw-bold">No hay datos</td></tr>
                    <tr class="text-right fw-bold">
                        <td colspan="10">Total</td>
                        <td>{{$formatNumber($parseDecimal(objForm.totalc))}}</td>
                    </tr>
                    <tr class="fw-bold bg-blue-light">
                        <td>Son:</td>
                        <td colspan="10">{{objForm.letras}}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="nav-content">
        <div class="d-flex">
            <div class="d-flex w-50">
                <div class="form-control">
                    <label class="form-label" for="">Retención y descuento:</label>
                    <select v-model="objForm.retencion" @change="validar()">
                        <option value="">Seleccione ...</option>
                        <option v-for="(data,index) in arrRetenciones" :key="index" :value="data.id">{{data.codigo+" - "+data.nombre}}</option>
                    </select>
                </div>
                <div class="form-control w-50">
                    <div class="d-flex flex-column">
                        <label for="labelCheckManual" class="mb-1">Automático: </label>
                        <label for="labelCheckManual" class="form-switch">
                            <input type="checkbox" id="labelCheckManual" v-model="objForm.manual" @change="validar()">
                            <span></span>
                        </label>
                    </div>
                </div>
            </div>
            <div class="d-flex w-50">
                <div class="form-control">
                    <label class="form-label " for="">Porcentaje (%):</label>
                    <input type="text" class="text-right" v-model="objForm.porcentaje" disabled>
                </div>
                <div class="form-control">
                    <label class="form-label " for="">Valor:</label>
                    <input type="text" class="text-right" v-model="objForm.vporcentaje" :disabled="objForm.vporcentajeBloqueado">
                </div>
                <div class="form-control">
                    <label class="form-label " for="">&nbsp;</label>
                    <app-button color="primary" @click="agregardetalled()">Agregar</app-button>
                </div>
            </div>
        </div>
        <div class="table-responsive" style="height:45vh">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Descuento</th>
                        <th>%</th>
                        <th>Base</th>
                        <th>Valor</th>
                        <th>Opciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in objForm.descuentos" :key="index" v-if="objForm.descuentos.length > 0">
                        <td>{{data.dndescuentos}}</td>
                        <td class="text-right">{{data.dporcentajes+"%"}}</td>
                        <td><input type="text" class="text-right" v-model="data.dbases" @blur="calcularValor(index)"></td>
                        <td class="text-right">{{$formatNumber($parseDecimal(data.ddesvalores))}}</td>
                        <td>
                            <div class="d-flex justify-center">
                                <app-button btn="eliminar" @click="eliminard(index)"></app-button>
                            </div>
                        </td>
                    </tr>
                    <tr v-else><td colspan="5" class="text-center fw-bold">No hay datos</td></tr>
                    <tr class="text-right fw-bold">
                        <td colspan="3">Total</td>
                        <td>{{$formatNumber($parseDecimal(objForm.totaldes))}}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="nav-content">
        <div class="d-flex">
            <div class="d-flex w-50">
                <div class="form-control">
                    <label class="form-label " for="">Cuenta contable:</label>
                    <input type="text" v-model="objForm.cuentapagar" disabled>
                </div>
                <div class="form-control">
                    <label class="form-label " for="">Valor retenciones:</label>
                    <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.valorretencion))" disabled>
                </div>
            </div>
            <div class="d-flex w-50">
                <div class="form-control">
                    <label class="form-label " for="">Valor orden de pago:</label>
                    <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.valoregreso))" disabled>
                </div>
                <div class="form-control">
                    <label class="form-label " for="">Valor cuenta por pagar:</label>
                    <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.valorcheque))" disabled>
                </div>
            </div>
        </div>
    </div>
    <div class="nav-content">
        <div class="table-responsive" style="height:45vh">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>No. pago</th>
                        <th>No. servicio</th>
                        <th>Valor autorizado</th>
                        <th>Saldo</th>
                        <th>Opciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in objForm.pagosAutorizados" :key="index" v-if="objForm.pagosAutorizados.length > 0">
                        <td>{{data.posicion}}</td>
                        <td>{{objForm.servicio}}</td>
                        <td class="text-right">{{$formatNumber($parseDecimal(data.valauto))}}</td>
                        <td class="text-right">{{$formatNumber($parseDecimal(data.salauto))}}</td>
                        <td>
                            <div class="d-flex justify-center">
                                <input type="checkbox" v-model="data.agrega" :disabled="data.bloqueos == 1" @change="sumatotal(index)">
                            </div>
                        </td>
                    </tr>
                    <tr v-else><td colspan="5" class="text-center fw-bold">No hay datos</td></tr>
                    <tr class="text-right fw-bold">
                        <td colspan="2">Total pago</td>
                        <td>{{$formatNumber($parseDecimal(objForm.sumarauto))}}</td>
                        <td>{{$formatNumber($parseDecimal(objForm.saldoauto))}}</td>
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
                        <th>No. orden</th>
                        <th>Fecha</th>
                        <th>RP</th>
                        <th>Tercero</th>
                        <th>Valor</th>
                        <th>Opciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in objForm.pagosAnteriores" :key="index" v-if="objForm.pagosAnteriores.length > 0">
                        <td>{{data.pcxp}}</td>
                        <td>{{data.pfecha}}</td>
                        <td>{{data.prp}}</td>
                        <td>{{data.pter+" - "+data.nter}}</td>
                        <td><input type="text" class="text-right" v-model="data.pvalores" @blur="sumapagosant()"></td>
                        <td>
                            <div class="d-flex justify-center">
                                <input type="checkbox" v-model="data.pagos" @change="sumapagosant()">
                            </div>
                        </td>
                    </tr>
                    <tr v-else><td colspan="6" class="text-center fw-bold">No hay datos</td></tr>
                    <tr class="text-right fw-bold">
                        <td colspan="4">Total base</td>
                        <td>{{$formatNumber($parseDecimal(objForm.sumarbase))}}</td>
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
                        <th>Vig. gasto</th>
                        <th>Sec. presupuestal</th>
                        <th>Cuenta</th>
                        <th>Nombre cuenta</th>
                        <th>Fuente</th>
                        <th>Sector</th>
                        <th>Producto/Servicio</th>
                        <th>Programático MGA</th>
                        <th>Medio de pago</th>
                        <th>Valor</th>
                        <th>Cuenta débito</th>
                        <th>Cuenta crédito</th>
                        <th>Contabiliza</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in objForm.detalle" :key="index" v-if="objForm.detalle.length > 0">
                        <td>{{data.dvigenciaGasto}}</td>
                        <td>{{data.dseccion_presupuestal+" - "+data.dnombreseccion_presupuestal}}</td>
                        <td>{{data.dcuentas}}</td>
                        <td>{{data.dncuentas}}</td>
                        <td>{{data.drecursos+" - "+data.dnrecursos}}</td>
                        <td>{{data.sector+" - "+data.nombreSector}}</td>
                        <td>{{data.productoServicio+" - "+data.nombreProductoServicio}}</td>
                        <td>{{data.indicador_producto}}</td>
                        <td>{{data.medio_pago}}</td>
                        <td class="text-right">{{$formatNumber($parseDecimal(data.dvalores))}}</td>
                        <td><input type="text" class="bg-warning cursor-pointer" v-model="data.cuentaDebito" @dblclick="isModalCuentaContable=true;indexCuenta=index;tipoCuenta='debito'" readonly></td>
                        <td><input type="text" class="bg-warning cursor-pointer" v-model="data.cuentaCredito" @dblclick="isModalCuentaContable=true;indexCuenta=index;tipoCuenta='credito'" readonly></td>
                        <td>
                            <div class="d-flex justify-center">
                                <label :for="'labelCheckContabiliza'+index" class="form-switch">
                                    <input type="checkbox" :id="'labelCheckContabiliza'+index" v-model="data.contabiliza" disabled>
                                    <span></span>
                                </label>
                            </div>
                        </td>
                    </tr>
                    <tr v-else><td colspan="13" class="text-center fw-bold">No hay datos</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>
