<?php headerAdmin($data); ?>
   <div>
        <div class="d-flex">
            <div class="form-control w-25">
                <label class="form-label " for="">Consecutivo inicial</label>
                <input type="number" class="text-center" v-model="intConsecIni">
            </div>

            <div class="form-control w-25">
                <label class="form-label " for="">Consecutivo final</label>
                <input type="number" class="text-center" v-model="intConsecFin">
            </div>

            <div class="form-control w-25">
                <label class="form-label " for="">Fecha inicial</label>
                <input type="date" class="text-center" v-model="txtFechaIni">
            </div>

            <div class="form-control w-25">
                <label class="form-label " for="">Fecha final</label>
                <input type="date" class="text-center" v-model="txtFechaFin">
            </div>

            <div class="form-control">
                <label class="form-label " for="">Buscar</label>
                <input type="text" placeholder="Buscar por detalle" v-model="txtSearch">
            </div>

            <div class="form-control justify-between w-15">
                <label for=""></label>
                <button type="button" class="btn btn-primary" @click="getData()">Buscar</button>
            </div>
        </div>

        <div class="table-responsive overflow-auto" style="height:55vh">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Consecutivo</th>
                        <th>Fecha</th>
                        <th>Cosec obligación</th>
                        <th>Valor obligación</th>
                        <th>Valor legalización</th>
                        <th>Detalle</th>
                        <th>Beneficiario Obligación</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in arrSearch" :key="index">
                        <td class="text-center">{{ data.consecutivo }}</td>                    
                        <td class="text-center">{{ formatFecha(data.fecha) }}</td>
                        <td class="text-center">{{ data.cod_obligacion }}</td>
                        <td class="text-right">{{ viewFormatNumber(data.valor_obligacion) }}</td>
                        <td class="text-right">{{ viewFormatNumber(data.valor_legalizacion) }}</td>
                        <td>{{ data.detalle }}</td>
                        <td>{{ data.tercero }} - {{ data.nomTercero }}</td>
                        <td class="text-center">
                            <span :class="data.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                                {{ (data.estado == 'S') ? "Activo" : ((data.estado == 'N') ? "Anulado" : "Reversado") }}
                            </span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
   </div>
<?php footerAdmin($data); ?>