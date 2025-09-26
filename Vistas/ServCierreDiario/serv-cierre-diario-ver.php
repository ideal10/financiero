<?php headerAdmin($data);?>

<div class="d-flex">
    <div class="form-control w-15">
        <label class="form-label m-0" for="">N° cierre:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text" class="text-center" v-model="intConsecutivo" disabled>
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>

    <div class="form-control w-15">
        <label class="form-label m-0" for="">Fecha</label>
        <input type="date" class="text-center" v-model="fecha" disabled>
    </div>

    <div class="form-control w-15">
        <label class="form-label m-0" for="">Día de cierre</label>
        <input type="date" class="text-center" v-model="fechaCierre" disabled>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Observaciones</label>
        <input type="text" v-model="observaciones" disabled>
    </div>
</div>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="">Total en billetes<span class="text-danger fw-bolder">*</span></label>
        <div class="form-number number-primary">
            <span></span>
            <input type="text" class="text-right" v-model="viewFormatNumber(billetes)" disabled>
        </div>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Total en monedas<span class="text-danger fw-bolder">*</span></label>
        <div class="form-number number-primary">
            <span></span>
            <input type="text" class="text-right" v-model="viewFormatNumber(monedas)" disabled>
        </div>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Total en consignaciones<span class="text-danger fw-bolder">*</span></label>
        <div class="form-number number-primary">
            <span></span>
            <input type="text" class="text-right" v-model="viewFormatNumber(consignaciones)" disabled>
        </div>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Total conteo</label>
        <div class="form-number number-primary">
            <span></span>
            <input type="text" class="text-right" v-model="viewFormatNumber(totalConteo)" disabled>
        </div>
    </div>
</div>

<div class="table-responsive">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Tipo de recaudo</th>
                <th>Consecutivo</th>
                <th>Código usuario</th>
                <th>Número factura</th>
                <th>Valor</th>
                <th>Forma de pago</th>
                <th>Número cuenta</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(item,index) in arrRecaudos" :key="index" class="text-center">
                <td>{{ item.tipo_recaudo }}</td>
                <td>{{ item.consecutivo }}</td>
                <td>{{ item.cod_usuario }}</td>
                <td>{{ item.numero_factura }}</td>
                <td>{{ viewFormatNumber(item.valor_pago) }}</td>
                <td>{{ item.medio_pago }}</td>
                <td>{{ item.num_banco }}</td>
            </tr>
        </tbody>
    </table>
</div>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="">Total caja</label>
        <div class="form-number number-primary">
            <span></span>
            <input type="text" class="text-right" v-model="viewFormatNumber(totalCaja)" disabled>
        </div>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Total banco</label>
        <div class="form-number number-primary">
            <span></span>
            <input type="text" class="text-right" v-model="viewFormatNumber(totalBanco)" disabled>
        </div>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Total recaudo</label>
        <div class="form-number number-primary">
            <span></span>
            <input type="text" class="text-right" v-model="viewFormatNumber(totalRecaudo)" disabled>
        </div>
    </div>
</div>

<?php footerAdmin($data);?>