<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label" for="">Aprueba nómina:</label>
            <div class="d-flex">
                <input type="text"  class="colordobleclik w-25" @dblclick="isModal=true" @change="search('documento')" v-model="objTercero.documento">
                <input type="text" v-model="objTercero.nombre" disabled readonly >
            </div>
        </div>
    </div>
</div>
<div>
    <h2 class="titulos m-0">Parafiscales y otros</h2>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Caja de Compensacion Familiar:</label>
                <select id="labelSelectName2" v-model="selectCaja">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrParafiscales" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">ICBF:</label>
                <select id="labelSelectName2" v-model="selectIcbf">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrParafiscales" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">SENA:</label>
                <select id="labelSelectName2" v-model="selectSena">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrParafiscales" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
        </div>
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Institutos Tecnicos:</label>
                <select id="labelSelectName2" v-model="selectInstituto">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrParafiscales" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">ESAP:</label>
                <select id="labelSelectName2" v-model="selectEsap">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrParafiscales" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">ARL:</label>
                <select id="labelSelectName2" v-model="selectArl">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrParafiscales" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Salud Empleador:</label>
                <select id="labelSelectName2" v-model="selectSaludEmpleador">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrParafiscales" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Salud Empleado:</label>
                <select id="labelSelectName2" v-model="selectSaludEmpleado">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrParafiscales" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Pension Empleador:</label>
                <select id="labelSelectName2" v-model="selectPensionEmpleador">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrParafiscales" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
        </div>
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Pension Empleado:</label>
                <select id="labelSelectName2" v-model="selectPensionEmpleado">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrParafiscales" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Provision Cesantias:</label>
                <select id="labelSelectName2" v-model="selectCesantias">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrParafiscales" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Intereses Cesantias:</label>
                <select id="labelSelectName2" v-model="selectInteresesCesantias">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrParafiscales" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="w-50">
        <h2 class="titulos m-0">Pagos</h2>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Sueldo Personal de Nomina:</label>
                <select id="labelSelectName2" v-model="selectSueldo">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrPago" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Subsidio Alimentación:</label>
                <select id="labelSelectName2" v-model="selectAlimentacion">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrPago" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Auxilio Transporte:</label>
                <select id="labelSelectName2" v-model="selectTransporte">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrPago" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Aprendiz SENA:</label>
                <select id="labelSelectName2" v-model="selectAprendiz">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrPago" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
        </div>
    </div>
    <div class="w-50">
        <h2 class="titulos m-0">Otros parámetros</h2>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Horas mensuales:</label>
                <select id="labelSelectName2" v-model="selectHoras">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrHoras" :key="index" :value="data.codigo">{{data.valor}}</option>
                </select>
            </div>
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="w-50">
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Retroactivo Salarios:</label>
                <select id="labelSelectName2" v-model="selectSueldoRetro">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrPago" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Retroactivo Sub. Alimentación:</label>
                <select id="labelSelectName2" v-model="selectAlimentacionRetro">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrPago" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Retroactivo Auxilio Transporte:</label>
                <select id="labelSelectName2" v-model="selectTransporteRetro">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrPago" :key="index" :value="data.codigo">{{data.codigo}}-{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="labelSelectName2">Retención Salarios:</label>
                <select id="labelSelectName2" v-model="selectRetencion">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrRetenciones" :key="index" :value="data.id">{{data.codigo}} - {{data.nombre}}</option>
                </select>
            </div>
        </div>
    </div>
</div>
<!-- MODALES -->
<div v-show="isModal" class="modal">
    <div class="modal-dialog modal-lg" >
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar terceros</h5>
                <button type="button" @click="isModal=false;" class="btn btn-close"><div></div><div></div></button>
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
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Nombre</th>
                                <th>Documento</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrTercerosCopy" @dblclick="selectItem(data)" :key="index">
                                <td>{{index+1}}</td>
                                <td>{{data.nombre}}</td>
                                <td>{{data.documento}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>

