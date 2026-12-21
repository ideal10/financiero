<?php headerAdmin($data); ?>
    <h2 class="titulos m-0">Superávit</h2>
    <div class="d-flex justify-end align-items-center barra-estado" style="padding: 0 8px;">
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="strFecha">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Vigencia<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="strVigencia" @change="limpiarIngresos()">
                <option value="" disabled>Seleccione</option>
                <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
            </select>
        </div>
        <div class="form-control w-55">
            <label class="form-label">Acuerdo<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="strAcuerdo" @change="cambiarAcuerdo()">
                <option value="" disabled>Seleccione el acuerdo</option>
                <option v-for="acuerdo in arrAcuerdos" :key="acuerdo.id" :value="String(acuerdo.id)">{{ acuerdo.id }} - {{ acuerdo.number }} - {{ acuerdo.name }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Valor total:</label>
            <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(total)" disabled>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Concepto<span class="text-danger fw-bolder">*</span>:</label>
            <textarea class="form-textarea" rows="2" v-model="strConcepto" maxlength="200"></textarea>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Ingresos adicionados por el acuerdo</h2>
    <div class="table-responsive">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Rubro</th>
                    <th>Fuente</th>
                    <th class="text-nowrap">Vigencia del gasto</th>
                    <th>Clasificador</th>
                    <th class="text-nowrap">Valor adicionado</th>
                    <th class="text-nowrap" style="width: 18%;">Valor superávit</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="ingreso in arrIngresos" :key="ingreso.id">
                    <td>{{ ingreso.account }}</td>
                    <td>{{ ingreso.source }}</td>
                    <td class="text-center">{{ ingreso.expense_validity }}</td>
                    <td>{{ ingreso.classifier }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(ingreso.value) }}</td>
                    <td>
                        <div class="form-control p-0">
                            <input type="text" class="text-right" inputmode="decimal" autocomplete="off" :value="pesos(ingreso.typed)" @input="escribirPesos($event, ingreso)" :class="{ 'text-danger fw-bold': fueraDeRango(ingreso.typed, ingreso.value) }" :title="'Entre $0.00 y $' + $formatNumber(ingreso.value)">
                        </div>
                    </td>
                </tr>
                <tr v-if="!arrIngresos.length">
                    <td colspan="6" class="text-center">{{ strAcuerdo && strVigencia ? strSinIngresos : 'Seleccione la vigencia y el acuerdo.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
