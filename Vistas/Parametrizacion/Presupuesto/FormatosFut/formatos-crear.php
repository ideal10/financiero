<?php 
    headerAdmin($data); 
    getModal("modalCuentasGastosCcpet");
    getModal("modalCuentasIngresosCcpet");
    getModal("modalGenerico");
?>
<p class="mb-1 ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Código <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="strCodigo">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label">Nombre <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="strNombre">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
    </div>
</div>
<div class="d-flex">
    <div class="w-50">
        <div class="form-control">
            <multiselect tag="FuentesFut"  title="Fuentes FUT"  format="-" :values="['id']"  :showup="['codigo','nombre']" 
                :options="arrFuentes"  v-model="selectFuentes" search="true">
                <template v-slot="{options}">
                    <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'FuentesFut'+index" :data="data">
                        {{data.codigo+'-'+data.nombre}}
                    </multiselect-option>
                </template>
            </multiselect>
        </div>
    </div>
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label" for="">Código FUT:</label>
            <div class="d-flex">
                <input type="text"  class="colordobleclik cursor-pointer" :value="objCodigo.codigo" readonly @dblclick="isModalGenerico = true;getSearch(1,'generico')">
            </div>
        </div>
        <div class="form-control">
            <label class="form-label">Tipo de cuenta <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectTipoCuenta">
                <option value="I">Ingresos</option>
                <option value="F">Funcionamiento</option>
            </select>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Cuenta presupuestal:</label>
            <div class="d-flex">
                <input type="text"  class="colordobleclik cursor-pointer" v-if="selectTipoCuenta == 'F'" :value="objCuenta.codigo" readonly @dblclick="isModalCuentasGastosCcpet = true;;getSearch(1,'cuentas_gastos_ccpet')">
                <input type="text"  class="colordobleclik cursor-pointer" v-if="selectTipoCuenta == 'I'" :value="objCuenta.codigo" readonly @dblclick="isModalCuentasIngresosCcpet = true;;getSearch(1,'cuentas_ingresos_ccpet')">
                <app-button color="primary" @click="add()">Agregar</app-button>
            </div>
        </div>
    </div>
</div>

<h2 class="titulos mb-0">Rubros relacionados</h2>
<ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
<div class="table-responsive overflow-auto" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Nombre</th>
                <th>Código FUT</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrDetalle" :key="index"> 
                <td>{{data.codigo}}</td>
                <td>{{data.nombre}}</td>
                <td></td>
                <td>
                   <div class="d-flex justify-center gap-2">
                        <app-button btn="eliminar" @click="del(index)"></app-button>
                   </div> 
                </td>
            </tr>
        </tbody>
    </table>
</div>

<?php footerAdmin($data); ?>