<?php 
    headerAdmin($data); 
    getModal("Presupuesto/modalRubroIngresos");
?>

<div class="w-100">
    <div class= "d-flex">
        <div class="d-flex ">
             <div class="form-control">
                <label class="form-label">No. Rubro <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                    <input type="text" style="text-align:center;"  v-model="objRubro.id_rubro" @change="nextItem()">
                    <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                </div>
                
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="objRubro.fecha">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
            </div>
        </div> 
        <div class="d-flex w-100">    
            <div class="form-control ">
                <label class="form-label">Concepto <span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="objRubro.concepto">
               <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.concepto" :key="index">{{data}}</li></ul>
              
            </div>
            <div class="form-control w-15">
                <label class="form-label">Estado:</label>
                    <span class="badge" :class="objRubro.estado == 'S' ? 'badge-success' : 'badge-danger'" style= "height: 28px;">
                    {{objRubro.estado == "S" ? "Activo" : "Anulado"}}</span>
            </div>
        </div>
        
    </div>

</div>


<h2 class=mt-3 mb-2> Detalles </h2>
<ul  class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalles" :key="index">{{data}}</li></ul>
<table class="table table-hover fw-normal">
    <thead>
        <tr class="text-left">

            <th style="width: 25%;">CCPET</th>
            <th style="width: 20%;">Fuente</th>
            <th style="width: 20%;">Dependencia</th>
            <th style="width: 10%;">Vigencia</th>
            <th style="width: 10%;">Medio de pago</th>
            <th style="width: 15%;">Valor</th>
        </tr>
        <tbody class="fw-normal">
        <tr v-for="(data,index) in detalles" :key="index">
            <td>{{data.codigo}} - {{data.nombre}}</td>
            <td>{{data.fuente}} - {{data.nombre_fuente}}</td>
            <td>{{data.dependencia}} - {{data.nombre_dependencia}}</td>
            <td>{{data.vigencia_codigo}} - {{data.nombre_vigencia}} </td>
            <td>{{data.medio_pago}}</td>
            <td class="text-right" >{{$formatNumber(data.valor)}}</td>
            
        </tr>
        

        <tr class="text-center">
            <th ></th>
            <th style="text-align: right;">Total:</th>
             <th style="text-align: right;">{{$formatNumber(total)}}</th>
        </tr>

    </thead>
   
    </tbody>
</table>

<?php footerAdmin($data); 