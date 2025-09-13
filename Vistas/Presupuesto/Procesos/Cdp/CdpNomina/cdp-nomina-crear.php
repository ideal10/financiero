<?php headerAdmin($data);?>
<div class="d-flex w-100">
    <div class="form-control w-25" >
        <label class="form-label" for="">Tipo de movimiento:</label>
        <select v-model="tipoMovimiento">
            <option v-for="(data,index) in tiposDeMovimiento" :value="data.id" v-on:change="seleccionarFormulario()">
            {{ data.codigo }} - {{ data.descripcion}}</option>
        </select>
    </div>
    <div class="form-control">
        <p class="m-2" style="text-align: right;">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
    </div>
</div>
<div class="d-flex w-100">
    <div class="form-control w-15">
        <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
        <input type="date" v-model="fecha" class="text-center">
    </div>
    <div class="form-control w-15">
        <label class="form-label">Vigencia<span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="vigencia" class="text-center" disabled readonly>
    </div>
    <div class="form-control w-15">
        <label class="form-label">Solicitud<span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="objSolicitud.codigo" class="colordobleclik" @dblclick="modalSolicitud=true" readonly>
    </div>
    <div class="form-control w-15">
        <label class="form-label">Nomina<span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="objSolicitud.nomina" class="text-center" disabled readonly>
    </div>
    <div class="form-control">
        <label class="form-label">Solicitante<span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="solicitante">
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="">Objeto:</label>
        <textarea class="resize-vertical" rows="3" v-model="objeto" style="max-height:100px"></textarea>
    </div>
</div>
<div class="overflow-auto max-vh-50 overflow-x-hidden p-2" >
    <div class="col-12">
        <table class="table table-hover fw-normal">
            <thead>
            <tr>
                <th class="text-center">Tipo de gasto</th>
                <th class="text-center">Sec. Presupuestal</th>
                
                <th class="text-center">Proyecto</th>
                <th class="text-center">Program&aacute;tico</th>
                <th class="text-center">Cuenta</th>
                <th class="text-center">Fuente</th>
                <th class="text-center">Valor</th>
                <th class="text-center">Saldo</th>
            </tr>
            </thead>
            <tbody>
                <tr v-for="(data, index) in arrDataCopy" :key="index" :style="parseFloat(data.valor) > parseFloat(data.saldo) ? 'background-color: #e6b33d; border-left: 4px solid #ffc107;' : ''" @dblclick="desplegarFuncionarios(data.proyecto, data.programatico, data.cuentaPresu, data.fuente, data.seccionPresu, data.centroCosto, data.nombreSeccionP, data.nombreProyecto)">
                <!-- <tr v-for="(data, index) in arrDataCopy" :key="index" @dblclick="desplegarFuncionarios(data.proyecto, data.programatico, data.cuentaPresu, data.fuente, data.seccionPresu, data.centroCosto, data.nombreSeccionP, data.nombreProyecto)"> -->
                    <td class="text-center">{{data.cuentaPresu.substring(0, 3)}} - {{data.tipoPago}}</td>
                    <td class="text-center">{{data.seccionPresu}} - {{data.nombreSeccionP}}</td>
                    <td class="text-left">
                        <span v-if="data.proyecto">{{ data.proyecto }} - {{ data.nombreProyecto }}</span>
                        <span v-else>Presupuesto por Funcionamiento</span>
                    </td>
                    <td class="text-left">
                        <span v-if="data.programatico">{{data.programatico}} - {{data.nombreProgramatico}}</span>
                        <span v-else>N/T</span>
                    </td>

                    <td class="text-left">{{data.cuentaPresu}} - {{data.NombreCuentaP}}</td>
                    <td><input type="text" v-model="valorFuentes[data.id]" class="colordobleclik" @click="optenerFuentes(data.tipoGasto, data.proyecto, data.programatico, data.cuentaPresu, data.fuente, data.seccionPresu)" readonly></td>
                    <td class="text-right">{{formatonumero(data.valor)}}</td>
                    <td class="text-right">{{formatonumero(data.saldo)}}</td>
                </tr>
                <tr>
                    <td colspan="6" class="text-right fw-bold"> Total:</td>
                    <td class="text-right fw-bold">{{formatonumero(sumaTotal)}}</td>
                    <td class="text-right fw-bold">{{formatonumero(sumaSaldo)}}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<!-- MODALES -->
