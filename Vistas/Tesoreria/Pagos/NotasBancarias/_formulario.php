    <h2 class="titulos m-0 mt-2">Agregar nota</h2>
    <div class="d-flex flex-wrap">
        <div class="form-control w-25">
            <label class="form-label">Centro de costo<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="objLinea.centro_costo" @change="getGastos()">
                <option value="" disabled>Seleccione</option>
                <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Doc. banco<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" v-model="objLinea.documento" maxlength="80">
        </div>
        <div class="form-control w-30">
            <label class="form-label">Cuenta bancaria<span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="colordobleclik w-35" v-model="objLinea.cuenta_bancaria" @change="getCuenta()" @dblclick="abrirCuentas()" title="Doble clic para elegir la cuenta">
                <input type="text" :value="objLinea.cuenta ? objLinea.cuenta.bank_name + ' - ' + objLinea.cuenta.account : ''" disabled>
            </div>
        </div>
        <div class="form-control w-30">
            <label class="form-label">Gasto bancario<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="objLinea.gasto">
                <option value="" disabled>{{ objLinea.centro_costo ? 'Seleccione' : 'Seleccione el centro de costo' }}</option>
                <option v-for="gasto in arrGastos" :key="gasto.code" :value="gasto.code" :disabled="gasto.account === ''" :title="gasto.account === '' ? 'Sin cuenta contable para el centro de costo en esa fecha' : gasto.account">
                    {{ gasto.label }} - {{ gasto.name }}{{ gasto.account === '' ? ' (sin cuenta)' : '' }}
                </option>
            </select>
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-end">
        <div class="form-control w-25">
            <label class="form-label">Valor nota<span class="text-danger fw-bolder">*</span>:</label>
            <input type="number" class="text-right" min="0" step="any" v-model="objLinea.valor" @keyup.enter="agregarLinea()">
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" class="btn btn-primary" @click="agregarLinea()">Agregar</button>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Detalle</h2>
    <div class="table-responsive" style="height: auto">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%;">Item</th>
                    <th>Centro de costo</th>
                    <th>Doc. banco</th>
                    <th>Cuenta bancaria</th>
                    <th>Gasto bancario</th>
                    <th>Valor</th>
                    <th style="width: 1%;"></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(linea, index) in arrLineas" :key="index">
                    <td class="text-center">{{ index + 1 }}</td>
                    <td class="text-center">{{ linea.centro_costo }}</td>
                    <td>{{ linea.documento }}</td>
                    <td>{{ linea.cuenta_bancaria }} - {{ linea.banco }}</td>
                    <td>{{ linea.gasto_label }} - {{ linea.gasto_nombre }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(linea.valor) }}</td>
                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger" @click="quitarLinea(index)" title="Quitar">X</button></td>
                </tr>
                <tr v-if="!arrLineas.length">
                    <td colspan="7" class="text-center">Agregue por lo menos una nota.</td>
                </tr>
            </tbody>
            <tfoot v-if="arrLineas.length">
                <tr class="fw-bold">
                    <td colspan="5" class="text-right">Total:</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(total) }}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>

    <div v-show="isModalCuentas" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cuentas bancarias</h5>
                    <button type="button" @click="isModalCuentas = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" placeholder="Busca por cuenta bancaria, banco o cuenta contable" v-model="strBuscarCuenta">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Banco</th>
                                    <th>Cuenta contable</th>
                                    <th>Cuenta bancaria</th>
                                    <th>Tipo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in cuentasFiltradas" :key="cuenta.number + cuenta.account" class="cursor-pointer" @dblclick="elegirCuenta(cuenta)">
                                    <td>{{ cuenta.bank }} - {{ cuenta.bank_name }}</td>
                                    <td>{{ cuenta.account }} - {{ cuenta.account_name }}</td>
                                    <td class="text-center">{{ cuenta.number }}</td>
                                    <td class="text-center">{{ cuenta.type }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="cuentasFiltradas.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
