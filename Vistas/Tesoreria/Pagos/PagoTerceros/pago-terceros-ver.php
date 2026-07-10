<?php 
    headerAdmin($data); 
?>
<div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label" for="">Código:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                    <input type="text"  style="text-align:center;" v-model="objForm.consecutivo" @change="nextItem()">
                    <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label " for="">Fecha:</label>
                <input type="date" :value="objForm.fecha" disabled>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
            </div>
        </div>
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label" for="">Mes:</label>
                <select :value="objForm.mes" disabled>
                    <option :value="data.id" v-for="(data,index) in arrMeses" :key="index">{{data.nombre}}</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.mes" :key="index">{{data}}</li></ul>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Vigencia:</label>
                <select :value="objForm.vigencia" disabled>
                    <option :value="data" v-for="(data,index) in arrVigencias" :key="index">{{data}}</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.vigencia" :key="index">{{data}}</li></ul>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Estado:</label>
                <span :class="[objForm.estado == 'S' ? 'badge-success' : 'badge-danger']"class="badge">{{ objForm.estado == 'S' ? 'Activo' : 'Anulado'}}</span>
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control" v-if="objForm.forma != 'caja'">
                <label class="form-label">Cuenta:</label>
                <div class="d-flex">
                    <input type="text" class="w-25" :value="objForm.banco.cuenta_banco" disabled>
                    <input type="text" :value="objForm.banco.nombre" disabled>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.cuenta_banco" :key="index">{{data}}</li></ul>
            </div>
        </div>
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label">Tercero:</label>
                <div class="d-flex">
                    <input type="text" class="w-25" :value="objForm.tercero.cedulanit" disabled>
                    <input type="text" :value="objForm.tercero.nombre" disabled>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tercero" :key="index">{{data}}</li></ul>
            </div>
            <div class="form-control w-25">
                <label class="form-label " for="">Total a pagar:</label>
                <input class="text-right" type="text" :value="$formatNumber(totalPago)" disabled>
            </div>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label " for="">Concepto:</label>
        <input type="text":value="objForm.concepto" disabled>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.concepto" :key="index">{{data}}</li></ul>
    </div>
</div>
<div class="table-responsive" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Consecutivo</th>
                <th>Tipo</th>
                <th>Destino</th>
                <th>Retención/Ingreso</th>
                <th>Cuenta contable</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tbody>
            <template v-for="(data,i) in objForm.retenciones" :key="i" v-if="objForm.retenciones.length > 0">
                <tr v-for="(det,j) in data.detalle" :key="j">
                    <td>{{det.consecutivo}}</td>
                    <td>{{det.tipo+"-"+det.movimiento}}</td>
                    <td>{{det.destino == "" ? "Otros" : det.destino == "N" ? "Nacional" : det.destino == "D" ? "Departamental" : "Municipal"}}</td>
                    <td>{{det.nombre}}</td>
                    <td>{{det.cuenta}}</td>
                    <td class="text-right">{{$formatNumber(det.valor)}}</td>
                </tr>
            </template>
            <tr class="text-right fw-bold">
                <td colspan="5">Total</td>
                <td>{{$formatNumber(totalPago)}}</td>
            </tr>
        </tbody>
    </table>
</div>

<?php footerAdmin($data); ?>
