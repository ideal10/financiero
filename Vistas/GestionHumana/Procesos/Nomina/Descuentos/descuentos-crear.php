<?php headerAdmin($data);?>
<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
        <input type="date" v-model="txtFecha">
    </div>
    <div class="form-control">
        <label class="form-label">Contrato laboral <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" v-model="objContrato.codigo" @dblclick="isModalContrato=true" @change="search('cod_contrato');setDescription();" class="colordobleclik w-25">
            <input type="text" v-model="objContrato.nombre" disabled>
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Valor <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" :value="valorCuota" @keyup="setValue($event);getCuotas()">
    </div>
    <div class="form-control">
        <label class="form-label">Cuotas <span class="text-danger fw-bolder">*</span>:</label>
        <input type="number" v-model="txtCuotas" @keyup="getCuotas()">
    </div>
    <div class="form-control">
        <label class="form-label">Modo de pago <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="selectModoPago">
            <option value="CSF">CSF</option>
            <option value="SSF">SSF</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Variable de descuento <span class="text-danger fw-bolder">*</span>:</label>
        <select v-if="selectModoPago == 'CSF'" v-model="selectRetencion" @change="setDescription">
            <option value="">Seleccione</option>
            <option v-for="(data,index) in arrVariablesRet" :key="index" :value="data.codigo">{{data.codigo+"-"+data.nombre}}</option>
        </select>
        <select v-if="selectModoPago == 'SSF'" v-model="selectSsf" @change="setDescription">
            <option value="">Seleccione</option>
            <option v-for="(data,index) in arrVariablesSsf" :key="index" :value="data.codigo">{{data.codigo+"-"+data.nombre}}</option>
        </select>
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Descripción <span class="text-danger fw-bolder">*</span>:</label>
        <textarea style="max-height:4rem;" v-model="txtDescripcion"></textarea>
    </div>
</div>
<h2 class="titulos m-0">Detalle</h2>
<div class="d-flex flex-wrap gap-2 p-1">
    <norma-consulta v-for="(norma, clave) in objNormas" :key="clave" :norma="norma"></norma-consulta>
</div>
<p v-if="strClase === 'L'" class="nota-ayuda">Es una libranza: el empleado debe recibir al menos la mitad de su neto. El cupo es esa mitad menos sus otros descuentos del mes.</p>
<p v-else-if="strClase === 'E' && arrCupos.length > 0" class="nota-ayuda">El valor del embargo lo ordena el juez. Como guía, la norma permite hasta {{ $formatNumber(arrCupos[0].embargo.alimentos) }} por alimentos o deudas con cooperativas, y hasta {{ $formatNumber(arrCupos[0].embargo.demas) }} por otras deudas.</p>
<p v-else-if="selectModoPago === 'CSF' && arrCupos.length > 0 && strClase === ''" class="nota-ayuda nota-ayuda--alerta" role="status">No se revisa el límite: la variable no dice si es una libranza. Complete su clase en Parametrización > Nómina > Variables de descuentos.</p>
<div class="overflow-auto" style="height:40vh">
    <table class="table fw-normal">
        <thead>
            <tr class="text-center">
                <th>No. Cuota</th>
                <th>Mes</th>
                <th style="min-width: 9rem">Valor</th>
                <th style="min-width: 9rem">Tipo de pago</th>
                <th style="min-width: 13rem">Cupo del mes</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrCuotas" :key="index" >
                <td class="text-center">{{data.cuota}}</td>
                <td ><div class="d-flex"><div class="form-control"><input type="month" v-model="data.mes"></div></div></td>
                <td v-if="index < arrCuotas.length-1"><div class="d-flex"><div class="form-control"><input type="text" v-model="data.valor_formateado" @keyup="updateCuotas"></div></div></td>
                <td v-else><div class="d-flex"><div class="form-control"><input type="text" :value="data.valor_formateado" disabled></div></div></td>
                <td>
                    <div class="d-flex">
                        <div class="form-control">
                            <select v-model="data.tipo_pago">
                                <option v-for="(arrData,i) in arrVariablesPago" :value="arrData.codigo" :key="i">{{arrData.codigo+"-"+arrData.nombre}}</option>
                            </select>
                        </div>
                    </div>
                </td>
                <td class="text-right text-nowrap">
                    <template v-if="cupoDe(data)">
                        <span :class="{ 'text-danger fw-bold': noCabe(data) }">{{ $formatNumber(cupoDe(data).disponible) }}</span>
                        <div class="celda-secundaria">Neto {{ $formatNumber(cupoDe(data).neto) }}</div>
                        <div class="celda-secundaria">Otros descuentos {{ $formatNumber(cupoDe(data).otros) }}</div>
                    </template>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<!-- MODALES-->
<div v-show="isModalContrato" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar contratos</h5>
                <button type="button" @click="isModalContrato=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-column">
                    <div class="form-control m-0 mb-3">
                        <input type="search" placeholder="Buscar" v-model="txtSearchContrato" @keyup="search('modal_contrato')" id="labelInputName">
                    </div>
                    <div class="form-control m-0 mb-3">
                        <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosContrato}}</span></label>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrContratosCopy" :key="index" @dblclick="selectItem(data)">
                                <td>{{data.codigo}}</td>
                                <td>{{data.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
