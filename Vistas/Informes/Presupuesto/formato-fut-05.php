<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha inicial:</label>
        <input type="date" v-model="strFechaInicial" >
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha final:</label>
        <input type="date" v-model="strFechaFinal">
    </div>
    <multiselect tag="secciones"  title="Secciones"  format="-"  :values="['codigo']"  :showup="['codigo','nombre']" 
        :options="arrSecciones"  v-model="selectSecciones">
        <template v-slot="{options}">
            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'secciones'+index" :data="data">
                {{data.codigo+'-'+data.nombre}}
            </multiselect-option>
        </template>
    </multiselect>
    <div class="form-control">
        <label class="form-label mb-0" for="">Medio de pago:</label>
        <select v-model="selectPago">
            <option value="">Todo</option>
            <option value="CSF">CSF</option>
            <option value="SSF">SSF</option>
        </select>
    </div>
    <multiselect tag="vigencia"  title="Vigencia del gasto"  format="-"  :values="['id']"  :showup="['id','nombre']" 
        :options="arrVigencias"  v-model="selectVigencias">
        <template v-slot="{options}">
            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'vigencia'+index" :data="data">
                {{data.id+'-'+data.nombre}}
            </multiselect-option>
        </template>
    </multiselect>
    <div class="form-control justify-between">
        <div></div>
        <button type="button" @click="generar()" class="btn btn-primary">Generar</button>
    </div>
</div>
<div class="overflow-auto">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>RP</th>
                <th>Rubro</th>
                <th>Nombre</th>
                <th>Fuente</th>
                <th>Fecha</th>
                <th>Valor</th>
                <th>CDP</th>
                <th>Número contrato</th>
                <th>Objeto</th>
                <th>Beneficiario</th>
                <th>NIT/CC</th>
            </tr>
        </thead>
        <tbody>
            <template v-for="(cab,i) in arrData" :key="i">
                <tr class="bg-blue-light">
                    <td class="text-center fw-bold" colspan="11">{{cab.codigo+"-"+cab.nombre}}</td>
                </tr>
                <tr v-for="(data,j) in cab.detalle" :key="j">
                    <td class="text-center">{{data.rp}}</td>
                    <td>{{data.rubro}}</td>
                    <td>{{data.nombre_rubro}}</td>
                    <td>{{data.nombre_fuente}}</td>
                    <td class="text-center">{{data.fecha_formato}}</td>
                    <td class="text-right">{{$formatNumber(data.valor)}}</td>
                    <td class="text-center">{{data.cdp}}</td>
                    <td>{{data.contrato}}</td>
                    <td>{{data.objeto}}</td>
                    <td>{{data.nombre_tercero}}</td>
                    <td>{{data.tercero}}</td>
                </tr>
            </template>    
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>