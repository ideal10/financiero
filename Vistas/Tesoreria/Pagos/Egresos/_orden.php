    <h2 class="titulos m-0 mt-2">Detalle de la orden de pago</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Vig. gasto</th>
                    <th>Sección</th>
                    <th>Rubro</th>
                    <th>Fuente</th>
                    <th>Producto/servicio</th>
                    <th>Indicador</th>
                    <th>Medio</th>
                    <th>Cuenta débito</th>
                    <th>Valor</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(linea, index) in objOrden.lines" :key="index">
                    <td class="text-center">{{ linea.expense_year }}</td>
                    <td class="text-center">{{ linea.section }}</td>
                    <td>{{ linea.account }} - {{ linea.account_name }}</td>
                    <td>{{ linea.source }} - {{ linea.source_name }}</td>
                    <td>{{ linea.product_service }} - {{ linea.product_service_name }}</td>
                    <td class="text-center">{{ linea.indicator }}</td>
                    <td class="text-center">{{ linea.payment_medium }}</td>
                    <td class="text-center" :class="{ 'text-danger fw-bold': linea.debit_account == '' }">{{ linea.debit_account || 'Sin cuenta' }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                </tr>
                <tr class="fw-bold">
                    <td colspan="8" class="text-right">Total:</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(objOrden.lines_total) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <h2 class="titulos m-0 mt-2">Retenciones de la orden</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Retención</th>
                    <th>Porcentaje</th>
                    <th>Valor</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(retencion, index) in objOrden.withholdings" :key="index">
                    <td>{{ retencion.code }} - {{ retencion.name }}</td>
                    <td class="text-center">{{ retencion.percentage }}%</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(Math.round(retencion.value)) }}</td>
                </tr>
                <tr v-if="objOrden.withholdings.length == 0">
                    <td colspan="3" class="text-center">La orden no tiene retenciones.</td>
                </tr>
            </tbody>
        </table>
    </div>
