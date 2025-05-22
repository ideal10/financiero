<?php
    headerAdmin($data);
    getModal("modalNominasAprobadas",$data);
    getModal("modalCuentasBancarias",$data);
    getModal("modalTerceros",$data);
?>
<input type="hidden" ref="tipoEgreso" value="2">
<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="d-flex" :class="selectFormaPago != 'caja' ? 'w-50' : 'w-100'">
        <div class="form-control">
            <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="strFecha">
        </div>
        <div class="form-control">
            <label class="form-label">Nómina aprobada <span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" class="bg-warning cursor-pointer text-center"  v-model="objNomina.id" @change="getSearch(1,'nominas',objNomina.id)" @dblclick="isModalNominasAprobadas=true;getSearch(1,'nominas')">
        </div>
        <div class="form-control">
            <label class="form-label">Forma de pago <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectFormaPago">
                <option value="cheque">Cheque</option>
                <option value="transferencia">Transferencia</option>
                <option value="caja">Caja</option>
            </select>
        </div>
    </div>
    <div class="d-flex w-50" v-if="selectFormaPago != 'caja'">
        <div class="form-control w-25">
            <label class="form-label">No. {{ selectFormaPago }}:</label>
            <input type="text" v-model="strTransferencia">
        </div>
        <div class="form-control">
            <label class="form-label">Cuenta <span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="bg-warning cursor-pointer w-25" v-model="objBanco.cuenta_banco" @change="getSearch(1,'bancos',objBanco.cuenta_banco)" @dblclick="isModalCuentasBancarias=true;getSearch(1,'bancos')">
                <input type="text" :value="objBanco.nombre" disabled>
            </div>
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Tercero <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" class="bg-warning cursor-pointer w-25" v-model="objTercero.cedulanit" @change="getSearch(1,'terceros',objTercero.cedulanit)" @dblclick="isModalTercero=true;getSearch(1,'terceros')">
            <input type="text" :value="objTercero.nombre" disabled>
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Concepto <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="objNomina.descripcion">
    </div>
    <div class="form-control w-25">
        <label class="form-label">Total a pagar:</label>
        <input type="text" disabled :value="formatMoney(intValorTotal)" class="text-right">
    </div>
</div>
<div class="table-responsive overflow-auto" style="height:50vh">
    <table class="table fw-normal">
        <thead>
            <tr class="text-center">
                <th>Tipo</th>
                <th>Tipo pago</th>
                <th>CC/NIT Entidad</th>
                <th>Entidad</th>
                <th>CC/NIT</th>
                <th>Nombre</th>
                <th>Valor</th></th>
                <th>
                    <div class="d-flex">
                        <div class="form-control">
                            <div class="d-flex justify-center align-items-center">
                                <label for="labelCheckNameSF" class="form-switch">
                                    <input type="checkbox" id="labelCheckNameSF" v-model="isCheckAll" checked @change="changeAll()">
                                    <span></span>
                                </label>
                            </div>
                        </div>
                    </div>
                </th>
            </tr>
        </thead>
        <tbody>
            <tr :class="[data.type=='total' ? 'bg-secondary' : '']" v-for="(data,index) in objNomina.detalle.liquidacion">
                <td v-if="data.type!='total'">{{data.nombre_tipo}}</td>
                <td v-if="data.type!='total'">{{data.nombre_variable}}</td>
                <td v-if="data.type!='total'">{{data.documento_entidad}}</td>
                <td v-if="data.type!='total'">{{data.nombre_entidad}}</td>
                <td v-if="data.type!='total'">{{data.documento}}</td>
                <td v-if="data.type!='total'">{{data.nombre}}</td>
                <td v-if="data.type!='total'" class="text-right fw-bold">{{formatMoney(data.valor_neto)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold" colspan="6">Total</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total_neto)}}</td>
                <td>
                    <div  v-if="data.type=='total'" class="d-flex align-items-center justify-center ">
                        <label :for="'labelCheckName'+index" class="form-switch">
                            <input type="checkbox" :id="'labelCheckName'+index" @change="changeStatus(index)" :checked="data.selected">
                            <span></span>
                        </label>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>
