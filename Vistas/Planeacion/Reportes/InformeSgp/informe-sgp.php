<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Plan desarrollo territorial <span class="text-danger fw-bolder">*</span></label>
            <select v-model="pdtId" @change="getLineasEstrategicas">
                <option value="">Seleccione</option>
                <option v-for="item in arrPdts" :value="item.id">{{ item.nombre_pdt }}</option>
            </select>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0" for="">Vigencia <span class="text-danger fw-bolder">*</span></label>
            <select v-model="vigencia">
                <option value="">Seleccione</option>
                <option v-for="item in arrVigencias" :value="item">{{ item }}</option>
            </select>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Linea estrategicas</label>
            <select v-model="lineaEstrategicaId">
                <option value="">Seleccione</option>
                <option v-for="item in arrLineasEstrategicas" :value="item.id">{{ item.nombre }}</option>
            </select>
        </div>

        <div class="form-control justify-between text-center w-15">
            <label class="form-label m-0" for=""></label>
                <button type="button" class="btn btn-primary" @click="getInformeSgp">Generar informe</button>
            </div>
        </div>  
    </div>

    <div class="overflow-auto">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Linea estrategica</th>
                    <th>Código sector</th>
                    <th>Sector</th>
                    <th>Código programa</th>
                    <th>Programa</th>
                    <th>Código meta</th>
                    <th>Descripción de la meta de producto</th>
                    <th>BPIM proyecto</th>
                    <th>Nombre del proyecto</th>
                    <th>Nombre del programa de catalogo</th>
                    <th>Producto</th>
                    <th>Código de indicador producto</th>
                    <th>Indicador de producto</th>
                    <th>Unidad de medida</th>
                    <th>Linea base</th>
                    <th>Meta producto</th>
                    <th>Porcentaje de cumplimiento</th>
                    <th>Reponsable</th>
                    <th>Total presupuesto</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrDatosInforme" :key="index">
                    <td>{{ item.nombre_linea_estrategica }}</td>
                    <td class="text-center">{{ item.sector }}</td>
                    <td>{{ item.nombre_sector }}</td>
                    <td class="text-center">{{ item.programa }}</td>
                    <td>{{ item.nombre_programa }}</td>
                    <td class="text-center">{{ item.codigo_meta }}</td>
                    <td>{{ item.nombre_meta }}</td>
                    <td class="text-center">{{ item.bpin_proyecto }}</td>
                    <td>{{ item.nombre_proyecto }}</td>
                    <td>{{ item.nombre_programa }}</td>
                    <td>{{ item.nombre_producto }}</td>
                    <td class="text-center">{{ item.indicador_producto }}</td>
                    <td>{{ item.nombre_indicador_producto }}</td>
                    <td class="text-center">{{ item.unidad_medida }}</td>
                    <td class="text-center">{{ item.linea_base }}</td>
                    <td class="text-center">{{ item.meta }}</td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data);?>