<?php 
    headerAdmin($data); 
    getModal("modalCuentasBancarias");
?>
<div class="d-flex align-items-center" style="margin: 4px 0;">
    <estado-formulario modo="creacion" :cambios="hayCambios" style="margin-left: auto;"></estado-formulario>
</div>
<div class="w-100">
    <div class= "d-flex">
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFecha">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
            </div>
        </div> 
        <div class="d-flex w-100">    
            <div class="form-control">
                <label class="form-label">Concepto Consignación <span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="txtConcepto">
               <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.conceptoconsignacion" :key="index">{{data}}</li></ul>
                <!--textarea class="resize-vertical max-vh-15" rows="1" ></textarea-->
            </div>
        </div>*
    </div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label">No. Consignación <span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="txtNoConsignacion">
            </div>
            <div class="form-control">
                <label class="form-label">Cuenta Bancaria <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="w-25 bg-warning cursor-pointer" v-model="objCuentasBancarias.cuenta_banco"  @dblclick="isModalCuentasBancarias=true;getSearch(1,'bancos')" >
                    <input type="text" :value="objCuentasBancarias.nombre" disabled>
                </div>
            </div>
        </div>
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label">Centro Costo <span class="text-danger fw-bolder">*</span>:</label>
                <select v-show="!isSsf" v-model="selectCentroCosto">
                    <option v-for="item in arrCentroCostos" :value="item.id_cc">{{item.id_cc+"-"+item.nombre}}</option>
                </select>
                <!--<select v-show="isSsf" v-model="selectCentroCosto">
                    <option value="banco"></option>
                </select> -->
            </div>
            <div class="form-control">
                <label class="form-label">Valor:</label>
                <input type="text" @input = "formatInputNumber(this, 'valor_formato', 'valor')" v-model="valor_formato" class="text-right">
            </div>
            <div class="form-control justify-between w-30">
                <label class= "form-label"> &nbsp;</label>
                <button type="button" class="btn btn-primary" @click="add()">Agregar</button>
                 
            </div>

        </div>  
        
    </div>
</div>



<h2 class=mt-3 mb-2> Detalles Consignaciones</h2>
<ul  class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalles" :key="index">{{data}}</li></ul>
<table class="table table-hover fw-normal">
    <thead>
        <tr class="text-left">
            <th style="width: 15%;">CC</th>
            <th style="width: 20%;">Consignación</th>
            <th style="width: 20%;">Cuenta Bancaria</th>
            <th style="width: 25%;">Banco</th>
            <th style="width: 15%;">Valor</th>
            <th style="width: 5%;">Opciones </th>
        </tr>
        <tbody class="fw-normal">
        <tr v-for="(data,index) in detalles" :key="index">
            <td>{{data.cc}} - {{data.nombre_centro}}</td>
            <td>{{data.consignacion}}</td>
            <td>{{data.cuentabancaria}}</td>
            <td>{{data.banco}}</td>
            <td v-if="data.type!='total'" class="text-right">
                <div class="d-flex">
                    <div class="form-control">
                        <input type="text" class="text-right" @input="formatInputNumber(data,'valor_formato','valor')" v-model="data.valor_formato">
                    </div>
                </div>
            </td>
            
            <td><app-button @click="eliminarFila(index)" btn="eliminar"></app-button></td>
        </tr>

        <tr class="text-center">
            <th colspan="3"></th>
            <th style="text-align: right;">Total:</th>
             <th style="text-align: right;">{{$formatNumber(total)}}</th>
        </tr>

    </thead>
   
    </tbody>
</table>

<?php footerAdmin($data); ?>