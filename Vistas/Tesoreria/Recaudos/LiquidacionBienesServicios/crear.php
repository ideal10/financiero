<?php headerAdmin($data); ?>
<?php require __DIR__.'/_modales.php'; ?>
    <div class="nav-tabs p-1">
        <div class="nav-item" :class="{ active: strTab == 'orden' }" @click="strTab = 'orden'">Orden de pago</div>
        <div class="nav-item" :class="{ active: strTab == 'retenciones' }" @click="strTab = 'retenciones'">Retenciones</div>
    </div>
    <div v-show="strTab == 'orden'">
        <div class="d-flex">
            <div class="form-control w-15">
                <label class="form-label">Número liquidación:</label>
                <input type="text" class="text-center" :value="intConsecutivo" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFecha" @change="cambiarVigencia()">
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="strVigencia" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Causación contable:</label>
                <select v-model="strCausacion">
                    <option value="1">Si</option>
                    <option value="2">No</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label">Centro de costo:</label>
                <select v-model="strCentroCosto">
                    <option value="">Seleccione ...</option>
                    <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
                </select>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Concepto liquidación:</label>
                <input type="text" v-model="strConcepto">
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Contribuyente:</label>
                <div class="d-flex">
                    <input type="text" class="w-25 colordobleclik" title="Doble clic para buscar el tercero" v-model="objTercero.documento" @change="buscarTercero()" @dblclick="abrirModal('terceros')" autocomplete="off">
                    <input type="text" :value="objTercero.nombre" readonly>
                </div>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Código ingreso:</label>
                <div class="d-flex">
                    <input type="text" class="w-25 colordobleclik" title="Doble clic para buscar el ingreso" v-model="objIngreso.codigo" @change="buscarIngreso()" @dblclick="abrirModal('ingresos')" autocomplete="off">
                    <input type="text" :value="objIngreso.nombre" readonly>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label">Fuente:</label>
                <div class="d-flex">
                    <input type="text" class="w-25 colordobleclik" title="Doble clic para ver las fuentes del ingreso" v-model="objFuente.codigo" @dblclick="abrirFuentes()" autocomplete="off">
                    <input type="text" :value="objFuente.nombre" readonly>
                </div>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor:</label>
                <div class="d-flex">
                    <input type="text" class="text-right me-1" v-model="strValor" inputmode="decimal" @input="strValor = soloDecimal(strValor)">
                    <button type="button" class="btn btn-primary" @click="agregarLinea()">Agregar</button>
                </div>
            </div>
        </div>
        <h2 class="titulos m-0">Detalle liquidación recaudos</h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Código</th>
                        <th>Ingreso</th>
                        <th>Centro costo</th>
                        <th>Fuente</th>
                        <th>Valor</th>
                        <th>IVA</th>
                        <th>Total</th>
                        <th>Eliminar</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in arrLineas" :key="index">
                        <td class="text-center">{{ linea.income_code }}</td>
                        <td>{{ linea.income_name }}</td>
                        <td class="text-center">{{ linea.cost_center }}</td>
                        <td class="text-center">{{ linea.source }}</td>
                        <td class="text-right">{{ $formatNumber(linea.net_value) }}</td>
                        <td class="text-right">{{ $formatNumber(linea.vat_value) }}</td>
                        <td class="text-right">{{ $formatNumber(linea.total_value) }}</td>
                        <td class="text-center"><button type="button" class="btn btn-sm btn-danger" @click="eliminarLinea(index)">Eliminar</button></td>
                    </tr>
                    <tr class="fw-bold">
                        <td colspan="4" class="text-right">Total:</td>
                        <td class="text-right">{{ $formatNumber(totalNeto) }}</td>
                        <td class="text-right">{{ $formatNumber(totalIva) }}</td>
                        <td class="text-right">{{ $formatNumber(totalLineas) }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Son:</label>
                <input type="text" v-model="strLetras">
            </div>
        </div>
    </div>
    <div v-show="strTab == 'retenciones'">
<?php require __DIR__.'/_retenciones.php'; ?>
    </div>
<?php footerAdmin($data); ?>
