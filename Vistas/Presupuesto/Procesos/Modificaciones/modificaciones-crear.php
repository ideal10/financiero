<?php 
    headerAdmin($data);
    getModal("modalFuentes");
    getModal("modalCuentasIngresosCcpet");
    getModal("modalCuentasGastosCcpet");
?>
<div>
    <div class="d-flex mb-3">
        <div class="form-control">
            <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="strFecha">
        </div>
        <div class="form-control">
            <label class="form-label">Acto administrativo <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectActo">
                <option value="">Seleccione</option>
                <option v-for="(data,index) in arrActos" :value="data.id">{{data.consecutivo+"-"+data.descripcion}}</option>
            </select>
        </div>
        <div class="form-control">
            <label class="form-label">Tipo de modificación <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectModificacion">
                <option value="">Seleccione</option>
                <option value="1">Adición</option>
                <option value="2">Reducción</option>
                <option value="3">Traslado</option>
            </select>
        </div>
        <div class="form-control" v-if="objActo.tipo == 'M'">
            <label class="form-label" for="">Adición:</label>
            <input  type="text" class="text-right" :value="$formatNumber(objActo.adicion)" disabled>
        </div>
        <div class="form-control" v-if="objActo.tipo == 'M'">
            <label class="form-label" for="">Reducción:</label>
            <input  type="text" class="text-right" :value="$formatNumber(objActo.reduccion)" disabled>
        </div>
        <div class="form-control" v-if="objActo.tipo == 'M'">
            <label class="form-label" for="">Traslados:</label>
            <input  type="text" class="text-right" :value="$formatNumber(objActo.traslado)" disabled>
        </div>
        <div class="form-control justify-between">
            <label for="labelCheckName3" class="me-2">Finalizar: </label>
            <div class="d-flex">
                <label for="labelCheckName3" class="form-switch">
                    <input type="checkbox" id="labelCheckName3" v-model="isFinalizar">
                    <span></span>
                </label>
            </div>
        </div>
    </div>
    <h2 class="titulos m-0">Detalle de modificación</h2>
    <div class="d-flex">
        <div class="w-50 d-flex">
            <div class="form-control" v-if="selectModificacion==3">
                <label class="form-label">Tipo de traslado <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectTraslado">
                    <option value="">Seleccione</option>
                    <option value="R">Contracrédito</option>
                    <option value="C">Crédito</option>
                </select>
            </div>
            <div class="form-control" v-if="selectModificacion!=3">
                <label class="form-label">Tipo de cuenta <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectTipoCuenta" @change="objCuenta = {nombre:'',codigo:''}">
                    <option value="I">Ingresos</option>
                    <option value="G">Gastos</option>
                </select>
            </div>
            <div class="form-control" v-show="selectTipoCuenta == 'G'">
                <label class="form-label">Tipo de gasto <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectTipoGasto">
                    <option value="1">Funcionamiento</option>
                    <option value="2">Servicio a la deuda</option>
                    <option value="3">Inversión</option>
                </select>
            </div>
        </div>
        <div class="w-50 d-flex">
            <div class="form-control">
                <label class="form-label">Rubro:</label>
                <input type="text" class="bg-warning cursor-pointer" @change="getRubro()" v-model="strRubro">
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="w-50 d-flex">
            <div class="form-control">
                <label class="form-label">Dependencia <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectDependencia">
                    <option value="">Seleccione</option>
                    <option v-for="(data,index) in arrDependencias" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label">Medio de pago <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectMedioPago">
                    <option value="">Seleccione</option>
                    <option value="CSF">CSF</option>
                    <option value="SSF">SSF</option>
                </select>
            </div>
        </div>
        <div class="w-50 d-flex">
            <div class="form-control">
                <label class="form-label">Vigencia de gasto <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectVigenciaGasto">
                    <option value="">Seleccione</option>
                    <option v-for="(data,index) in arrVigencias" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
                </select>
            </div>
            <div class="form-control" v-show="selectTipoGasto !=3">
                <label class="form-label">Área <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectArea">
                    <option value="">Seleccione</option>
                    <option v-for="(data,index) in arrAreas" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
                </select>
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="w-50 d-flex">
            <div class="form-control" v-show="selectTipoGasto !=3">
                <label class="form-label" for="">Cuenta presupuestal <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text"  class="colordobleclik w-25"  v-show="selectTipoCuenta == 'I'" v-model="objCuenta.codigo" @dblclick="isModalCuentasIngresosCcpet=true;getSearch(1,'cuentas_ingresos_ccpet')" @change="getSearch(1,'cuentas_ingresos_ccpet',objCuenta.codigo)" >
                    <input type="text"  class="colordobleclik w-25"  v-show="selectTipoCuenta == 'G'" v-model="objCuenta.codigo" @dblclick="isModalCuentasGastosCcpet=true;getSearch(1,'cuentas_gastos_ccpet')" @change="getSearch(1,'cuentas_gastos_ccpet',objCuenta.codigo)" >
                    <input type="text" disabled readonly v-model="objCuenta.nombre">
                </div>
            </div>
            <div class="form-control" v-show="selectTipoGasto !=3 && isClasificador">
                <label class="form-label" for="">Clasificador <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text"  class="colordobleclik w-25"  v-model="objClasificador.codigo" >
                    <input type="text" disabled readonly v-model="objClasificador.nombre">
                </div>
            </div>
            <div class="form-control" v-show="selectTipoGasto == 3">
                <label class="form-label" for="">Sector:</label>
                <input type="text"  disabled :value ="objProyecto.sector" >
            </div>
            <div class="form-control" v-show="selectTipoGasto == 3">
                <label class="form-label" for="">Programa:</label>
                <input type="text"  disabled :value ="objProyecto.programa" >
            </div>
            <div class="form-control" v-show="selectTipoGasto == 3">
                <label class="form-label" for="">Producto:</label>
                <input type="text"  disabled :value ="objProyecto.producto" >
            </div>
            <div class="form-control" v-show="selectTipoGasto == 3">
                <label class="form-label" for="">Indicador:</label>
                <input type="text"  disabled :value ="objProyecto.indicador" >
            </div>
            <div class="form-control" v-show="selectTipoGasto == 3">
                <label class="form-label" for="">Meta:</label>
                <input type="text"  disabled :value ="objProgramatico.codigo" >
            </div>
            <div class="form-control" v-show="selectTipoGasto == 3">
                <label class="form-label" for="">Bpin:</label>
                <input type="text"  disabled :value="objProyecto.codigo" >
            </div>
        </div>
        <div class="w-50 d-flex">
            <div class="form-control">
                <label class="form-label" for="">Fuente <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text"  class="colordobleclik w-25" v-model="objFuente.codigo" @dblclick="isModalFuente=true;getSearch(1,'fuentes')" @change="getSearch(1,'fuentes',objFuente.codigo);">
                    <input type="text" v-model="objFuente.nombre" disabled readonly>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label">Valor <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text">
                    <button type="button" class="btn btn-primary">Agregar</button>
                </div>
            </div>
        </div>
    </div>
    <div class="overflow-auto max-vh-30 overflow-x-hidden " >
        <table class="table table-hover fw-normal">
            <thead>
                <tr>
                    <th>Dependencia</th>
                    <th>Medio de pago</th>
                    <th>Vigencia del gasto</th>
                    <th>Rubro</th>
                    <th>Clasificador</th>
                    <th>{{selectModificacion==3 ? 'Crédito' : 'Ingresos'}}</th>
                    <th>{{selectModificacion==3 ? 'Contracrédito' : 'Gastos'}}</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr></tr>
            </tbody>
        </table>
    </div>
</div>
<div class="overflow-auto max-vh-50 overflow-x-hidden " >
    <table class="table table-hover fw-normal">
        <thead>
            <tr>
                <th>Fuente</th>
                <th>{{selectModificacion==3 ? 'Crédito' : 'Ingresos'}}</th>
                <th>{{selectModificacion==3 ? 'Contracrédito' : 'Gastos'}}</th>
                <th>Saldo</th>
            </tr>
        </thead>
        <tbody>
            <tr></tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data)?>