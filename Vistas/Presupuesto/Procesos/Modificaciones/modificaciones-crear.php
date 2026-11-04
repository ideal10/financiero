<?php 
    headerAdmin($data);
    getModal("modalFuentes");
    getModal("Presupuesto/modalRubroIngresos");
    getModal("Presupuesto/modalRubroGastos");
    getModal("modalProyectosBpin");
?>
<input type="hidden" ref="modificacion" value = "<?= $data['modificacion'] ?>">
<input type="hidden" ref="tipoModificacion" value = "<?= $data['tipo_modificacion'] ?>">
<input type="hidden" ref="acto" value = "<?= $data['acto'] ?>">
<div>
    <div class="d-flex mb-3">
        <div class="form-control">
            <label class="form-label">Tipo de modificación <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectModificacion" :disabled="arrDetalle.length > 0 ? '' : false" @change="getActos()">
                <option value="">Seleccione</option>
                <option value="1">Adición</option>
                <option value="2">Reducción</option>
                <option value="3">Traslado</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.modificacion" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label">Acto administrativo <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectActo" @change="getDetalle()">
                <option value="">Seleccione</option>
                <option v-for="(data,index) in arrActos" :value="data.id">{{data.consecutivo+"-"+data.descripcion}}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.acto_id" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control" v-if="selectActo != '' && intTipoModificacion == 1">
            <label class="form-label">Acto administrativo de planeación:</label>
            <div class="d-flex">
                <select v-model="selectActoPlaneacion" @change="getDetalle()" :disabled="isActoPlaneacion"> 
                    <option value="">Seleccione</option>
                    <option v-for="(data,index) in arrActosPlaneacion" :value="data.id">{{data.consecutivo+"-"+data.descripcion}}</option>
                </select>
                <app-button v-if="isActoPlaneacion" color="primary" icon="actualizar" @click="getDetalle(1)"></app-button>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.acto_id" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" :value="objActo.fecha_formato" disabled>
        </div>
        <div class="form-control" v-if="objActo.tipo == 'M' && selectModificacion == 1">
            <label class="form-label" for="">Adición:</label>
            <input  type="text" class="text-right" :value="$formatNumber(objActo.adicion)" disabled>
        </div>
        <div class="form-control" v-if="objActo.tipo == 'M' && selectModificacion == 2">
            <label class="form-label" for="">Reducción:</label>
            <input  type="text" class="text-right" :value="$formatNumber(objActo.reduccion)" disabled>
        </div>
        <div class="form-control" v-if="objActo.tipo == 'M' && selectModificacion == 3">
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
                    <option value="R">Contracrédito</option>
                    <option value="C">Crédito</option>
                </select>
            </div>
            <div class="form-control" v-if="selectModificacion!=3">
                <label class="form-label">Tipo de cuenta <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectTipoCuenta" @change="objCuenta = {nombre:'',codigo:''}">
                    <option value="I" v-if="intTipoModificacion == 1">Ingresos</option>
                    <option value="G">Gastos</option>
                </select>
            </div>
            <div class="form-control" v-show="selectTipoCuenta == 'G' || selectModificacion == 3">
                <label class="form-label">Tipo de gasto <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectTipoGasto">
                    <option value="1" v-if="intTipoModificacion == 1">Funcionamiento</option>
                    <option value="2" v-if="intTipoModificacion == 1">Servicio a la deuda</option>
                    <option value="4" v-if="intTipoModificacion == 1">Gastos de comercialización</option>
                    <option value="3">Inversión</option>
                </select>
            </div>
        </div>
        <div class="w-50 d-flex">
            <div class="form-control">
                <label class="form-label">Rubro:</label>
                <input type="text" @change="getRubro()" v-model="strRubro">
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="w-50 d-flex">
            <div class="form-control" v-if="selectModificacion!=2">
                <label class="form-label">Sección:</label>
                <select v-model="selectSeccion" @change="getDependencias()">
                    <option value="">Seleccione</option>
                    <option v-for="(data,index) in arrSecciones" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
                </select>
            </div>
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
        <div class="w-50 d-flex">
            <div class="form-control">
                <label class="form-label" for="">Fuente:</label>
                <div class="d-flex">
                    <input type="text"  class="w-25" :value="objFuente.codigo" disabled>
                    <input type="text" :value="objFuente.nombre" disabled>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex">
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
                <select v-model="selectDependencia" disabled>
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
            <div class="form-control" v-if="selectModificacion == 2 || selectTraslado =='R' && selectModificacion == 3">
                <label class="form-label">Saldo:</label>
                <input type="text" class="text-right" :value="$formatNumber(saldo)" disabled>
            </div>
            <div class="form-control">
                <label class="form-label">Valor <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="text-right" v-model="objValor.valor_formato" @input="formatInputNumber(objValor,'valor_formato','valor')">
                    <app-button  @click="addItem()" color="primary">Agregar</app-button>
                </div>
            </div>
        </div>
    </div>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
    <div class="overflow-auto max-vh-30 overflow-x-hidden " >
        <table class="table fw-normal">
            <thead>
                <tr>
                    <th>Indicador</th>
                    <th>Meta</th>
                    <th>BPIN</th>
                    <th>CCPET</th>
                    <th>Fuente</th>
                    <th v-if="selectModificacion == 3">Sección</th>
                    <th>Dependencia</th>
                    <th>Vigencia del gasto</th>
                    <th>Medio de pago</th>
                    <th class="w-25">{{selectModificacion==3 ? 'Crédito' : 'Ingreso'}}</th>
                    <th class="w-25">{{selectModificacion==3 ? 'Contracrédito' : 'Gasto'}}</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrDetalle">
                    <td>{{data.indicador+"-"+data.nombre_indicador}}</td>
                    <td>{{data.meta+"-"+data.nombre_meta}}</td>
                    <td>{{data.bpin+"-"+data.nombre_bpin}}</td>
                    <td>{{data.cuenta.codigo+"-"+data.cuenta.nombre}}</td>
                    <td>{{data.fuente.codigo+"-"+data.fuente.nombre}}</td>
                    <td v-if="selectModificacion == 3">{{data.seccion+"-"+data.nombre_seccion}}</td>
                    <td>{{data.dependencia+"-"+data.nombre_dependencia}}</td>
                    <td>{{data.vigencia+"-"+data.nombre_vigencia}}</td>
                    <td class="text-center">{{data.medio_pago}}</td>
                    <td>
                        <div class="form-control" v-if="data.tipo_cuenta == 'I' || data.tipo_cuenta == 'C'">
                            <input type="text"  class="text-right" v-model="data.ingreso.valor_formato" @input="formatInputNumber(data.ingreso,'valor_formato','valor')">
                            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(error,e) in data.errores" :key="e">{{error}}</li></ul>
                        </div>
                        <div v-else class="text-right">{{data.ingreso.valor_formato}}</div>
                    </td>
                    <td>
                        <div class="form-control" v-if="data.tipo_cuenta == 'G' || data.tipo_cuenta == 'R'">
                            <input type="text"  class="text-right" v-model="data.gasto.valor_formato" @input="formatInputNumber(data.gasto,'valor_formato','valor')">
                            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(error,e) in data.errores" :key="e">{{error}}</li></ul>
                        </div>
                        <div v-else class="text-right">{{data.gasto.valor_formato}}</div>
                    </td>
                    <td>
                        <div class="d-flex justify-center gap-2">
                                <app-button btn="eliminar" @click="delItem(index)"></app-button>
                        </div> 
                    </td>
                </tr>
                <tr class="text-right fw-bold" v-if="intTipoModificacion == 1">
                    <td class="text-nowrap" :colspan="selectModificacion==3 ? 9 : 8" :class="totales.diferencia != 0 ? 'text-danger' : ''">Diferencia: {{$formatNumber(totales.diferencia)}}</td>
                    <td class="text-nowrap">{{selectModificacion==3 ? 'Total crédito' : 'Total ingreso'}}: {{$formatNumber(totales.ingresos)}}</td>
                    <td class="text-nowrap">{{selectModificacion==3 ? 'Total contracrédito' : 'Total gastos'}}: {{$formatNumber(totales.gastos)}}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.diferencia_fuente" :key="index">{{data}}</li></ul>
<div class="overflow-auto max-vh-50 overflow-x-hidden mt-2" v-if="intTipoModificacion == 1"> 
    <table class="table fw-normal">
        <thead>
            <tr><th colspan="4" class="text-center">Control de fuentes</th></tr>
            <tr>
                <th>Fuente</th>
                <th>{{selectModificacion==3 ? 'Crédito' : 'Ingresos'}}</th>
                <th>{{selectModificacion==3 ? 'Contracrédito' : 'Gastos'}}</th>
                <th>Diferencia</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in fuentes" :key="index" :class="data.diferencia != 0 ? 'text-danger fw-bold' : ''">
                <td>{{data.codigo+"-"+data.nombre}}</td>
                <td class="text-right">{{$formatNumber(data.ingreso)}}</td>
                <td class="text-right">{{$formatNumber(data.gasto)}}</td>
                <td class="text-right">{{$formatNumber(data.diferencia)}}</td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data)?>