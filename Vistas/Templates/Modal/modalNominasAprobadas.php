<div v-show="isModalNominasAprobadas" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar nóminas</h5>
                <button type="button" @click="isModalNominasAprobadas=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Fecha Inicial:</label>
                        <input type="date" v-model="strFechaInicial" @change="getSearch(1,'nominas')">
                    </div>
                    <div class="form-control">
                        <label class="form-label">Fecha Final:</label>
                        <input type="date" v-model="strFechaFinal" @change="getSearch(1,'nominas')">
                    </div>
                    <div class="form-control">
                        <label class="form-label">Código:</label>
                        <input type="number" v-model="strCodigo" @keyup="getSearch(1,'nominas')">
                    </div>
                    <div class="form-control">
                        <label class="form-label">Liquidación:</label>
                        <input type="number" v-model="strLiquidacion" @keyup="getSearch(1,'nominas')">
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Código</th>
                                <th>Fecha</th>
                                <th>Liquidación</th>
                                <th>Descripción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'nominas')">
                                <td class="text-center">{{data.id}}</td>
                                <td class="text-center">{{data.fecha}}</td>
                                <td class="text-center">{{data.nomina}}</td>
                                <td>{{data.descripcion}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","nominas")?>
            </div>
        </div>
    </div>
</div>
