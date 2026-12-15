    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Recaudos por clasificar</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" placeholder="Número o concepto del recaudo" v-model="strBuscarModal" @keyup.enter="buscarModal()" @search="buscarModal()">
                    </div>
                    <h2 class="titulos m-0">Recaudos encontrados: {{ arrModal.length }}</h2>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Número</th>
                                    <th>Fecha</th>
                                    <th>Vigencia</th>
                                    <th>Concepto</th>
                                    <th>Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="item in arrModal" :key="item.number" class="cursor-pointer" style="text-transform: uppercase;" @dblclick="elegirRecaudo(item)">
                                    <td class="text-center">{{ item.number }}</td>
                                    <td class="text-center text-nowrap">{{ item.date }}</td>
                                    <td class="text-center">{{ item.fiscal_year }}</td>
                                    <td>{{ item.concept }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(item.value) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!isLoading && arrModal.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
