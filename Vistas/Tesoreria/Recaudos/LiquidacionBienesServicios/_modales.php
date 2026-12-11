    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ objModales[strModal]?.titulo }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" :placeholder="objModales[strModal]?.placeholder" v-model="strBuscarModal" @keyup.enter="buscarModal()" @search="buscarModal()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>{{ strModal == 'terceros' ? 'Documento' : 'Código' }}</th>
                                    <th>Nombre</th>
                                    <th v-if="strModal == 'ingresos'">Tipo</th>
                                    <th v-if="strModal == 'ingresos'">Parametrización</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item, index) in arrModal" :key="index" class="cursor-pointer" @dblclick="elegirModal(item)">
                                    <td class="text-center">{{ item.code ?? item.document }}</td>
                                    <td>{{ item.name }}</td>
                                    <td v-if="strModal == 'ingresos'" class="text-center">{{ item.type }}</td>
                                    <td v-if="strModal == 'ingresos'" class="text-center">
                                        <span class="badge" :class="item.parametrized ? 'badge-success' : 'badge-danger'">{{ item.parametrized ? 'Parametrizado' : 'No parametrizado' }}</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!isLoading && arrModal.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
