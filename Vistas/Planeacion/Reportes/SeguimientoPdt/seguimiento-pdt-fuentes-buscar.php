<?php headerAdmin($data);?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="">Plan desarrollo territorial <span class="text-danger fw-bolder">*</span></label>
        <select v-model="intPdt" @change="getVigencias()">
            <option value="">Seleccione</option>
            <option v-for="item in arrPdts" :value="item.id">{{ item.nombre }}</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label m-0" for="">Vigencia <span class="text-danger fw-bolder">*</span></label>
        <select v-model="intVigencia">
            <option v-for="item in arrVigencias" :value="item">{{ item }}</option>
        </select>
    </div>
    <multiselect tag="sectores"  title="Sectores"  @change="cleanFiltroInversion()" format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
    :options="arrSectores"  v-model="selectSectores">
        <template v-slot="{options}">
            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'sectores'+index" :data="data">
                {{data.codigo+'-'+data.nombre}}
            </multiselect-option>
        </template>
    </multiselect>
    <multiselect tag="programas"  title="Programas"  @change="cleanFiltroInversion('programas')" format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
        :options="filterProgramas"  v-model="selectProgramas">
        <template v-slot="{options}">
            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'programas'+index" :data="data">
                {{data.codigo+'-'+data.nombre}}
            </multiselect-option>
        </template>
    </multiselect>
    <multiselect tag="productos"  title="Productos"  @change="cleanFiltroInversion('productos')" format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
        :options="filterProductos"  v-model="selectProductos">
        <template v-slot="{options}">
            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'productos'+index" :data="data">
                {{data.codigo+'-'+data.nombre}}
            </multiselect-option>
        </template>
    </multiselect>
    <multiselect tag="indicadores"  title="Indicadores"  @change="cleanFiltroInversion('indicadores')" format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
        :options="filterIndicadores"  v-model="selectIndicadores">
        <template v-slot="{options}">
            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'indicadores'+index" :data="data">
                {{data.codigo+'-'+data.nombre}}
            </multiselect-option>
        </template>
    </multiselect>
    <multiselect tag="metas"  title="Metas"  format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
        :options="filterMetas"  v-model="selectMetas">
        <template v-slot="{options}">
            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'metas'+index" :data="data">
                {{data.codigo+'-'+data.nombre}}
            </multiselect-option>
        </template>
    </multiselect>
    <div class="form-control justify-between text-center">
        <label class="form-label m-0" for=""></label>
        <button type="button" class="btn btn-primary" @click="generar()">Generar</button>
    </div>  
</div>

<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Detalle seguimiento físico</div>
    <div class="nav-item" @click="showTab(2)">Detalle seguimiento financiero</div>
