<?php 
    headerAdmin($data);
    getModal("modalFuentes");
    getModal("Presupuesto/modalRubroIngresos");
    getModal("Presupuesto/modalRubroGastos");
    getModal("modalProyectosBpin");
?>
<div>
    <div class="d-flex mb-3">
        <div class="w-50 d-flex">
            <div class="form-control">
                <label class="form-label">Fecha inicial <span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFechaInicial">
            </div>
            <div class="form-control">
                <label class="form-label">Fecha final <span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFechaFinal">
            </div>
        </div>
        <div class="w-50 d-flex">
            <div class="form-control" v-if="selectModificacion!=3">
                <label class="form-label">Tipo de cuenta <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectTipoCuenta" @change="objCuenta = {nombre:'',codigo:''}">
                    <option value="I">Ingresos</option>
                    <option value="G">Gastos</option>
                </select>
            </div>
            <div class="form-control" v-show="selectTipoCuenta == 'G' || selectModificacion == 3">
                <label class="form-label">Tipo de gasto <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectTipoGasto">
                    <option value="1">Funcionamiento/Servicio a la deuda</option>
                    <option value="3">Inversión</option>
                </select>
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control" v-show="selectTipoCuenta == 'I' && selectModificacion != 3">
            <label class="form-label" for="">Rubro de ingresos <span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text"  class="colordobleclik w-25 cursor-pointer"  readonly v-model="objCuenta.codigo" @dblclick="isModalRubroIngreso=true;getSearch(1,'rubro_ingreso')">
                <input type="text" disabled readonly v-model="objCuenta.nombre">
            </div>
        </div>
        <div class="form-control" v-show="selectTipoGasto !=3 && selectTipoCuenta == 'G' || selectModificacion == 3 && selectTipoGasto !=3 ">
            <label class="form-label" for="">Rubro de gastos <span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text"  class="colordobleclik w-25 cursor-pointer"  readonly v-model="objCuenta.codigo" @dblclick="isModalRubroGasto=true;getSearch(1,'rubro_gasto')">
                <input type="text" disabled readonly v-model="objCuenta.nombre">
            </div>
        </div>
        <div class="form-control" v-show="selectTipoGasto == 3 && selectTipoCuenta=='G' || selectModificacion == 3 && selectTipoGasto == 3">
            <label class="form-label" for="">Sector:</label>
            <input type="text"  readonly class="colordobleclik cursor-pointer" @dblclick="isModalRubro=true;getSearch(1,'proyecto_bpin');" :value ="objProyecto.sector" >
        </div>
        <div class="form-control" v-show="selectTipoGasto == 3 && selectTipoCuenta=='G' || selectModificacion == 3 && selectTipoGasto == 3">
            <label class="form-label" for="">Programa:</label>
            <input type="text"  disabled :value ="objProyecto.programa" >
        </div>
        <div class="form-control" v-show="selectTipoGasto == 3 && selectTipoCuenta=='G' || selectModificacion == 3 && selectTipoGasto == 3">
            <label class="form-label" for="">Producto:</label>
            <input type="text"  disabled :value ="objProyecto.producto" >
        </div>
        <div class="form-control" v-show="selectTipoGasto == 3 && selectTipoCuenta=='G' || selectModificacion == 3 && selectTipoGasto == 3">
            <label class="form-label" for="">Indicador:</label>
            <input type="text"  disabled :value ="objProyecto.indicador" >
        </div>
        <div class="form-control" v-show="selectTipoGasto == 3 && selectTipoCuenta=='G' || selectModificacion == 3 && selectTipoGasto == 3">
            <label class="form-label" for="">Meta:</label>
            <input type="text"  disabled :value ="objProyecto.meta" >
        </div>
        <div class="form-control" v-show="selectTipoGasto == 3 && selectTipoCuenta=='G' || selectModificacion == 3 && selectTipoGasto == 3">
            <label class="form-label" for="">Bpin:</label>
            <input type="text"  disabled :value="objProyecto.codigo" >
        </div>
    </div>
    <div class="d-flex">
        <div class="w-50 d-flex">
            <div class="form-control">
                <label class="form-label" for="">Fuente:</label>
                <div class="d-flex">
                    <input type="text"  class="w-25" :value="objFuente.codigo" disabled>
                    <input type="text" :value="objFuente.nombre" disabled>
                </div>
            </div>
        </div>
        <div class="w-50 d-flex">
            <div class="w-50 d-flex">
                <div class="form-control">
                    <label class="form-label">Vigencia de gasto:</label>
                    <select :value="selectVigenciaGasto" disabled>
                        <option value="">Seleccione</option>
                        <option v-for="(data,index) in arrVigencias" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
                    </select>
                </div>
                <div class="form-control">
                    <label class="form-label">Dependencia:</label>
                    <select :value="selectDependencia" disabled>
                        <option value="">Seleccione</option>
                        <option v-for="(data,index) in arrDependencias" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
                    </select>
                </div>
            </div>
            <div class="w-50 d-flex">
                <div class="form-control">
                    <label class="form-label">Medio de pago:</label>
                    <select :value="selectMedioPago" disabled>
                        <option value="">Seleccione</option>
                        <option value="CSF">CSF</option>
                        <option value="SSF">SSF</option>
                    </select>
                </div>
                <div class="form-control justify-end">
                    <div></div>
                    <button type="button"  @click="generar()" class="btn btn-primary">Generar</button>
                </div>
            </div>
        </div>
    </div>
    <div class="overflow-auto max-vh-30 overflow-x-hidden " >
        <table class="table fw-normal">
            <thead>
                <tr>
                    <th>Tipo comprobante</th>
                    <th>Consecutivo</th>
                    <th>Tercero</th>
                    <th>Objeto</th>
                    <th>Fecha</th>
                    <th>Estado</th>
                    <th>Valor</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrDetalle">
                    
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data)?>