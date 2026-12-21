<?php headerAdmin($data); ?>
<?php require __DIR__.'/_modales.php'; ?>
    <div class="d-flex justify-end align-items-center barra-estado" style="padding: 0 8px;">
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Número ingreso:</label>
            <input type="text" class="text-center" :value="intConsecutivo" disabled>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="strFecha">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Vigencia:</label>
            <input type="text" class="text-center" :value="strVigencia" disabled>
        </div>
        <div class="form-control w-50">
            <label class="form-label">Cuenta<span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="w-30 me-1 colordobleclik" title="Doble clic para buscar la cuenta bancaria" :value="objCuenta.numero" @dblclick="abrirModal('cuentas')" autocomplete="off" readonly>
                <input type="text" :value="objCuenta.nombre" disabled>
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control">
            <label class="form-label">Concepto recaudo:</label>
            <input type="text" v-model="strConcepto">
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-50">
            <label class="form-label">Contribuyente:</label>
            <div class="d-flex">
                <input type="text" class="w-30 me-1 colordobleclik" title="Doble clic para buscar el tercero" v-model="objTercero.documento" @change="buscarTercero()" @dblclick="abrirModal('terceros')" autocomplete="off">
                <input type="text" :value="objTercero.nombre" disabled>
            </div>
        </div>
        <div class="form-control w-50">
            <label class="form-label">Ingreso:</label>
            <div class="d-flex">
                <input type="text" class="w-15 me-1 text-center" :value="objIngreso.code" disabled>
                <input type="text" :value="objIngreso.name" disabled>
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-40">
            <label class="form-label">Centro de costo:</label>
            <select v-model="strCentroCosto">
                <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Valor:</label>
            <input type="text" class="text-right" v-model="strValor" inputmode="decimal" @input="strValor = soloDecimal(strValor)" @keyup.enter="agregarLinea()">
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" class="btn btn-primary" @click="agregarLinea()">Agregar</button>
        </div>
    </div>
    <h2 class="titulos m-0 mt-2">Detalle ingresos sin identificar<span v-if="arrLineas.length">: {{ arrLineas.length }} {{ arrLineas.length == 1 ? 'ingreso' : 'ingresos' }}</span></h2>
    <div class="table-responsive" style="height: auto">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th class="text-nowrap" style="width: 1%;">Código</th>
                    <th>Ingreso</th>
                    <th class="text-nowrap" style="width: 1%;">Valor</th>
                    <th style="width: 1%;"></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(linea, index) in arrLineas" :key="index">
                    <td class="text-center">{{ linea.code }}</td>
                    <td>{{ linea.name }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-danger" title="Quitar el ingreso" @click="eliminarLinea(index)">Eliminar</button>
                    </td>
                </tr>
                <tr v-if="!arrLineas.length">
                    <td colspan="4" class="text-center">Agregue el valor que se recauda.</td>
                </tr>
                <tr class="fw-bold bg-gray">
                    <td colspan="2" class="text-right">Total:</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(totalLineas) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Son:</label>
            <input type="text" :value="strLetras" disabled>
        </div>
    </div>
<?php footerAdmin($data); ?>
