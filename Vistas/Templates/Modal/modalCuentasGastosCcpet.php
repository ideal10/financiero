<div v-show="modalCuentasGastosPtto" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar rubros de gastos</h5>
                <button type="button" @click="modalCuentasGastosPtto=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por nombre o rubro" v-model="strBuscar">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Tipo:</label>
                        <select v-model="selectTipoCuenta" @change="getCuentasCcpet()">
                            <option value="funcionamiento">Funcionamiento</option>
                            <option value="inversion">Inversión</option>
                            <option value="">Todo</option>
                        </select>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Rubro</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in filterRubros" :key="index" @dblclick="selectItem(data)">
                                <td>{{data.cuenta ? data.cuenta : data.codigo}}</td>
                                <td>{{data.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
