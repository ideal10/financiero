    <div v-show="isModal" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Liquidaciones de <?= htmlspecialchars($data['liquidacion'], ENT_QUOTES, 'UTF-8') ?> pendientes de pago</h5>
                    <button type="button" @click="isModal = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex">
                        <div class="form-control">
                            <input type="search" placeholder="Número, documento del tercero o concepto" v-model="strBuscarModal" @keyup.enter="getLiquidaciones(1)">
                        </div>
                        <div class="form-control w-15">
                            <select v-model="strPorPaginaModal" @change="getLiquidaciones(1)">
                                <option v-for="tamano in [25, 50, 100, 250, 500, 1000]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
                                <option value="">Todo</option>
                            </select>
                        </div>
                        <div class="form-control justify-end" style="width: auto;">
                            <button type="button" class="btn btn-primary" @click="getLiquidaciones(1)">Buscar</button>
                        </div>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th class="text-nowrap" style="width: 1%;">Liquidación</th>
                                    <th>Fecha</th>
                                    <th>Tercero</th>
                                    <th>Concepto</th>
                                    <th class="text-nowrap" style="width: 1%;">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="liquidacion in arrLiquidaciones" :key="liquidacion.number" class="cursor-pointer" @dblclick="elegirLiquidacion(liquidacion)" title="Doble clic para elegirla">
                                    <td class="text-center">{{ liquidacion.number }}</td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(liquidacion.date) }}</td>
                                    <td>{{ liquidacion.third_party }} - {{ liquidacion.third_party_name }}</td>
                                    <td>{{ liquidacion.concept }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(liquidacion.value) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!isLoading && arrLiquidaciones.length == 0" class="text-center fw-normal">No hay liquidaciones pendientes con ese filtro.</p>
                    </div>
                    <div v-if="intPaginasModal > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaModal }} de {{ intPaginasModal }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaModal > 1" @click="getLiquidaciones(1)">&lt;&lt;</li>
                            <li v-show="intPaginaModal > 1" @click="getLiquidaciones(intPaginaModal - 1)">&lt;</li>
                            <li v-for="pagina in botones(intPaginaModal, intPaginasModal)" :key="pagina" :class="intPaginaModal == pagina ? 'active' : ''" @click="getLiquidaciones(pagina)">{{ pagina }}</li>
                            <li v-show="intPaginaModal < intPaginasModal" @click="getLiquidaciones(intPaginaModal + 1)">&gt;</li>
                            <li v-show="intPaginaModal < intPaginasModal" @click="getLiquidaciones(intPaginasModal)">&gt;&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
