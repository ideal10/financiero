<?php 
    headerAdmin($data);
    getModal("modalFuentes");
    getModal("modalCuentasGastosCcpet");
    getModal("modalCuentasIngresosCcpet");
    getModal("modalBancoProyectos");
    getModal("modalIndicadores");
    getModal("Planeacion/modalMetas");
    getModal("Planeacion/modalFuentes");
?>
<div>
    <div class="d-flex">
        <div class="w-50 d-flex">
            <div class="form-control">
                <label class="form-label">Tipo de cuenta <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectTipoCuenta" @change="getRubros();objCuenta={nombre:'',codigo:''}">
                    <option value="I">Ingresos</option>
                    <option value="G">Funcionamiento</option>
                    <option value="IN">Inversión</option>
                </select>
            </div>
            <div class="form-control" v-if="selectTipoCuenta == 'IN'">
                <label class="form-label" for="">Bpin <span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="bg-warning cursor-pointer" :value="objProyecto.bpin" readonly 
                @dblclick="isModalBancoProyectos=true;getSearch(1,'banco_proyectos');">
            </div>
            <div class="form-control" v-if="selectTipoCuenta == 'IN'">
                <label class="form-label">Indicador <span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="bg-warning cursor-pointer" v-model="objIndicador.codigo" 
                @dblclick="isModalIndicadores=true;getSearch(1,'indicadores');">
            </div>
            <div class="form-control" v-if="selectTipoCuenta != 'IN'">
                <label class="form-label" for="">Cuenta <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text"  class="w-25 colordobleclik w-25 cursor-pointer" v-if="selectTipoCuenta == 'G'" :value="objCuenta.codigo" readonly @dblclick="isModalCuentasGastosCcpet = true;;getSearch(1,'cuentas_gastos_ccpet')">
                    <input type="text"  class="w-25 colordobleclik w-25 cursor-pointer" v-if="selectTipoCuenta == 'I'" :value="objCuenta.codigo" readonly @dblclick="isModalCuentasIngresosCcpet = true;;getSearch(1,'cuentas_ingresos_ccpet')">
                    <input type="text" :value="objCuenta.nombre" disabled>
                </div>
            </div>
        </div>
        <div class="w-50 d-flex">
            <?php if(configBasica()["meta"]){ ?>
            <div class="form-control w-50" v-if="selectTipoCuenta == 'IN'">
                <label class="form-label">Meta:</label>
                <input type="text" class="bg-warning cursor-pointer" v-model="objMeta.codigo" 
                @dblclick="isModalMetas=true;getSearch(1,'metas');">
            </div>
            <?php } ?> 
            
            <div class="form-control">
                <label class="form-label" for="">Fuente <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text"  class="w-25 colordobleclik w-25 cursor-pointer" :value="objFuente.codigo" readonly @dblclick="isModalFuente = true;getSearch(1,'fuentes')">
                    <input type="text" :value="objFuente.nombre" disabled>
                </div>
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
                <label class="form-label">Vigencia de gasto <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectVigenciaGasto">
                    <option value="">Seleccione</option>
                    <option v-for="(data,index) in arrVigencias" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
                </select>
            </div>
        </div>
        <div class="w-50 d-flex">
            <div class="form-control">
                <label class="form-label">Medio de pago <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectMedioPago">
                    <option value="">Seleccione</option>
                    <option value="CSF">CSF</option>
                    <option value="SSF">SSF</option>
                </select>
            </div>
            <div class="form-control justify-between">
                <label class="form-label mb-0"></label>
                <button type="button"  @click="addItem()" class="btn btn-primary">Agregar</button>
            </div>
        </div>
    </div>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
    <div class="overflow-auto max-vh-30 overflow-x-hidden " >
        <table class="table fw-normal">
            <thead>
                <tr>
                    <th v-if="selectTipoCuenta == 'IN'">Indicador</th>
                    <th>{{selectTipoCuenta == 'IN' ? "BPIN" : "Cuenta"}}</th>
                    <th v-if="selectTipoCuenta == 'IN'">Meta</th>
                    <th>Fuente</th>
                    <th>Dependencia</th>
                    <th>Vigencia gasto</th>
                    <th>Medio pago</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrDetalle">
                    <td v-if="selectTipoCuenta == 'IN'">{{data.indicador+"-"+data.nombre_indicador}}</td>
                    <td>{{data.codigo+"-"+data.nombre}}</td>
                    <td v-if="selectTipoCuenta == 'IN'">{{data.meta+"-"+data.nombre_meta}}</td>
                    <td>{{data.codigo_fuente+"-"+data.nombre_fuente}}</td>
                    <td class="text-nowrap">{{data.dependencia+"-"+data.nombre_dependencia}}</td>
                    <td class="text-nowrap">{{data.vigencia+"-"+data.nombre_vigencia}}</td>
                    <td>{{data.medio_pago}}</td>
                    <td>
                        <div class="d-flex justify-center gap-2" v-if="data.existe == 0">
                            <app-button btn="eliminar" @click="delItem(index)"></app-button>
                        </div> 
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data)?>