<?php 
    headerAdmin($data);
    getModal("modalCuentasBancarias",$data);
?>
<input type="hidden" value = "<?=$data['tipo_recaudo']?>" ref="tipoRecaudo">
<input type="hidden" value = "<?=$data['contabilidad']?>" ref="contabilidad">
<div class="d-flex align-items-center barra-estado">
    <p class="m-0 ms-2" style="flex: 1 1 auto;">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
    <estado-formulario modo="edicion" :cambios="hayCambios" v-if="objForm.estado == 'S'"></estado-formulario>
</div>
<div class="d-flex">
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label" for="">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text" style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="objForm.fecha">
        </div>
        <div class="form-control">
            <label class="form-label">No. Liquidacion <span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" :value="objForm.liquidacion.codigo" disabled>
                <app-button class="btn btn-primary" @click="view(objForm.liquidacion.codigo,'liquidacion_transferencia')">Ver</app-button>
            </div>
        </div>
        <div class="form-control">
            <label class="form-label">Recaudado en <span class="text-danger fw-bolder">*</span>:</label>
            <select v-if="objForm.liquidacion.medio_pago == 1" v-model="objForm.forma">
                <option value="banco">Banco</option>
                <option value="caja" v-if="tipoRecaudo=='ingresos'">Caja</option>
            </select>
            <select v-else v-model="objForm.forma">
                <option value="banco">Medio de pago</option>
            </select>
        </div>
        
    </div>
    <div class="d-flex w-50" >
        <div class="form-control" v-if="objForm.forma=='banco'">
            <label class="form-label">Cuenta <span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="bg-warning cursor-pointer w-25" v-if="objForm.liquidacion.medio_pago == 1" v-model="objForm.banco.cuenta_banco" readonly  @dblclick="isModalCuentasBancarias=true;getSearch(1,'bancos')">
                <input type="text" class="bg-warning cursor-pointer w-25" v-else v-model="objForm.banco.cuenta_banco" readonly  @dblclick="isModalCuentasBancarias=true;getSearch(1,'medios_pago')">
                <input type="text" :value="objForm.banco.nombre" disabled>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.cuenta" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control" v-if="objForm.forma=='caja'">
            <label class="form-label">Caja <span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="w-25" :value="objForm.caja.cuenta" disabled>
                <input type="text" :value="objForm.caja.nombre" disabled>
            </div>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.caja" :key="index">{{data}}</li></ul>
        <div class="form-control w-25">
            <label class="form-label">Estado:</label>
            <div>
                <span class="badge" :class="objForm.estado == 'S' ? 'badge-success' : 'badge-danger'">{{objForm.estado == 'S' ? 'Activo' : 'Anulado'}}</span>
            </div>
        </div>
    </div>
</div>

<div class="d-flex">
    <div class="d-flex w-50">
        <div class="form-control ">
            <label class="form-label">Total :</label>
            <input type="text" :value="objForm.liquidacion.valortotal ? $formatNumber(objForm.liquidacion.valortotal) : ''" disabled>
        </div>
    </div>
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label">Contribuyente:</label>
            <div class="d-flex">
                <input type="text" class="w-25" :value="objForm.liquidacion.tercero" disabled>
                <input type="text" :value="objForm.liquidacion.nombre" disabled>
            </div>
        </div>
    </div>
</div>

<div class="form-control">
    <label class="form-label">Concepto <span class="text-danger fw-bolder">*</span>:</label>
    <textarea rows="3" :value="objForm.liquidacion.concepto" disabled></textarea>
</div>

 <!--TABS-->
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Detalle</div>
    <div class="nav-item" v-if="objForm.liquidacion.presupuesto.length > 0" @click="showTab(2)">Afectación presupuestal</div>
</div>
<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
        <div class="overflow-auto">
            <table class="table">
                <thead class="text-center">
                    <tr>
                        <th>Ingreso</th>
                        <th>Sección presupuestal</th>
                        <th>Fuente</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody class="fw-normal ">
                    <tr v-for="(data,index) in objForm.liquidacion.detalle" :key="index">
                        <td>{{data.codigo_ingreso+"-"+data.nombre_ingreso}}</td>
                        <td>{{data.codigo_cc+"-"+data.nombre_centro}}</td>
                        <td>{{data.codigo_fuente+"-"+data.nombre_fuente}}</td>
                        <td class="text-right">{{$formatNumber(data.valor)}}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="fw-bold text-right">Total</td>
                        <td class="text-right">{{objForm.liquidacion.valortotal ? $formatNumber(objForm.liquidacion.valortotal) : ''}}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <div class="nav-content">
        <div class="overflow-auto">
            <table class="table">
                <thead class="text-center">
                    <tr>
                        <th>Cuenta</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody class="fw-normal ">
                    <tr v-for="(data,index) in objForm.liquidacion.presupuesto" :key="index">
                        <td>{{data.cuenta+"-"+data.nombre}}</td>
                        <td class="text-right">{{$formatNumber(data.valor)}}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td class="fw-bold text-right">Total</td>
                        <td class="text-right">{{objForm.liquidacion.valortotal ? $formatNumber(objForm.liquidacion.valortotal) : ''}}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?php footerAdmin($data)?>