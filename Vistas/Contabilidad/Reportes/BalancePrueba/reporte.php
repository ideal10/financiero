<?php headerAdmin($data); ?>
    <div v-show="isModalCuentas" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cuentas contables</h5>
                    <button type="button" @click="isModalCuentas = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" placeholder="Código o nombre" v-model="strBuscarCuenta" @keyup.enter="buscarCuentas()" @search="buscarCuentas()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Código</th>
                                    <th>Nombre</th>
                                    <th>Tipo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in arrCuentas" :key="cuenta.code" class="cursor-pointer" @dblclick="elegirCuenta(cuenta)">
                                    <td>{{ cuenta.code }}</td>
                                    <td>{{ cuenta.name }}</td>
                                    <td class="text-center">{{ cuenta.type }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Nivel:</label>
            <select v-model="objFiltros.nivel">
                <option v-for="nivel in arrNiveles" :key="nivel" :value="String(nivel)">{{ nivel }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha inicial:</label>
            <input type="date" v-model="objFiltros.fecha" data-calendario>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha final:</label>
            <input type="date" v-model="objFiltros.fecha2" data-calendario>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Cuenta inicial:</label>
            <div class="d-flex">
                <input type="text" v-model="objFiltros.cuenta1" inputmode="numeric" @input="objFiltros.cuenta1 = soloNumeros(objFiltros.cuenta1)">
                <button type="button" class="btn btn-primary" title="Buscar cuenta" @click="abrirCuentas('cuenta1')">...</button>
            </div>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Cuenta final:</label>
            <div class="d-flex">
                <input type="text" v-model="objFiltros.cuenta2" inputmode="numeric" @input="objFiltros.cuenta2 = soloNumeros(objFiltros.cuenta2)">
                <button type="button" class="btn btn-primary" title="Buscar cuenta" @click="abrirCuentas('cuenta2')">...</button>
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div v-if="objFiltros.origen == 'entidad'" class="w-25">
            <multiselect tag="centros" title="Centros de costo" placeholder="Todos" all="true" search="true" :values="['code']" :showup="['code']"
                :options="arrCentros" v-model="arrCentrosElegidos">
                <template v-slot="{options}">
                    <multiselect-option v-for="centro in options" :key="centro.code" :checked="centro.is_checked" :tag="'centros' + centro.code" :data="centro">
                        {{ centro.code }} - {{ centro.name }}
                    </multiselect-option>
                </template>
            </multiselect>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Agregado:</label>
            <label for="checkAgregado" class="form-switch">
                <input type="checkbox" id="checkAgregado" :checked="objFiltros.origen == 'agregado'" @change="elegirOrigen('agregado', $event.target.checked)">
                <span></span>
            </label>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Externo:</label>
            <label for="checkExterno" class="form-switch">
                <input type="checkbox" id="checkExterno" :checked="objFiltros.origen == 'externo'" @change="elegirOrigen('externo', $event.target.checked)">
                <span></span>
            </label>
        </div>
        <div v-if="objFiltros.origen == 'externo'" class="form-control w-25">
            <label class="form-label">Entidad externa:</label>
            <select v-model="objFiltros.externo">
                <option value="">Seleccione...</option>
                <option v-for="externo in arrExternos" :key="externo.code" :value="externo.code">{{ externo.code }} - {{ externo.name }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Cierre:</label>
            <label for="checkCierre" class="form-switch">
                <input type="checkbox" id="checkCierre" v-model="objFiltros.cierre">
                <span></span>
            </label>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Sin reversión:</label>
            <label for="checkSinReversion" class="form-switch">
                <input type="checkbox" id="checkSinReversion" v-model="objFiltros.sin_reversion">
                <span></span>
            </label>
        </div>
        <div class="form-control justify-between w-15">
            <div></div>
            <button type="button" @click="generar()" class="btn btn-primary" :disabled="isLoading">Generar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Balance de prueba<span v-if="arrLineas.length">: {{ arrLineas.length }} cuentas</span></h2>
    <p v-if="arrLineas.length" class="fw-normal m-0 ps-2">Doble clic en una cuenta del nivel para abrir su auxiliar.</p>
    <div class="table-responsive overflow-auto">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Cuenta</th>
                    <th>Saldo anterior</th>
                    <th>Débito</th>
                    <th>Crédito</th>
                    <th>Saldo final</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="linea in arrLineas" :key="linea.code" :class="linea.detail ? 'cursor-pointer' : 'fw-bold'" @dblclick="abrirAuxiliar(linea)">
                    <td>{{ linea.code }}</td>
                    <td>{{ linea.name }}</td>
                    <td class="text-right">{{ linea.opening_balance_formato }}</td>
                    <td class="text-right">{{ linea.debits_formato }}</td>
                    <td class="text-right">{{ linea.credits_formato }}</td>
                    <td class="text-right">{{ linea.closing_balance_formato }}</td>
                </tr>
                <tr v-if="objTotales" class="fw-bold bg-gray">
                    <td colspan="2" class="text-right">Totales:</td>
                    <td class="text-right">{{ objTotales.opening_balance_formato }}</td>
                    <td class="text-right">{{ objTotales.debits_formato }}</td>
                    <td class="text-right">{{ objTotales.credits_formato }}</td>
                    <td class="text-right">{{ objTotales.closing_balance_formato }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="isGenerado && !isLoading && arrLineas.length == 0" class="text-center fw-normal">No hay cuentas con saldo o movimientos en el periodo.</p>
    </div>
<?php footerAdmin($data); ?>
