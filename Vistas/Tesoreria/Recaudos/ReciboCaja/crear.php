<?php headerAdmin($data); ?>
    <div v-show="strModal == 'liquidaciones'" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Liquidaciones pendientes de {{ tipos[strTipo] }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" :placeholder="strTipo == '1' ? 'Número, documento, propietario, concepto o código catastral' : 'Número, documento, contribuyente o concepto'" v-model="strBuscarLiquidacion" @keyup.enter="buscarLiquidaciones(1)" @search="buscarLiquidaciones(1)">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>No liquidación</th>
                                    <th>Fecha</th>
                                    <th>Documento</th>
                                    <th>Contribuyente</th>
                                    <th>Detalle</th>
                                    <th>Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="liquidacion in arrLiquidaciones" :key="liquidacion.number" class="cursor-pointer" title="Doble clic para elegir la liquidación" @dblclick="elegirLiquidacion(liquidacion)">
                                    <td class="text-center">{{ liquidacion.number }}</td>
                                    <td class="text-center text-nowrap">{{ liquidacion.date }}</td>
                                    <td class="text-center">{{ liquidacion.third_party }}</td>
                                    <td>{{ liquidacion.third_party_name }}</td>
                                    <td>{{ liquidacion.detail }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(liquidacion.value) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!isLoading && arrLiquidaciones.length == 0" class="text-center fw-normal">No hay liquidaciones pendientes{{ strBuscarLiquidacion ? ' que coincidan con la búsqueda' : '' }}.</p>
                    </div>
                    <div v-if="intTotalLiquidaciones > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaLiquidacion }} de {{ intTotalLiquidaciones }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaLiquidacion > 1" @click="buscarLiquidaciones(intPaginaLiquidacion - 1)">&lt;</li>
                            <li class="active">{{ intPaginaLiquidacion }}</li>
                            <li v-show="intPaginaLiquidacion < intTotalLiquidaciones" @click="buscarLiquidaciones(intPaginaLiquidacion + 1)">&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-show="strModal == 'cuentas'" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cuentas bancarias</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" placeholder="Tercero, razón social, cuenta o número" v-model="strBuscarModal" @keyup.enter="buscarCuentas()" @search="buscarCuentas()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Razón social</th>
                                    <th>Cuenta</th>
                                    <th>Cuenta contable</th>
                                    <th>Cuenta bancaria</th>
                                    <th>Tipo cuenta</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(cuenta, index) in arrModal" :key="index" class="cursor-pointer" style="text-transform: uppercase;" @dblclick="elegirCuenta(cuenta)">
                                    <td>{{ cuenta.holder_name }}</td>
                                    <td>{{ cuenta.account_name }}</td>
                                    <td class="text-center">{{ cuenta.account }}</td>
                                    <td class="text-center">{{ cuenta.number }}</td>
                                    <td class="text-center">{{ cuenta.type }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!isLoading && arrModal.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-show="strModal == 'nota'" class="modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Notas para revelaciones</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <textarea rows="6" v-model="strNotaModal"></textarea>
                    </div>
                    <div class="d-flex justify-end">
                        <button type="button" class="btn btn-primary" @click="strNota = strNotaModal; strModal = ''">Aceptar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">No recibo:</label>
            <input type="text" class="text-center" :value="intConsecutivo" disabled>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="strFecha" @change="cambiarFecha()">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Vigencia:</label>
            <input type="text" class="text-center" :value="strVigencia" disabled>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Recaudo<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="strTipo" @change="getLiquidacion()">
                <option value="">Seleccione...</option>
                <option value="1">Predial</option>
                <option value="2">Industria y Comercio</option>
                <option value="3">Otros Recaudos</option>
            </select>
        </div>
        <div class="form-control" :class="strTipo == '1' ? 'w-15' : 'w-30'">
            <label class="form-label">No liquidación:</label>
            <div class="d-flex">
                <input type="text" class="text-center colordobleclik" title="Doble clic para ver las liquidaciones pendientes" v-model="strLiquidacion" @change="getLiquidacion()" @keyup.enter="getLiquidacion()" @dblclick="abrirLiquidaciones()" autocomplete="off">
                <button type="button" class="btn btn-primary ms-1" title="Ver las liquidaciones pendientes" @click="abrirLiquidaciones()">...</button>
            </div>
        </div>
        <div v-if="strTipo == '1'" class="form-control w-15">
            <label class="form-label">Tipo:</label>
            <input type="text" value="Por Liquidacion" disabled>
        </div>
        <div class="d-flex align-items-center" style="margin-left: auto; padding: 0 8px;">
            <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-25">
            <label class="form-label">Recaudado en<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="strModo" @change="cambiarModo()">
                <option value="">Seleccione...</option>
                <option value="caja">Caja</option>
                <option value="banco">Banco</option>
            </select>
        </div>
        <div v-if="strModo == 'caja'" class="form-control w-50">
            <label class="form-label">Caja<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="intCaja">
                <option :value="null">Seleccione...</option>
                <option v-for="caja in arrCajas" :key="caja.id" :value="caja.id">{{ caja.name }} - {{ caja.account }}{{ caja.account_name ? ' ' + caja.account_name : '' }}</option>
            </select>
            <p v-if="!arrCajas.length" class="text-danger fw-normal m-0">No hay cajas activas: créelas en Parametrización › Parámetros Tesorería.</p>
        </div>
        <div v-if="strModo == 'banco'" class="form-control w-75">
            <label class="form-label">Cuenta bancaria<span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="w-30 me-1 colordobleclik" title="Doble clic para buscar la cuenta bancaria" placeholder="Doble clic para buscar" v-model="objCuenta.numero" @dblclick="abrirCuentas()" autocomplete="off">
                <input type="text" :value="objCuenta.nombre" disabled>
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control" :class="strTipo == '1' || strTipo == '2' ? 'w-50' : 'w-75'">
            <label class="form-label">Contribuyente:</label>
            <div class="d-flex">
                <input type="text" class="w-30 me-1" :value="objLiquidacion.third_party" title="Documento" disabled>
                <input type="text" :value="objLiquidacion.third_party_name" :title="objLiquidacion.third_party_name" disabled>
            </div>
        </div>
        <div v-if="strTipo == '1' || strTipo == '2'" class="form-control w-25">
            <label class="form-label">No cuota:</label>
            <input type="text" class="text-center" :value="objLiquidacion.found ? objLiquidacion.installment + ' / ' + objLiquidacion.installments : ''" disabled>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Valor:</label>
            <input type="text" class="text-right fw-bold" :value="objLiquidacion.found ? '$' + $formatNumber(objLiquidacion.value) : ''" disabled>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Concepto:</label>
            <div class="d-flex">
                <input type="text" v-model="strConcepto" :title="strConcepto">
                <button type="button" class="btn ms-1 text-nowrap" :class="strNota ? 'btn-success' : 'btn-primary'" :title="strNota ? 'Editar la nota para revelaciones' : 'Agregar una nota para revelaciones'" @click="abrirNota()">Notas</button>
            </div>
        </div>
    </div>
    <h2 class="titulos m-0 mt-2">Detalle recibo de caja<span v-if="objLiquidacion.lines.length">: {{ objLiquidacion.lines.length }} {{ objLiquidacion.lines.length == 1 ? 'ingreso' : 'ingresos' }}</span></h2>
    <div class="table-responsive" style="height: auto">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th class="text-nowrap" style="width: 10%;">Código</th>
                    <th>Ingreso</th>
                    <th class="text-nowrap" style="width: 20%;">Valor</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(linea, index) in objLiquidacion.lines" :key="index">
                    <td class="text-center">{{ linea.code }}</td>
                    <td>{{ linea.name }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                </tr>
                <tr v-if="!objLiquidacion.lines.length">
                    <td colspan="3" class="text-center">Seleccione el recaudo y digite la liquidación.</td>
                </tr>
                <tr class="fw-bold bg-gray">
                    <td colspan="2" class="text-right">Total:</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(objLiquidacion.total) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Son:</label>
            <input type="text" :value="strLetras" :title="strLetras" disabled>
        </div>
    </div>
<?php footerAdmin($data); ?>
