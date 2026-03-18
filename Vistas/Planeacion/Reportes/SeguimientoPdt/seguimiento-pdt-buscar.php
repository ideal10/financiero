<?php headerAdmin($data);?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="">Plan desarrollo territorial <span class="text-danger fw-bolder">*</span></label>
        <select v-model="intPdt" @change="getLineas()">
            <option value="">Seleccione</option>
            <option v-for="item in arrPdts" :value="item.id">{{ item.nombre }}</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label m-0" for="">Vigencia <span class="text-danger fw-bolder">*</span></label>
        <select v-model="intVigencia">
            <option value="">Todo</option>
            <option v-for="item in arrVigencias" :value="item.periodo">{{ item.periodo }}</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label m-0" for="">Linea estrategicas</label>
        <select v-model="intLinea">
            <option value="">Seleccione</option>
            <option v-for="item in arrLineas" :value="item.id">{{ item.nombre }}</option>
        </select>
    </div>
    <div class="form-control justify-between text-center">
        <label class="form-label m-0" for=""></label>
        <button type="button" class="btn btn-primary" @click="generar()">Generar</button>
    </div>  
</div>

<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Detalle seguimiento físico</div>
    <div class="nav-item" @click="showTab(2)">Detalle seguimiento financiero</div>
</div>
<div ref="rTabsContent" class="nav-tabs-content overflow-x">
    <div class="nav-content active">
        <table class="table fw-normal">
            <thead>
                <tr>
                    <th rowspan="2">Código sector</th>
                    <th rowspan="2">Sector</th>
                    <th rowspan="2">Código programa</th>
                    <th rowspan="2">Programa</th>
                    <th rowspan="2">Código producto</th>
                    <th rowspan="2">Producto</th>
                    <th rowspan="2">Código indicador</th>
                    <th rowspan="2">Indicador</th>
                    <th rowspan="2">BPIN</th>
                    <th rowspan="2">Proyecto</th>
                    <th rowspan="2">Código meta</th>
                    <th rowspan="2">Meta</th>
                    <th rowspan="2">Acumulativo</th>
                    <th rowspan="2">Unidad</th>
                    <th rowspan="2">Meta cuatrenio</th>
                    <th colspan="4">Programación física</th>
                    <th colspan="3" v-for="(data,index) in vigenciasSeleccionadas" :key="index">{{"Ejecución "+data.periodo}}</th>
                </tr>
                <tr>
                    <th v-for="(data,index) in arrVigencias" :key="index">{{data.periodo}}</th>
                    <template v-for="(data,index) in vigenciasSeleccionadas" :key="'sub-'+index">
                        <th>{{ data.msg1 }}</th>
                        <th>{{ data.msg2 }}</th>
                        <th>{{ data.msg3 }}</th>
                    </template>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrDetalle" :key="index">
                    <td class="text-center">{{data.sector}}</td>
                    <td>{{data.nombre_sector}}</td>
                    <td class="text-center">{{data.programa_format}}</td>
                    <td>{{data.nombre_programa}}</td>
                    <td class="text-center">{{data.producto_format}}</td>
                    <td>{{data.nombre_producto}}</td>
                    <td class="text-center">{{data.indicador_format}}</td>
                    <td>{{data.nombre_indicador}}</td>
                    <td class="text-center">{{data.bpin}}</td>
                    <td>{{data.objeto}}</td>
                    <td class="text-center">{{data.meta.codigo}}</td>
                    <td>{{data.meta.nombre}}</td>
                    <td class="text-center">{{data.meta.tendencia}}</td>
                    <td class="text-center">{{data.meta.unidad}}</td>
                    <td class="text-center">{{data.meta.cantidad}}</td>
                    <td class="text-center" v-for="(vigencia,v) in data.meta.cuatrenio" :key="'vigencia'+v">{{vigencia.cantidad}}</td>
                    <template v-for="(vigencia,v) in data.meta.cuatrenio_ejecucion" :key="'ejecucion'+v">
                        <td class="text-center">{{vigencia.ejecucion}}</td>
                        <td class="text-center">
                            <span :class="[
                                vigencia.porcentaje < 100 && vigencia.porcentaje > 0  ? 'badge-warning' 
                                : vigencia.porcentaje == 100 ? 'badge-success' 
                                : vigencia.porcentaje > 100 ? 'badge-primary' 
                                : 'badge-danger'
                            ]" class="badge">
                                {{vigencia.porcentaje}}%
                            </span>
                        </td>
                        <td class="text-center">
                            {{
                                vigencia.porcentaje < 100 && vigencia.porcentaje > 0  ? 'Lo ejecutado está por debajo de lo programado' 
                                : vigencia.porcentaje == 100 ? 'Se ejecutó al 100% lo programado' 
                                : vigencia.porcentaje > 100 ? 'Se ejecutó más de lo programado' 
                                : 'No se ejecutó'
                            }}
                        </td>
                    </template>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="nav-content">

    </div>
</div>
<?php footerAdmin($data)?>