<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Código <span class="text-danger fw-bolder">*</span></label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="number" class="text-center" v-model="intCodigo" disabled>
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Descripcion <span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtDescripcion">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.descripcion" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Estado del medidor <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectEstadoMedidor">
                <option value="">Seleccione</option>
                <option value="1">Medidor en buen estado</option>
                <option value="2">Medidor dañado</option>
                <option value="3">Sin medidor</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.estado_medidor" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="labelCheckAfectaFacturacion">Afecta facturación</label>
                <div class="d-flex align-items-center" style="justify-content: center;">
                <label for="labelCheckAfectaFacturacion" class="form-switch">
                    <input type="checkbox" id="labelCheckAfectaFacturacion" v-model="checkAfectaFacturacion">
                    <span></span>
                </label>
            </div>
        </div> 
    </div>

    <div v-show="checkAfectaFacturacion == true">
        <h2 class="titulos m-0">Detalle de tipo de novedad</h2>

        <div class="table-responsive" style="height:55vh">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Unidad de medida</th>
                        <th>Aplica cargo fijo</th>
                        <th>Aplica consumo</th>
                        <th>Edita lectura consumo</th>
                        <th>Lectura consumo</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(item,index) in arrServicios" :key="index" class="text-center">
                        <td>{{ item.id }}</td>
                        <td>{{ item.nombre }}</td>
                        <td>{{ item.unidad_medida }}</td>
                        <td>
                            <div class="d-flex align-items-center" style="justify-content: center;">
                                <label :for="'labelCheckCargoFijo'+index" class="form-switch">
                                    <input type="checkbox" :id="'labelCheckCargoFijo'+index" v-model="item.check_aplica_cargo_fijo">
                                    <span></span>
                                </label>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center" style="justify-content: center;">
                                <label :for="'labelCheckConsumo'+index" class="form-switch">
                                    <input type="checkbox" :id="'labelCheckConsumo'+index" v-model="item.check_aplica_consumo">
                                    <span></span>
                                </label>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center" style="justify-content: center;">
                                <label :for="'labelCheckEditaConsumo'+index" class="form-switch">
                                    <input type="checkbox" :id="'labelCheckEditaConsumo'+index" v-model="item.check_edita_consumo">
                                    <span></span>
                                </label>
                            </div>
                        </td>
                        <td class="w-15">
                            <div class="form-control">
                                <input type="number" class="text-center" v-model="item.lectura_consumo" :disabled="item.check_edita_consumo == false">
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>