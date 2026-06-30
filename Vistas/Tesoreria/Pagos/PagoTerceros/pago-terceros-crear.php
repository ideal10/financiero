<?php 
    headerAdmin($data); 
    getModal("modalCuentasBancarias",$data);
    getModal("modalTerceros",$data);
?>
<div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label " for="">Fecha:</label>
                <input type="date" v-model="objForm.fecha" >
            </div>
            <div class="form-control">
                <label class="form-label" for="">Mes:</label>
                <select v-model="objForm.mes">
                    <option :value="data.id" v-for="(data,index) in arrMeses" :key="index">{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Forma de pago:</label>
                <select v-model="objForm.forma">
                    <option value="caja">Caja</option>
                    <option value="transferencia">Transferencia</option>
                    <option value="cheque">Cheque</option>
                </select>
            </div>
        </div>
        <div class="d-flex w-50">
            <div class="form-control" v-if="objForm.forma != 'caja'">
                <label class="form-label">Cuenta <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="bg-warning cursor-pointer w-25" v-model="objForm.banco.cuenta_banco"  @dblclick="isModalCuentasBancarias=true;getSearch(1,'bancos')">
                    <input type="text" :value="objForm.banco.nombre" disabled>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label">Tercero <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="bg-warning cursor-pointer w-25" v-model="objForm.tercero.cedulanit" @dblclick="isModalTercero=true;getSearch(1,'terceros')">
                    <input type="text" :value="objForm.tercero.nombre" disabled>
                </div>
            </div>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label " for="">Concepto:</label>
        <input type="text" v-model="objForm.concepto" >
    </div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label m-0" for="">Destino económico:</label>
                <select v-model="selectDestino">
                    <option value="">Otros</option>
                    <option value="N">Nacional</option>
                    <option value="D">Departamental</option>
                    <option value="M">Municipal</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label m-0" for="">Tipo de retención:</label>
                <select v-model="selectTipo">
                    <option value="T">Todos</option>
                    <option value="R">Retenciones</option>
                    <option value="I">Ingresos</option>
                </select>
            </div>
        </div>
        <div class="w-50">
            <div class="form-control">
                <label class="form-label m-0" for="">Ingresos/Retenciones:</label>
                <div class="d-flex">
                    <select v-model="selectRetenciones">
                        <option value="">Todos</option>
                        <option v-for="(data,index) in filterRetenciones" :key="index" :value="data.sigla+'-'+data.codigo">{{data.sigla+"-"+data.codigo+"-"+data.nombre}}</option>
                    </select>
                    <app-button color="primary" @click="addItem()">Agregar</app-button>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="table-responsive" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Tipo</th>
                <th>Retención/Ingreso</th>
                <th>Cuenta contable</th>
                <th>Valor</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in objForm.retenciones" :key="index">
                <td>{{data.sigla+"-"+data.codigo}}</td>
                <td>{{data.nombre}}</td>
                <td></td>
                <td></td>
                <td>
                    <div class="d-flex justify-center">
                        <app-button btn="eliminar" @click="delItem(data.codigo)"></app-button>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>
