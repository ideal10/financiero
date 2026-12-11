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
                        <input type="search" placeholder="Código o nombre" v-model="strBuscarCuenta" @input="buscarCuentasAlEscribir()" @keyup.enter="buscarCuentas()" @search="buscarCuentas()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Código</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in arrCuentas" :key="cuenta.code" class="cursor-pointer" :class="{ 'fw-bold bg-gray': cuenta.type !== 'Auxiliar' }" @dblclick="elegirCuenta(cuenta)">
                                    <td>{{ cuenta.code }}</td>
                                    <td>{{ cuenta.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-show="!isFiltrosOcultos">
        <div class="d-flex flex-wrap">
            <div class="form-control" style="width: 8%;">
                <label class="form-label">Nivel:</label>
                <select v-model="objFiltros.nivel">
                    <option v-for="nivel in arrNiveles" :key="nivel" :value="String(nivel)">{{ nivel }}</option>
                </select>
            </div>
            <div class="form-control" style="width: 13%;">
                <label class="form-label">Fecha inicial:</label>
                <input type="date" v-model="objFiltros.fecha">
            </div>
            <div class="form-control" style="width: 13%;">
                <label class="form-label">Fecha final:</label>
                <input type="date" v-model="objFiltros.fecha2">
            </div>
            <div class="form-control" style="width: 13%;">
                <label class="form-label">Cuenta inicial:</label>
                <input type="text" class="colordobleclik" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta1" inputmode="numeric" @input="objFiltros.cuenta1 = soloNumeros(objFiltros.cuenta1)" @dblclick="abrirCuentas('cuenta1')">
            </div>
            <div class="form-control" style="width: 13%;">
                <label class="form-label">Cuenta final:</label>
                <input type="text" class="colordobleclik" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta2" inputmode="numeric" @input="objFiltros.cuenta2 = soloNumeros(objFiltros.cuenta2)" @dblclick="abrirCuentas('cuenta2')">
            </div>
            <div class="w-25">
                <multiselect tag="centros" title="Centros de costo" placeholder="Todos" all="true" search="true" :values="['code']" :showup="['code']"
                    :options="arrCentros" v-model="arrCentrosElegidos">
                    <template v-slot="{options}">
                        <multiselect-option v-for="centro in options" :key="centro.code" :checked="centro.is_checked" :tag="'centros' + centro.code" :data="centro">
                            {{ centro.code }} - {{ centro.name }}
                        </multiselect-option>
                    </template>
                </multiselect>
            </div>
            <div class="form-control justify-end" style="width: auto;">
                <button type="button" @click="generar()" class="btn btn-primary" :disabled="isLoading">Generar</button>
            </div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <h2 class="titulos m-0">Balance de prueba por tercero<span v-if="intCuentas">: {{ intCuentas }} cuentas</span></h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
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
            <tbody v-if="objTotales">
                <template v-for="(fila, index) in arrFilasVisibles" :key="index">
                    <tr v-if="fila.esTercero" class="bg-green-cyan fila-balance">
                        <td>{{ fila.code }}</td>
                        <td>{{ textoNombrePropio(fila.name) }}</td>
                        <td class="text-right">0.00</td>
                        <td class="text-right">{{ fila.debits_formato }}</td>
                        <td class="text-right">{{ fila.credits_formato }}</td>
                        <td class="text-right">0.00</td>
                    </tr>
                    <tr v-else class="fila-balance" :class="{ 'fw-bold': !fila.detail, 'cursor-pointer': fila.auxiliary }" @dblclick="abrirAuxiliar(fila)">
                        <td>{{ fila.code }}</td>
                        <td>{{ textoOracion(fila.name) }}</td>
                        <td class="text-right">{{ fila.opening_balance_formato }}</td>
                        <td class="text-right">{{ fila.debits_formato }}</td>
                        <td class="text-right">{{ fila.credits_formato }}</td>
                        <td class="text-right">{{ fila.closing_balance_formato }}</td>
                    </tr>
                </template>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="6" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ arrFilas.length }} filas…</td>
                </tr>
                <tr class="fw-bold bg-gray">
                    <td colspan="2" class="text-right">Totales:</td>
                    <td class="text-right">{{ objTotales.opening_balance_formato }}</td>
                    <td class="text-right">{{ objTotales.debits_formato }}</td>
                    <td class="text-right">{{ objTotales.credits_formato }}</td>
                    <td class="text-right">{{ objTotales.closing_balance_formato }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="objTotales && !isLoading && intCuentas == 0" class="text-center fw-normal">No hay cuentas con saldo o movimientos en el periodo.</p>
    </div>
<?php footerAdmin($data); ?>
