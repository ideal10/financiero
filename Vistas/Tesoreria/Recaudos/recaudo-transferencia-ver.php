<?php 
    headerAdmin($data);
?>
<div class="d-flex">
    <div class="w-50 d-flex">
        <div class="form-control w-50">
            <label class="form-label" for="">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text" style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>
        <div class="form-control">
            <label class="form-label">Fecha :</label>
            <input type="date" :value="recibo.id_recaudo != '' ? recibo.fecha : ''" disabled>
        </div>
        <div class="form-control">
            <label class="form-label">No. Liquidacion:</label>
            <div class="d-flex">
                <input type="text" :value="recibo.id_recaudo != '' ? recibo.idcomp : ''" disabled>
                <button type="button" class="btn btn-primary" @click="view(recibo.idcomp,'liquidacion')">Ver</button>
            </div>
        </div>
    </div>
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label">Recaudado en:</label>
            <select v-show="!isSsf" v-model="selectRecaudo" disabled>
                <!-- <option value="caja">Caja</option> -->
                <option value="banco">Banco</option>
            </select>
            <select v-show="isSsf" v-model="selectRecaudo" disabled>
                <option value="ssf">Medio de pago</option>
            </select>
        </div>
        <div class="form-control ">
            <label class="form-label">Total :</label>
            <input type="text" :value="recibo.valortotal ? $formatNumber(recibo.valortotal) : ''" disabled class="text-right">
        </div>
        <div class="form-control">
            <label class="form-label">Estado:</label>
            <div>
                <span class="badge" :class="recibo.estado == 'S' ? 'badge-success' : 'badge-danger'">{{recibo.estado == 'S' ? 'Activo' : 'anulado'}}</span>
            </div>
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="d-flex w-50">
        <div class="form-control" v-if="selectRecaudo=='banco'">
            <label class="form-label">Cuenta:</label>
            <div class="d-flex">
                <input type="text" class="w-25" :value="recibo.banco.cuenta_banco" disabled>
                <input type="text" :value="recibo.banco.nombre" disabled>
            </div>
        </div>
        <div class="form-control" v-if="selectRecaudo=='ssf'">
            <label class="form-label">Cuenta:</label>
            <div class="d-flex">
                <input type="text" class="w-25" :value="recibo.cuenta.cuenta_banco" disabled>
                <input type="text" :value="recibo.cuenta.nombre" disabled>
            </div>
        </div>
    </div>
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label">Contribuyente:</label>
            <div class="d-flex">
                <input type="text" class="w-25" :value="recibo.tercero" disabled>
                <input type="text" :value="recibo.nombre" disabled>
            </div>
        </div>
    </div>
</div>
<div class="form-control">
    <label class="form-label">Concepto:</label>
    <textarea rows="3" :value="recibo.concepto" disabled></textarea>
</div>
<!--TABS-->
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Detalle</div>
    <div class="nav-item" v-if="recibo.pres.length > 0" @click="showTab(2)">Afectación presupuestal</div>
</div>

<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
        <div class="table-responsive" style="height:30vh">
            <table class="table table-hover">
                <thead class="text-center">
                    <tr>
                        <th>Ingreso</th>
                        <th>Centro de costo</th>
                        <th>Fuente</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody class="fw-normal ">
                    <tr v-for="(data,index) in recibo.det" :key="index">
                        <td>{{data.codigo_ingreso+"-"+data.nombre_ingreso}}</td>
                        <td>{{data.codigo_seccion+"-"+data.nombre_seccion}}</td>
                        <td>{{data.codigo_fuente+"-"+data.nombre_fuente}}</td>
                        <td class="text-right">{{$formatNumber(data.valor)}}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="fw-bold text-right">Total</td>
                        <td class="text-right">{{recibo.valortotal ? $formatNumber(recibo.valortotal) : ''}}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <div class="nav-content">
        <div class="table-responsive" style="height:30vh">
            <table class="table">
                <thead class="text-center">
                    <tr>
                        <th>Cuenta</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody class="fw-normal ">
                    <tr v-for="(data,index) in recibo.pres" :key="index">
                        <td>{{data.cuenta+"-"+data.nombre}}</td>
                        <td class="text-right">{{$formatNumber(data.valor)}}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td class="fw-bold text-right">Total</td>
                        <td class="text-right">{{$formatNumber(recibo.valortotal)}}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<?php footerAdmin($data)?>