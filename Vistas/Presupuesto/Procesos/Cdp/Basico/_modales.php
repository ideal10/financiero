    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ titulosModal[strModal] }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div v-if="strModal != 'fuente' && strModal != 'programatico'" class="form-control">
                        <input type="search" placeholder="Código o nombre" v-model="strBuscarModal" @keyup.enter="buscarModal()" @search="buscarModal()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Código</th>
                                    <th>Nombre</th>
                                    <th v-if="strModal == 'cuenta'" style="width: 1%;">Tipo</th>
                                    <th v-if="strModal == 'cdp'" class="text-nowrap" style="width: 1%;">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item, index) in arrModal" :key="index" class="cursor-pointer" :class="{ 'fw-bold': item.type == 'A' }" @dblclick="elegirModal(item)">
                                    <td>{{ item.code }}</td>
                                    <td>{{ item.name }}</td>
                                    <td v-if="strModal == 'cuenta'" class="text-center">{{ item.type }}</td>
                                    <td v-if="strModal == 'cdp'" class="text-right text-nowrap">${{ $formatNumber(item.balance) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="arrModal.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-show="isModalCpc" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ strClasificadorCpc == '2' ? 'Bienes transportables' : 'Servicios' }}</h5>
                    <button type="button" @click="isModalCpc = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" placeholder="Buscar producto: código o nombre" v-model="strBuscarCpc" @keyup.enter="buscarCpc()" @search="buscarCpc()">
                    </div>
                    <div v-if="arrRutaCpc.length" class="d-flex flex-wrap align-items-center mb-2">
                        <button type="button" class="btn btn-sm btn-white me-1" @click="abrirNivelCpc(null)">Inicio</button>
                        <button v-for="(nodo, index) in arrRutaCpc" :key="nodo.code" type="button" class="btn btn-sm btn-white me-1" @click="abrirNivelCpc(index)">{{ nodo.code }}</button>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 15%;">Código</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="nodo in arrCpc" :key="nodo.code" class="cursor-pointer" :class="{ 'fw-bold': !nodo.selectable }" @dblclick="elegirCpc(nodo)">
                                    <td>{{ nodo.code }}</td>
                                    <td>{{ nodo.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="arrCpc.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
