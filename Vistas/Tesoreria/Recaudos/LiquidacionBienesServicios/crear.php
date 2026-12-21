<?php headerAdmin($data); ?>
<?php require __DIR__.'/_modales.php'; ?>
    <div class="d-flex justify-end align-items-center barra-estado" style="padding: 0 8px;">
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="nav-tabs p-1">
        <div class="nav-item" :class="{ active: strTab == 'orden' }" @click="strTab = 'orden'">Orden de pago</div>
        <div class="nav-item" :class="{ active: strTab == 'retenciones' }" @click="strTab = 'retenciones'">Retenciones</div>
    </div>
    <div v-show="strTab == 'orden'">
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Número:</label>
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
            <div class="form-control w-40">
                <label class="form-label">Centro de costo:</label>
                <select v-model="strCentroCosto">
                    <option value="">Seleccione ...</option>
                    <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
                </select>
            </div>
        </div>
        <div class="d-flex flex-wrap">
            <div class="form-control w-50">
                <label class="form-label">Contribuyente:</label>
                <div class="d-flex">
                    <input type="text" class="w-30 me-1 colordobleclik" title="Doble clic para buscar el tercero" v-model="objTercero.documento" @change="buscarTercero()" @dblclick="abrirModal('terceros')" autocomplete="off">
                    <input type="text" :value="objTercero.nombre" readonly>
                </div>
            </div>
            <div class="form-control w-50">
                <label class="form-label">Concepto:</label>
                <input type="text" v-model="strConcepto">
            </div>
        </div>
        <h2 class="titulos m-0 mt-2">Agregar ingreso</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-40">
                <label class="form-label">Ingreso:</label>
                <div class="d-flex">
                    <input type="text" class="w-25 me-1 colordobleclik" title="Doble clic para buscar el ingreso" v-model="objIngreso.codigo" @change="buscarIngreso()" @dblclick="abrirModal('ingresos')" autocomplete="off">
                    <input type="text" :value="objIngreso.nombre" readonly>
                </div>
            </div>
            <div class="form-control w-30">
                <label class="form-label">Fuente:</label>
                <div class="d-flex">
                    <input type="text" class="w-40 me-1 colordobleclik" title="Doble clic para ver las fuentes del ingreso" v-model="objFuente.codigo" @dblclick="abrirFuentes()" autocomplete="off">
                    <input type="text" :value="objFuente.nombre" readonly>
                </div>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Valor:</label>
                <input type="text" class="text-right" v-model="strValor" inputmode="decimal" @input="strValor = soloDecimal(strValor)" @keyup.enter="agregarLinea()">
            </div>
            <div class="form-control justify-end" style="width: auto;">
                <button type="button" class="btn btn-primary" @click="agregarLinea()">Agregar</button>
            </div>
        </div>
        <h2 class="titulos m-0 mt-2">Detalle<span v-if="arrLineas.length">: {{ arrLineas.length }} {{ arrLineas.length == 1 ? 'ingreso' : 'ingresos' }}</span></h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th class="text-nowrap" style="width: 1%;">Código</th>
                        <th>Ingreso</th>
                        <th>Centro de costo</th>
                        <th class="text-nowrap" style="width: 1%;">Fuente</th>
                        <th class="text-nowrap" style="width: 1%;">Valor</th>
                        <th class="text-nowrap" style="width: 1%;">IVA</th>
                        <th class="text-nowrap" style="width: 1%;">Total</th>
                        <th style="width: 1%;"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in arrLineas" :key="index">
                        <td class="text-center">{{ linea.income_code }}</td>
                        <td>{{ linea.income_name }}</td>
                        <td>{{ linea.cost_center }}</td>
                        <td class="text-center text-nowrap">{{ linea.source }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.net_value) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.vat_value) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.total_value) }}</td>
                        <td class="text-center"><button type="button" class="btn btn-sm btn-danger" title="Eliminar el ingreso" @click="eliminarLinea(index)">Eliminar</button></td>
                    </tr>
                    <tr v-if="!arrLineas.length">
                        <td colspan="8" class="text-center">Agregue los ingresos de la liquidación.</td>
                    </tr>
                    <tr class="fw-bold bg-gray">
                        <td colspan="4" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalNeto) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalIva) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalLineas) }}</td>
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