</div>
<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
        <div class="table-responsive" style="height:65vh">
            <table class="table fw-normal">
                <thead class="text-center">
                    <tr>
                        <th rowspan="3">Código sector</th>
                        <th rowspan="3">Sector</th>
                        <th rowspan="3">Código programa</th>
                        <th rowspan="3">Programa</th>
                        <th rowspan="3">Código producto</th>
                        <th rowspan="3">Producto</th>
                        <th rowspan="3">Código indicador</th>
                        <th rowspan="3">Indicador</th>
                        <th rowspan="3">BPIN</th>
                        <th rowspan="3">Proyecto</th>
                        <th rowspan="3">Código meta</th>
                        <th rowspan="3">Meta</th>
                        <th :colspan="(arrFuentes.length*3)+5">Fuentes</th>
                    </tr>
                    <tr>
                        <th :colspan="arrFuentes.length">Apropiación</th>
                        <th rowspan="2">Total</th>
                        <th :colspan="arrFuentes.length">Compromisos</th>
                        <th rowspan="2">Total</th>
                        <th rowspan="2">Avance</th>
                        <th :colspan="arrFuentes.length">Obligaciones</th>
                        <th rowspan="2">Total</th>
                        <th rowspan="2">Avance</th>
                    </tr>
                    <tr>
                        <th v-for = "(data,index) in arrFuentes" :key="index">{{data}}</th>
                        <th v-for = "(data,index) in arrFuentes" :key="index">{{data}}</th>
                        <th v-for = "(data,index) in arrFuentes" :key="index">{{data}}</th>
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
                        <td class="text-center">{{data.meta}}</td>
                        <td>{{data.nombre_meta}}</td>
                        <td class="text-center" v-for = "(fuente,j) in data.fuentes" :key="j">{{fuente.cantidad_certificada}}</td>
                        <td class="text-center">{{data.total_cantidad_certificada}}</td>
                        <td class="text-center" v-for = "(fuente,j) in data.fuentes" :key="j">{{fuente.cantidad_compromisos}}</td>
                        <td class="text-center">{{data.total_cantidad_compromisos}}</td>
                        <td class="text-center">{{data.total_avance_compromisos}}%</td>
                        <td class="text-center" v-for = "(fuente,j) in data.fuentes" :key="j">{{fuente.cantidad_obligaciones}}</td>
                        <td class="text-center">{{data.total_cantidad_obligaciones}}</td>
                        <td class="text-center">{{data.total_avance_obligaciones}}%</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="nav-content">
        <div class="table-responsive" style="height:65vh">
            <table class="table fw-normal">
                <thead class="text-center">
                    <tr>
                        <th rowspan="3">Código sector</th>
                        <th rowspan="3">Sector</th>
                        <th rowspan="3">Código programa</th>
                        <th rowspan="3">Programa</th>
                        <th rowspan="3">Código producto</th>
                        <th rowspan="3">Producto</th>
                        <th rowspan="3">Código indicador</th>
                        <th rowspan="3">Indicador</th>
                        <th rowspan="3">BPIN</th>
                        <th rowspan="3">Proyecto</th>
                        <th rowspan="3">Código meta</th>
                        <th rowspan="3">Meta</th>
                        <th :colspan="(arrFuentes.length*3)+5">Fuentes</th>
                    </tr>
                    <tr>
                        <th :colspan="arrFuentes.length">Apropiación</th>
                        <th rowspan="2">Total</th>
                        <th :colspan="arrFuentes.length">Compromisos</th>
                        <th rowspan="2">Total</th>
                        <th rowspan="2">Avance</th>
                        <th :colspan="arrFuentes.length">Obligaciones</th>
                        <th rowspan="2">Total</th>
                        <th rowspan="2">Avance</th>
                    </tr>
                    <tr>
                        <th v-for = "(data,index) in arrFuentes" :key="index">{{data}}</th>
                        <th v-for = "(data,index) in arrFuentes" :key="index">{{data}}</th>
                        <th v-for = "(data,index) in arrFuentes" :key="index">{{data}}</th>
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
                        <td class="text-center">{{data.meta}}</td>
                        <td>{{data.nombre_meta}}</td>
                        <td class="text-right" v-for = "(fuente,j) in data.fuentes" :key="j">{{$formatNumber(fuente.valor_certificado)}}</td>
                        <td class="text-right">{{$formatNumber(data.total_valor_certificado)}}</td>
                        <td class="text-right" v-for = "(fuente,j) in data.fuentes" :key="j">{{$formatNumber(fuente.valor_compromisos)}}</td>
                        <td class="text-right">{{$formatNumber(data.total_valor_compromisos)}}</td>
                        <td class="text-center">{{data.total_avance_compromisos}}%</td>
                        <td class="text-right" v-for = "(fuente,j) in data.fuentes" :key="j">{{$formatNumber(fuente.valor_obligaciones)}}</td>
                        <td class="text-right">{{$formatNumber(data.total_valor_obligaciones)}}</td>
                        <td class="text-center">{{data.total_avance_obligaciones}}%</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php footerAdmin($data)?>