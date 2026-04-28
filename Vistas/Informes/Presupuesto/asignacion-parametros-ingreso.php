<?php 
    headerAdmin($data);
?>
<div class="form-control justify-between">
    <div></div>
    <input type="search" placeholder="Buscar por nombre o codigo" v-model="strBuscar" @keyup="getSearch(1,'rubro_ingreso')">
</div>
<table class="table table-hover fw-normal">
    <thead>
        <tr class="text-center">
            <th>CCPET</th>
            <th>Fuente</th>
            <th>Detalle sectorial</th>
            <th>Aplica destinación específica</th>
            <th>Tipo de norma</th>
            <th>Número de la norma</th>
            <th>Fecha de la norma</th>
        </tr>
    </thead>
    <tbody>
        <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'rubro_ingreso')">
            <td>{{data.codigo+" - "+data.nombre}}</td>
            <td>{{data.fuente+" - "+data.nombre_fuente}}</td>
            <td>
                <div class="form-control">
                    <select v-model="data.detalle_sectorial.valor">
                        <option value="">N/A</option>
                        <option v-for="(det,i) in data.detalle_sectorial.opciones" 
                                :value="det.codigo" 
                                :key="det.codigo">
                            {{det.codigo+"-"+det.nombre}}
                        </option>
                    </select>
                </div>
            </td>
            <td>
                <div class="form-control">
                    <select v-model="data.aplica_destinacion.valor">
                        <option value="">N/A</option>
                        <option v-for="(det,j) in data.aplica_destinacion.opciones" 
                            :value="det" 
                            :key="det">{{det}}
                        </option>
                    </select>
                </div>
            </td>
            <td>
                <div class="form-control">
                    <select v-model="data.norma_tipo.valor">
                        <option value="">N/A</option>
                        <option v-for="(det,k) in data.norma_tipo.opciones" 
                            :value="det.codigo" 
                            :key="det.codigo">
                            {{det.codigo+"-"+det.nombre}}
                        </option>
                    </select>
                </div>
            </td>
            <td>
                <div class="form-control">
                    <input type="text" v-model="data.norma_numero">
                </div>
            </td>
            <td>
                <div class="form-control">
                    <input type="date" v-model="data.fecha">
                </div>
            </td>
        </tr>
    </tbody>
</table>
<?php footerAdmin($data)?>