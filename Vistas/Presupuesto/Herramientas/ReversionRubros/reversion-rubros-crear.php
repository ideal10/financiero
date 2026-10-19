<?php 
    headerAdmin($data);
    getModal("Presupuesto/modalRubroIngresos");
?>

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
                <label class="form-label">Concepto  <span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="txtConcepto">
               <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.concepto" :key="index">{{data}}</li></ul>
                
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="d-flex w-50">
            
            <div class="form-control" >
                <label class="form-label" for="">Rubro de ingresos <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text"  class="colordobleclik w-25 cursor-pointer"  readonly v-model="objCuenta.codigo" @dblclick="isModalRubroIngreso=true;getSearch(1,'rubro_ingreso')">
                    <input type="text" disabled readonly v-model="objCuenta.nombre">
                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.rubro" :key="index">{{data}}</li></ul>
                </div>
            </div>
        </div>
        <div class="d-flex w-50">

            <div class="form-control">
                <label class="form-label">Valor <span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" @input = "formatInputNumber(this, 'valor_formato', 'valor')" v-model="valor_formato" class="text-right">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.valor" :key="index">{{data}}</li></ul>
            </div>
            <div class="form-control justify-between w-30">
                <label class= "form-label"> &nbsp;</label>
                <button type="button" class="btn btn-primary" @click="add()">Agregar</button>
                 
            </div>

        </div>  
        
    </div>
</div>


<h2 class=mt-3 mb-2> Detalles </h2>
<ul  class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalles" :key="index">{{data}}</li></ul>
<table class="table table-hover fw-normal">
    <thead>
        <tr class="text-left">

            <th style="width: 20%;">CCPET</th>
            <th style="width: 20%;">Fuente</th>
            <th style="width: 20%;">Dependencia</th>
            <th style="width: 10%;">Vigencia</th>
            <th style="width: 10%;">Medio de pago</th>
            <th style="width: 15%;">Valor</th>
            <th style="width: 5%;">Opciones </th>
        </tr>
        <tbody class="fw-normal">
        <tr v-for="(data,index) in detalles" :key="index">
            <td>{{data.codigo}} - {{data.rubro}}</td>
            <td>{{data.fuente}} - {{data.fuentenombre}}</td>
            <td>{{data.dependencia}} - {{data.dependencianombre}}</td>
            <td>{{data.vigencia_codigo}} - {{data.nombre_vigencia}}</td>
            <td>{{data.medio_pago}}</td>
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
            <th colspan="4" ></th>
            <th style="text-align: right;">Total:</th>
            <th style="text-align: right;">{{$formatNumber(total)}}</th>
        </tr>

    </thead>
   
    </tbody>
</table>


<?php footerAdmin($data); ?>