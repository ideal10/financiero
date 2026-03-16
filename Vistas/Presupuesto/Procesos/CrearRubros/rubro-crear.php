<?php 
    headerAdmin($data);
    getModal("modalFuentes");
    getModal("modalCuentasGastosCcpet");
    getModal("modalCuentasIngresosCcpet");
?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Tipo de cuenta <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectTipoCuenta" @change="objCuenta={nombre:'',codigo:''}">
                <option value="I">Ingresos</option>
                <option value="G">Gastos</option>
            </select>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Cuenta:</label>
            <div class="d-flex">
                <input type="text"  class="w-25 colordobleclik w-25 cursor-pointer" v-if="selectTipoCuenta == 'G'" :value="objCuenta.codigo" readonly @dblclick="isModalCuentasGastosCcpet = true;;getSearch(1,'cuentas_gastos_ccpet')">
                <input type="text"  class="w-25 colordobleclik w-25 cursor-pointer" v-if="selectTipoCuenta == 'I'" :value="objCuenta.codigo" readonly @dblclick="isModalCuentasIngresosCcpet = true;;getSearch(1,'cuentas_ingresos_ccpet')">
                <input type="text" :value="objCuenta.nombre" disabled>
            </div>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Fuente:</label>
            <div class="d-flex">
                <input type="text"  class="w-25 colordobleclik w-25 cursor-pointer" :value="objFuente.codigo" readonly @dblclick="isModalFuente = true;getSearch(1,'fuentes')">
                <input type="text" :value="objFuente.nombre" disabled>
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Dependencia:</label>
            <select :value="selectDependencia">
                <option value="">Seleccione</option>
                <option v-for="(data,index) in arrDependencias" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
            </select>
        </div>
        <div class="form-control">
            <label class="form-label">Vigencia de gasto:</label>
            <select :value="selectVigenciaGasto">
                <option value="">Seleccione</option>
                <option v-for="(data,index) in arrVigencias" :key="index" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
            </select>
        </div>
        <div class="form-control">
            <label class="form-label">Medio de pago:</label>
            <select :value="selectMedioPago">
                <option value="">Seleccione</option>
                <option value="CSF">CSF</option>
                <option value="SSF">SSF</option>
            </select>
        </div>
    </div>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
    <div class="overflow-auto max-vh-30 overflow-x-hidden " >
        <table class="table fw-normal">
            <thead>
                <tr>
                    <th>Cuenta</th>
                    <th>Fuente</th>
                    <th>Dependencia</th>
                    <th>Vigencia gasto</th>
                    <th>Medio pago</th>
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