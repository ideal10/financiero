<?php headerAdmin($data);?>
<div>
    <div class="d-flex w-75">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Plan desarrollo territorial <span class="text-danger fw-bolder">*</span></label>
            <select v-model="pdtId" @change="getVigenciasPdt">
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
                    <th>Sector</th>
                    <th>Programa</th>
                    <th>SubPrograma</th>
                    <th>Producto</th>
                    <th>Descripción</th>
                    <th>Medido a traves</th>
                    <th>Indicador producto</th>
                    <th>Unidad medida</th>
                    <th>BPIN</th>
                    <th>Nombre proyecto</th>
                    <th>Meta</th>
                    <th>Linea base</th>
                    <th>Programación meta</th>
                    <th>Dependencia responsable</th>
                    <th>Recursos propios</th>
                    <th>SGP Educación</th>
                    <th>SGP Salud</th>
                    <th>SGP Deporte</th>
                    <th>SGP Cultura</th>
                    <th>SGP Libre inversión</th>
                    <th>SGP Libre destinación</th>
                    <th>SGP Alimentación escolar</th>
                    <th>SGP Municipios rio Magdalena</th>
                    <th>SGP APSB</th>
                    <th>Credito</th>
                    <th>Transferencias de capital - Cofinanciacion departamento</th>
                    <th>Transferencias de capital - Cofinanciacion nacion</th>
                    <th>SGR</th>
                    <th>Otros</th>
                    <th>Total</th>    
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrDatosInforme" :key="index">
                    <!-- <td>{{ item.nombre_linea_estrategica }}</td>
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
                    <td></td> -->
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data);?>