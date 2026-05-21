<?php headerAdmin($data);?>
<div class="table-responsive overflow-auto" style="height:70vh">
    <table class="table fw-normal">
        <thead>
            <tr class="text-center">
                <th>Cuenta</th>
                <th>Nombre</th>
                <th>Corriente</th>
                <th>No corriente</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :class="data.cuenta.length != 6 ? 'bg-gray' : 'bg-white'">
                <td>{{data.cuenta}}</td>
                <td>{{data.nombre}}</td>
                <td>
                    <div class="d-flex justify-center">
                        <div class="d-flex justify-between" >
                            <div class="form-control">
                                <div class="d-flex align-items-center">
                                    <label :for="data.cuenta+'Corriente'" class="form-switch">
                                        <input type="checkbox" :id="data.cuenta+'Corriente'" v-model="data.corriente" @change="checkCuenta(data,'corriente')">
                                        <span></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="d-flex justify-center">
                        <div class="d-flex justify-between" >
                            <div class="form-control">
                                <div class="d-flex align-items-center ">
                                    <label :for="data.cuenta+'NoCorriente'" class="form-switch">
                                        <input type="checkbox" :id="data.cuenta+'NoCorriente'" v-model="data.no_corriente" @change="checkCuenta(data,'no_corriente')">
                                        <span></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>