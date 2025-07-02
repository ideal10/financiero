<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Fecha reversión<span class="text-danger fw-bolder">*</span></label>
            <input type="date" class="text-center" v-model="fechaRev" @change="validaFecha()">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Número de factura<span class="text-danger fw-bolder">*</span></label>
            <input type="number" class="text-center" v-model="numeroFactura" @change="getFactura()">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Código usuario</label>
            <input type="text" class="text-center" v-model="codigoUsuario" readonly>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Estrato</label>
            <input type="text" class="text-center" v-model="estrato" readonly>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Motivo<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="motivo">
        </div>
    </div>

    <h2 class="titulos m-0">Detalles de servicios</h2>
    <div class="table-responsive overflow-auto" style="height:31vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Servicio</th>
                    <th>Clase de uso</th>
                    <th>Cargo fijo</th>
                    <th>Consumo</th>
                    <th>Subsidio cargo fijo</th>
                    <th>Subsidio consumo</th>
                    <th>Contribución</th>
                    <th>Acuerdo de pago</th>
                    <th>Otros cobros</th>
                    <th>Interes moratorio</th>
                    <th>Total servicio</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item, index) in arrItems" :key="index">
                    <td class="text-center">{{ item.nombre_servcio }}</td>
                    <td class="text-center">{{ item.nombre_clase }}</td>
                    <td>
                        <div class="d-flex">
                            <div class="form-control">
                                <input type="text" class="text-right" v-model="item.cargo_fijo_formato" @input="formatInputNumberArray(index, 'cargo_fijo_formato', 'cargo_fijo')" @change="cambioValores(index)">
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex">
                            <div class="form-control">
                                <input type="text" class="text-right" v-model="item.consumo_formato" @input="formatInputNumberArray(index, 'consumo_formato', 'consumo')" @change="cambioValores(index)">
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex">
                            <div class="form-control">
                                <input type="text" class="text-right" v-model="item.subsidio_cargo_fijo_formato" @input="formatInputNumberArray(index, 'subsidio_cargo_fijo_formato', 'subsidio_cargo_fijo')" @change="cambioValores(index)">
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex">
                            <div class="form-control">
                                <input type="text" class="text-right" v-model="item.subsidio_consumo_formato" @input="formatInputNumberArray(index, 'subsidio_consumo_formato', 'subsidio_consumo')" @change="cambioValores(index)">
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex">
                            <div class="form-control">
                                <input type="text" class="text-right" v-model="item.contribucion_formato" @input="formatInputNumberArray(index, 'contribucion_formato', 'contribucion')" @change="cambioValores(index)">
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex">
                            <div class="form-control">
                                <input type="text" class="text-right" v-model="item.acuerdo_pago_formato" @input="formatInputNumberArray(index, 'acuerdo_pago_formato', 'acuerdo_pago')" @change="cambioValores(index)" readonly>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex">
                            <div class="form-control">
                                <input type="text" class="text-right" v-model="item.otros_cobros_formato" @input="formatInputNumberArray(index, 'otros_cobros_formato', 'otros_cobros')" @change="cambioValores(index)">
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex">
                            <div class="form-control">
                                <input type="text" class="text-right" v-model="item.interes_mora_formato" @input="formatInputNumberArray(index, 'interes_mora_formato', 'interes_mora')" @change="cambioValores(index)">
                            </div>
                        </div>
                    </td>
                    <td class="text-right">{{ viewFormatNumber(item.total_valor_servicio) }}</td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="bg-secondary fw-bold text-right">
                    <td colspan="10">Total</td>
                    <td>{{viewFormatNumber(floatTotalItems)}}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?php footerAdmin($data);?>