<?php 
    headerAdmin($data); 
    getModal("modalCuentasBancarias");
?>

<div class="w-100">
    <div class= "d-flex">
        <div class="d-flex ">
             <div class="form-control">
                <label class="form-label">No. Consignación <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                    <input type="text" style="text-align:center;"  v-model="objConsignacion.id_consignacion" @change="nextItem()">
                    <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                </div>
                
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="objConsignacion.fecha">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
            </div>
        </div> 
        <div class="d-flex w-100">    
            <div class="form-control">
                <label class="form-label">Concepto Consignación <span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="objConsignacion.concepto">
               <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.conceptoconsignacion" :key="index">{{data}}</li></ul>
                <!--textarea class="resize-vertical max-vh-15" rows="1" ></textarea-->
            </div>
        </div>*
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
        </tr>
        <tbody class="fw-normal">
        <tr v-for="(data,index) in objConsignacion.detalle" :key="index">
            <td>{{data.cc}} - {{data.nombre_centro}}</td>
            <td>{{data.ntransaccion}}</td>
            <td>{{data.ncuentaban}}</td>
            <td>{{data.nombre_banco}}</td>
            <td>{{data.valor}}</td>
                       
        </tr>

        <tr class="bg-secondary text-right fw-bold">
            <td colspan="4">Total:</td>
            <td>{{$formatNumber(total)}}</td>
        </tr>

    </thead>
   
    </tbody>
</table>

<?php footerAdmin($data); 