<div v-show="modalSolicitud" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Solicitudes de CDP</h5>
                <button type="button" @click="modalSolicitud=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th class="text-center">Código</th>
                                <th class="text-center">Fecha</th>
                                <th style="width: 50%;">Descripción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(vSolic,index) in solicitudes" :key="index" @click="selectItem('vSolic', vSolic)">
                                <td class="text-center">{{vSolic.solicitud}}</td>
                                <td class="text-center">{{vSolic.fecha}}</td>
                                <td>{{vSolic.descripcion}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<div v-show="modalFuncionarios" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Funcionarios</h5>
                <label for="">
                    <strong>Sec. Presupuestal: </strong>{{seccionP_titulo}}&nbsp;&nbsp;
                    <strong>Proyecto: </strong>{{proyecto_titulo}}
                </label>
                <button type="button" @click="modalFuncionarios=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-column">
                    <div class="form-control m-0 mb-3">
                        <input type="search" placeholder="Buscar" v-model="txtBuscar" @keyup="search()" id="labelInputName">
                    </div>
                    <div class="form-control m-0 mb-3">
                        <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultados}}</span></label>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th class="text-center">Tipo de gasto</th>
                                <th class="text-center">Funcionario</th>
                                <th class="text-center">Program&aacute;tico</th>
                                <th class="text-center">Cuenta</th>
                                <th class="text-center">Fuente</th>
                                <th class="text-center">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(vFuncionario,index) in arrAuxDataFuncionarios" :key="index" @dblclick="desplegarDivFuncionario(vFuncionario.idAux)">
                                <td class="text-center">{{vFuncionario.cuentaPresu.substring(0, 3)}} - {{vFuncionario.tipoPago}}</td>
                                <td class="text-left">{{vFuncionario.nomFuncionario}}</td>
                                <td class="text-center">{{vFuncionario.programatico}}</td>
                                <td class="text-center">{{vFuncionario.cuentaPresu}}</td>
                                <td><input type="text" v-model="valorFuentesG[vFuncionario.id]" class="colordobleclik" @dblclick="optenerFuentes(vFuncionario.tipoGasto, vFuncionario.proyecto, vFuncionario.programatico, vFuncionario.cuentaPresu, vFuncionario.fuente, vFuncionario.seccionPresu, vFuncionario.id)" readonly></td>
                                <td class="text-center">{{vFuncionario.valor}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<div v-show="modalDivFuncionario" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Dividir Funcionario</h5>
                <label for="">
                    <strong>Sec. Presupuestal: </strong>{{seccionP_titulo}}&nbsp;&nbsp;
                    <strong>Proyecto: </strong>{{proyecto_titulo}}
                </label>
                <button type="button" @click="modalDivFuncionario=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="form-control w-50">
                    <div class="d-flex ">
                        <button type="button" class="btn btn-primary" @click="addItem('prev')">Adicionar</button>&nbsp;&nbsp;
                        <button type="button" class="btn btn-primary" @click="delItem('prev')">Retirar</button>
                        
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th class="text-center">Tipo de gasto</th>
                                <th class="text-center">Funcionario</th>
                                <th class="text-center">Program&aacute;tico</th>
                                <th class="text-center">Cuenta</th>
                                <th class="text-center">Fuente</th>
                                <th class="text-center">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(vDivFuncionario,index) in arrDataDivFuncionario" :key="index">
                                <td class="text-center">{{vDivFuncionario.cuentaPresu.substring(0, 3)}} - {{vDivFuncionario.tipoPago}}</td>
                                <td class="text-left">{{vDivFuncionario.nomFuncionario}}</td>
                                <td class="text-center">{{vDivFuncionario.programatico}}</td>
                                <td class="text-center">{{vDivFuncionario.cuentaPresu}}</td>
                                <td><input type="text" v-model="valorFuentesG[vDivFuncionario.id]" class="colordobleclik" @dblclick="optenerFuentes(vDivFuncionario.tipoGasto, vDivFuncionario.proyecto, vDivFuncionario.programatico, vDivFuncionario.cuentaPresu, vDivFuncionario.fuente, vDivFuncionario.seccionPresu, vDivFuncionario.id)" readonly></td>
                                <td class="text-center">{{vDivFuncionario.valor}}</td>

                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<div v-show="modalFuentes" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Fuentes</h5>
                <button type="button" @click="modalFuentes=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th class="text-center">item</th>
                                <th class="text-center">fuente</th>
                                <th style="width: 50%;">origen</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(vFuente,index) in dataFuente" :key="index" @click="selectItem('vFuente', vFuente)">
                            <td class="text-center">{{index+1}}</td>
                                <td class="text-center">{{vFuente.codigo_fuente}}</td>
                                <td>{{vFuente.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>

