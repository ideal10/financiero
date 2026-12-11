        <div class="d-flex flex-wrap">
            <div class="form-control w-50">
                <label class="form-label">Retención y descuento:</label>
                <select v-model="objRetencion.id" @change="elegirRetencion()">
                    <option value="">Seleccione ...</option>
                    <option v-for="retencion in arrRetencionesDisponibles" :key="retencion.id" :value="retencion.id">{{ retencion.code }} - {{ retencion.name }}</option>
                </select>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Porcentaje:</label>
                <input type="text" class="text-right" v-model="objRetencion.porcentaje">
            </div>
            <div class="form-control w-15">
                <label class="form-label">Valor:</label>
                <input type="text" class="text-right" v-model="objRetencion.valor" inputmode="decimal" @input="objRetencion.valor = soloDecimal(objRetencion.valor)" @keyup.enter="agregarRetencion()">
            </div>
            <div class="form-control justify-end" style="width: auto;">
                <button type="button" class="btn btn-primary" @click="agregarRetencion()">Agregar</button>
            </div>
        </div>
        <h2 class="titulos m-0 mt-2">Retenciones<span v-if="arrRetenciones.length">: {{ arrRetenciones.length }}</span></h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Retención</th>
                        <th class="text-nowrap" style="width: 1%;">Porcentaje</th>
                        <th class="text-nowrap" style="width: 1%;">Valor</th>
                        <th style="width: 1%;"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(retencion, index) in arrRetenciones" :key="index">
                        <td>{{ retencion.name }}</td>
                        <td class="text-right text-nowrap">{{ retencion.percentage }}<span v-if="retencion.percentage !== '' && retencion.percentage !== null">%</span></td>
                        <td class="text-right text-nowrap">${{ $formatNumber(retencion.value) }}</td>
                        <td class="text-center"><button type="button" class="btn btn-sm btn-danger" title="Quitar la retención" @click="eliminarRetencion(index)">Eliminar</button></td>
                    </tr>
                    <tr v-if="!arrRetenciones.length">
                        <td colspan="4" class="text-center">Sin retenciones.</td>
                    </tr>
                    <tr class="fw-bold bg-gray">
                        <td colspan="2" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalRetenciones) }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
