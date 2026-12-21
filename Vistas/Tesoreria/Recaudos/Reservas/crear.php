<?php headerAdmin($data); ?>
<div class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
    <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
</div>
<div v-show="!isCabeceraOculta">
    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label">Consecutivo:</label>
            <input type="text" class="text-center" :value="intConsecutivo" title="El número se asigna al guardar" disabled>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" class="text-center" v-model="strFecha">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Vigencia<span class="text-danger fw-bolder">*</span>:</label>
            <select class="text-center" v-model="strVigencia" @change="cambiarVigencia()">
                <option value="" disabled>Seleccione</option>
                <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
            </select>
        </div>
        <div class="form-control">
            <label class="form-label">Acuerdo<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="strAcuerdo" @change="getIngresos()">
                <option value="" disabled>{{ arrAcuerdos.length ? 'Seleccione el acuerdo' : 'No hay acuerdos con adición en la vigencia' }}</option>
                <option v-for="acuerdo in arrAcuerdos" :key="acuerdo.id" :value="String(acuerdo.id)">{{ acuerdo.id }} - {{ acuerdo.number }} - {{ acuerdo.name }}</option>
            </select>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Concepto<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" v-model="strConcepto" maxlength="200" placeholder="Descripción del recaudo de reservas">
        </div>
    </div>
</div>
<?php require __DIR__.'/_borde.php'; ?>
<h2 class="titulos m-0 mt-2">Ingresos adicionados por el acuerdo<span v-if="arrIngresos.length">: {{ arrIngresos.length }} {{ arrIngresos.length == 1 ? 'línea' : 'líneas' }}</span></h2>
<div class="table-responsive">
    <table class="table fw-normal">
        <thead>
            <tr class="text-center">
                <th>Rubro</th>
                <th>Fuente</th>
                <th class="text-nowrap" style="width: 1%;">Vigencia del gasto</th>
                <th class="text-nowrap" style="width: 1%;">Medio de pago</th>
                <th class="text-nowrap" style="width: 1%;">Valor adicionado</th>
                <th class="text-nowrap" style="width: 15%;">Valor reserva</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="ingreso in arrIngresos" :key="ingreso.id">
                <td class="text-nowrap">{{ ingreso.account }}</td>
                <td class="text-nowrap">{{ ingreso.source }}</td>
                <td class="text-center">{{ ingreso.expense_validity }}</td>
                <td class="text-center">{{ ingreso.payment_method }}</td>
                <td class="text-right text-nowrap">${{ $formatNumber(ingreso.value) }}</td>
                <td>
                    <div class="form-control p-0">
                        <input type="text" class="text-right" inputmode="decimal" autocomplete="off" :value="pesos(ingreso.typed)" @input="escribirPesos($event, ingreso)" :class="{ 'text-danger fw-bold': fueraDeRango(ingreso.typed, ingreso.value) }" :title="'Entre $0.00 y $' + $formatNumber(ingreso.value)">
                    </div>
                </td>
            </tr>
            <tr v-if="isLoading && !arrIngresos.length">
                <td colspan="6" class="text-center">Cargando…</td>
            </tr>
            <tr v-else-if="!arrIngresos.length">
                <td colspan="6" class="text-center">{{ strAcuerdo ? 'El acuerdo no tiene adiciones de ingresos en la vigencia ' + strVigencia + '.' : 'Seleccione la vigencia y el acuerdo.' }}</td>
            </tr>
        </tbody>
        <tfoot class="position-sticky" style="bottom: 0; z-index: 2;">
            <tr class="fw-bold bg-gray">
                <td colspan="4" class="text-right">Total:</td>
                <td class="text-right text-nowrap">${{ $formatNumber(totalAdicionado) }}</td>
                <td class="text-right text-nowrap">${{ $formatNumber(total) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
<?php footerAdmin($data); ?>
