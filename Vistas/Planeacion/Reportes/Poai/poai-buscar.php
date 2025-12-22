<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Plan desarrollo territorial <span class="text-danger fw-bolder">*</span></label>
            <select v-model="pdtId" @change="getVigenciasPdt">
                <option value="">Seleccione</option>
                <option v-for="item in arrPdts" :value="item.id">{{ item.nombre_pdt }}</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Vigencia <span class="text-danger fw-bolder">*</span></label>
            <select v-model="vigencia">
                <option value="">Seleccione</option>
                <option v-for="item in arrVigencias" :value="item">{{ item }}</option>
            </select>
        </div>

        <div class="form-control justify-between text-center">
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
                    <th>Indicador producto</th>
                    <th>Unidad medida</th>
                    <th>BPIN</th>
                    <th>Nombre proyecto</th>
                    <th>Meta</th>
                    <th>Linea base</th>
                    <th>Meta cuatrenio</th>
                    <th>Meta para {{ vigencia }}</th>
                    <th>Dependencia responsable</th>
                    <th style="width: 250px; min-width: 250px;">Fuentes</th>
                    <th style="width: 250px; min-width: 250px;">Valor fuente</th>
                    <th>Total</th>    
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrDatosInforme" :key="index">
                    <td>{{item.linea_id}} - {{item.nombre_linea_estrategica}}</td>
                    <td>{{item.sector}} - {{item.nombre_sector}}</td>
                    <td>{{item.programa}} - {{item.nombre_programa}}</td>
                    <td>{{item.sub_programa}} - {{item.nombre_sub_programa}}</td>
                    <td>{{item.producto}} - {{item.nombre_producto}}</td>
                    <td>{{item.descripcion}}</td>
                    <td>{{item.indicador_producto}} - {{item.nombre_indicador_producto}}</td>
                    <td class="text-center">{{item.unidad_medida}}</td>
                    <td>{{item.bpin_proyecto}}</td>
                    <td>{{item.nombre_proyecto}}</td>
                    <td>{{item.codigo_meta}} - {{item.nombre_meta}}</td>
                    <td class="text-center">{{item.linea_base}}</td>
                    <td class="text-center">{{item.meta}}</td>
                    <td class="text-center">{{item.programacion_meta_vigencia}}</td>
                    <td>{{item.responsable}}</td>
                    <td class="text-center">
                        <div v-for="(fuente, index) in item.fuentes" :key="fuente.codigo">
                            {{ fuente.codigo_fuente }} - {{ fuente.nombre_fuente }}
                            <br v-if="index < item.fuentes.length - 1"> <!-- Salto de línea solo si no es la última fuente -->
                        </div>
                    </td>

                    <td class="text-center">
                        <div v-for="(fuente, index) in item.fuentes" :key="fuente.codigo">
                            {{ fuente.codigo_fuente }} - {{ $formatNumber(fuente.valor_fuente) }}
                            <br v-if="index < item.fuentes.length - 1"> <!-- Salto de línea solo si no es la última fuente -->
                        </div>
                    </td>

                    <td class="text-right">
                        {{ $formatNumber(item.total_fuentes) }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data);?>