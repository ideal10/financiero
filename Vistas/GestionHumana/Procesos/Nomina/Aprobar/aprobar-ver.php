<?php headerAdmin($data);?>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label" for="">Código:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control w-25">
        <label class="form-label">Estado:</label>
        <span :class="[objLiquidacion.estado == 'S' && objLiquidacion.comprobante == 0  ? 'badge-success' :  objLiquidacion.comprobante != 0 ? 'badge-primary' : 'badge-danger']"class="badge">{{ objLiquidacion.estado == 'S' && objLiquidacion.comprobante == 0 ? 'Activo' :  objLiquidacion.comprobante!= 0 ? 'Pagado' :  objLiquidacion.estado == 'R' ? 'Reversado' : 'Anulado'}}</span>
    </div>
    <div class="form-control w-25">
        <label class="form-label">Fecha:</label>
        <input type="date" disabled :value="txtFecha">
    </div>
    <div class="form-control w-25">
        <label class="form-label">Liquidacion:</label>
        <input type="text"  :value="objLiquidacion.nomina" disabled >
    </div>
    <div class="form-control">
        <label class="form-label">Tercero:</label>
        <div class="d-flex">
            <input type="text" class="w-25" :value="objTercero.codigo" disabled>
            <input type="text" :value="objTercero.nombre" disabled>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label">Neto a pagar:</label>
        <input type="text"  :value="formatMoney(objLiquidacion.neto_pago)" disabled >
    </div>
</div>
<div class="d-flex">
    <norma-consulta v-for="(norma, clave) in objNormas" :key="clave" :etiqueta="'Norma: ' + norma.titulo" :norma="norma"></norma-consulta>
</div>
<div class="form-control">
    <label class="form-label">Descripción:</label>
    <input type="text" :value="objLiquidacion.descripcion" disabled>
</div>
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Afectación contable</div>
    <div class="nav-item" @click="showTab(2)">Afectación presupuestal</div>
</div>
<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Cuenta</th>
                    <th>Nombre</th>
                    <th>Débito</th>
                    <th>Crédito</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in objLiquidacion.contabilidad" :key="index">
                    <td>{{data.cuenta}}</td>
                    <td>{{data.nombre}}</td>
                    <td class="text-right">{{formatMoney(data.debito)}}</td>
                    <td class="text-right">{{formatMoney(data.credito)}}</td>
                </tr>
                <tr class="text-right fw-bold">
                    <td colspan="2">Totales:</td>
                    <td>{{formatMoney(objLiquidacion.total_debito)}}</td>
                    <td>{{formatMoney(objLiquidacion.total_credito)}}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="nav-content">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Rubro Presupuestal</th>
                    <th>Descripción</th>
                    <th>CDP</th>
                    <th>RP</th>
                    <th>Valor</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in objLiquidacion.presupuesto" :key="index">
                    <td>{{data.rubro}}</td>
                    <td>{{data.nombre}}</td>
                    <td class="text-center">{{objLiquidacion.cdp}}</td>
                    <td class="text-center">{{objLiquidacion.rp}}</td>
                    <td class="text-right">{{formatMoney(data.valor)}}</td>
                </tr>
                <tr class="text-right fw-bold">
                    <td colspan="4">Total:</td>
                    <td>{{formatMoney(objLiquidacion.total_ptto)}}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data); ?>
