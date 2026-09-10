<?php headerAdmin($data);?>
<div class="table-responsive overflow-auto" style="height:70vh">
    <table class="table fw-normal">
        <thead>
            <tr class="text-center">
                <th>Cuenta</th>
                <th>Nombre</th>
                <th>Ingresos operacionales</th>
                <th>Costos de venta</th>
                <th>Gastos operacionales</th>
                <th>Ingresos no operacionales</th>
                <th>Gastos no operacionales</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :class="data.cuenta.length != 4 ? 'bg-gray' : 'bg-white'">
                <td>{{data.cuenta}}</td>
                <td>{{data.nombre}}</td>
                <td>
                    <div class="d-flex justify-center">
                        <div class="d-flex justify-between" >
                            <div class="form-control">
                                <div class="d-flex align-items-center">
                                    <label :for="data.cuenta+'ingresos_operacionales'" class="form-switch">
                                        <input type="checkbox" :id="data.cuenta+'ingresos_operacionales'" v-model="data.ingresos_operacionales" @change="checkCuenta(data,'ingresos_operacionales')">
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
                                    <label :for="data.cuenta+'costos_venta'" class="form-switch">
                                        <input type="checkbox" :id="data.cuenta+'costos_venta'" v-model="data.costos_venta" @change="checkCuenta(data,'costos_venta')">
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
                                    <label :for="data.cuenta+'gastos_operacionales'" class="form-switch">
                                        <input type="checkbox" :id="data.cuenta+'gastos_operacionales'" v-model="data.gastos_operacionales" @change="checkCuenta(data,'gastos_operacionales')">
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
                                    <label :for="data.cuenta+'ingresos_no_operacionales'" class="form-switch">
                                        <input type="checkbox" :id="data.cuenta+'ingresos_no_operacionales'" v-model="data.ingresos_no_operacionales" @change="checkCuenta(data,'ingresos_no_operacionales')">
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
                                    <label :for="data.cuenta+'gastos_no_operacionales'" class="form-switch">
                                        <input type="checkbox" :id="data.cuenta+'gastos_no_operacionales'" v-model="data.gastos_no_operacionales" @change="checkCuenta(data,'gastos_no_operacionales')">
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