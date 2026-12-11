        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Retención y descuento:</label>
                <select v-model="objRetencion.id" @change="elegirRetencion()">
                    <option value="">Seleccione ...</option>
                    <option v-for="retencion in arrRetencionesDisponibles" :key="retencion.id" :value="retencion.id">{{ retencion.code }} - {{ retencion.name }}</option>
                </select>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Porcentaje:</label>
                <input type="text" v-model="objRetencion.porcentaje">
            </div>
            <div class="form-control w-25">
                <label class="form-label">Valor:</label>
                <div class="d-flex">
                    <input type="text" class="text-right me-1" v-model="objRetencion.valor" inputmode="decimal" @input="objRetencion.valor = soloDecimal(objRetencion.valor)">
                    <button type="button" class="btn btn-primary" @click="agregarRetencion()">Agregar</button>
                </div>
            </div>
        </div>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Descuento</th>
                        <th>%</th>
                        <th>Valor</th>
                        <th>Eliminar</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(retencion, index) in arrRetenciones" :key="index">
                        <td>{{ retencion.name }}</td>
                        <td class="text-center">{{ retencion.percentage }}</td>
                        <td class="text-right">{{ retencion.value }}</td>
                        <td class="text-center"><button type="button" class="btn btn-sm btn-danger" @click="eliminarRetencion(index)">Eliminar</button></td>
                    </tr>
                    <tr class="fw-bold">
                        <td colspan="2" class="text-right">Total:</td>
                        <td class="text-right">{{ totalRetenciones }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
