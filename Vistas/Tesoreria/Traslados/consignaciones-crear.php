<?php headerAdmin($data); ?>
<div class="w-100">
    <div class= "d-flex">
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFecha">
            </div>
        </div> 
        <div class="d-flex w-100">    
            <div class="form-control">
                <label class="form-label">Concepto Consignación <span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="">
                <!--textarea class="resize-vertical max-vh-15" rows="1" ></textarea-->
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label">No. Consignación <span class="text-danger fw-bolder">*</span>:</label>
                <input type="text">
            </div>
            <div class="form-control">
                <label class="form-label">Cuenta Bancaria <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="w-25 bg-warning cursor-pointer" v-model="objCuentasBancarias.cuenta_banco" >
                    <input type="text" :value="objCuentasBancarias.nombre" disabled>
                </div>
            </div>
        </div>
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label">Centro Costo <span class="text-danger fw-bolder">*</span>:</label>
                <select v-show="!isSsf" v-model="selectCentroCosto">
                    <option value="banco">ninguno</option>
                </select>
                <select v-show="isSsf" v-model="selectCentroCosto">
                    <option value="banco"></option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label">Valor:</label>
                <input type="text" v-model="txtValor">
            </div>
            <div class="form-control justify-between w-30">
                <label class= "form-label"> &nbsp;</label>
                <button type="button" class="btn btn-primary" @click="add()">Agregar</button>
            </div>

        </div>  
        
    </div>
</div>




<!-- <div class="form-control">
    <label class="form-label">Nómina aprobada <span class="text-danger fw-bolder">*</span>:</label>
    <input type="text" class="bg-warning cursor-pointer text-center" v-model="objNomina.id" @change="getSearch(1,'nominas',objNomina.id)" @dblclick="isModalNominasAprobadas=true;getSearch(1,'nominas')">
</div>
<div class="form-control">
    <label class="form-label">Forma de pago <span class="text-danger fw-bolder">*</span>:</label>
    <select>
        <option value="cheque">Cheque</option>
        <option value="transferencia">Transferencia</option>
        <option value="caja">Caja</option>
    </select>
</div> -->
<h2 class=mt-3 mb-2> Detalles Consignaciones</h2>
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
        <tr class="text-center">
            <th colspan="3"></th>
            <th style="text-align: right;">Total:</th>
             <th style="text-align: right;">0</th>
        </tr>

        <!--tr>
            <th>Son:</th>
            <th colspan="4"> <input type="text" style="width: 100%;"> </th>
        </tr-->
          
    </thead>
    <tbody class="fw-normal">
        <tr v-for="(data,index) in detalles" :key="index">
            <td>{{data.cc}}</td>
            <td>{{data.consignacion}}</td>
            <td>{{data.cuentabancaria}}</td>
            <td>{{data.banco}}</td>
            <td class="text-right">{{data.valor}}</td>
            <td></td>
        </tr>
    </tbody>
</table>

<?php footerAdmin($data); ?>