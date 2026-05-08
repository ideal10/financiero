<?php headerAdmin($data); ?>

<div class="d-flex gap-4 align-items-start">
    <!-- Formulario a la izquierda -->
    <div style="flex: 1;">
        <h2 class="titulos m-1">1. Búsqueda y Registro</h2>

        <div class="d-flex gap-3">
            <div class="form-control" style="flex: 1;">
                <label class="form-label m-0" for="">Consecutivo <span class="text-danger fw-bolder">*</span></label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                    <input type="text" v-model="consecutivo" class="text-center" readonly>
                    <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                </div> 
            </div> 

            <div class="form-control" style="flex: 1;">
                <label class="form-label m-0" for="">Fecha acuerdo <span class="text-danger fw-bolder">*</span></label>
                <input type="date" class="text-center" v-model="formAcuerdo.busqueda.fechaAcuerdo" readonly>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.fechaAcuerdo" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control" style="flex: 1;">
                <label class="form-label m-0" for="">Número de factura <span class="text-danger fw-bolder">*</span></label>
                <input type="number" class="text-center" v-model="formAcuerdo.busqueda.numeroFactura" readonly>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.numeroFactura" :key="index">{{data}}</li>
                </ul>
            </div>
        </div>

        <h2 class="titulos m-1">2. Información suscriptor</h2>

        <div class="d-flex gap-3">
            <div class="form-control" style="flex: 1;">
                <label class="form-label m-0" for="">Código de usuario <span class="text-danger fw-bolder">*</span></label>
                <input type="text" v-model="formAcuerdo.suscriptor.codigo" readonly>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.codigo" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control" style="flex: 1;">
                <label class="form-label m-0" for="">Documento/Nit <span class="text-danger fw-bolder">*</span></label>
                <input type="text" v-model="formAcuerdo.suscriptor.documento" readonly>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.documento" :key="index">{{data}}</li>
                </ul>
            </div>
        </div>

        <div class="d-flex gap-3">
            <div class="form-control" style="flex: 1;">
                <label class="form-label m-0" for="">Nombre/Razón social</label>
                <input type="text" v-model="formAcuerdo.suscriptor.nombre" readonly>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control" style="flex: 1;">
                <label class="form-label m-0" for="">Dirección</label>
                <input type="text" v-model="formAcuerdo.suscriptor.direccion" readonly>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.direccion" :key="index">{{data}}</li>
                </ul>
            </div>
        </div>

        <h2 class="titulos m-1">3. Liquidación</h2>

        <div class="d-flex gap-3">
            <div class="form-control" style="flex: 1;">
                <label class="form-label m-0" for="">Valor factura <span class="text-danger fw-bolder">*</span></label>
                <div class="form-number number-primary">
                    <span></span>
                    <input type="text" class="text-right" :value="formatNumber(formAcuerdo.liquidacion.valorFactura)" readonly>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.valorFactura" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control" style="flex: 1;">
                <label class="form-label m-0" for="">Valor abono <span class="text-danger fw-bolder">*</span></label>
                <div class="form-number number-primary">
                    <span></span>
                    <input type="text" class="text-right" :value="formatNumber(formAcuerdo.liquidacion.valorAbono)" readonly>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.valorAbono" :key="index">{{data}}</li>
                </ul>
            </div>
        </div>

        <div class="d-flex gap-3">
            <div class="form-control" style="flex: 1;">
                <label class="form-label m-0" for="">Número cuotas <span class="text-danger fw-bolder">*</span></label>
                <input type="number" class="text-center" v-model="formAcuerdo.liquidacion.numeroCuotas" readonly>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.numeroCuotas" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control" style="flex: 1;">
                <label class="form-label m-0" for="">Valor cuota <span class="text-danger fw-bolder">*</span></label>
                <div class="form-number number-primary">
                    <span></span>
                    <input type="text" class="text-right" :value="formatNumber(formAcuerdo.liquidacion.valorCuota)" readonly>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.valorCuota" :key="index">{{data}}</li>
                </ul>
            </div>
        </div>

        <div class="d-flex gap-3">
            <div class="form-control" style="flex: 1;">
                <label class="form-label m-0" for="">Medio de pago <span class="text-danger fw-bolder">*</span></label>
                <select v-model="formAcuerdo.liquidacion.medioPago" disabled>
                    <option value="">Seleccione</option>
                    <option value="caja">Caja</option>
                    <option value="banco">Banco</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.medioPago" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control" style="flex: 1;">
                <label class="form-label m-0" for="">Banco <span class="text-danger fw-bolder">*</span></label>
                <select v-model="formAcuerdo.liquidacion.banco" disabled>
                    <option value="">Seleccione</option>
                    <option v-for="item in bancos" :value="item.cuenta_contable">{{ item.nombre_banco }} - {{ item.cuenta_bancaria }} - {{ item.tipo_cuenta }}</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.banco" :key="index">{{data}}</li>
                </ul>
            </div>
        </div>

        <h2 class="titulos m-1">4. Soporte administrativo</h2>

        <div class="d-flex gap-3">
            <div class="form-control" style="flex: 1;">
                <label class="form-label m-0" for="">Motivo de acuerdo</label>
                <textarea v-model="formAcuerdo.soporte.motivo" style="resize: vertical;"></textarea>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.motivo" :key="index">{{data}}</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Tabla a la derecha -->
    <div style="flex: 1; min-width: 400px;">
        <h2 class="titulos m-1 mb-3">Resumen acuerdo de pago</h2>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th class="text-center">N°</th>
                        <th class="text-center">Mes</th>
                        <th class="text-center">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(cuota, index) in cuotas" :key="index">
                        <td class="text-center">{{ cuota.numero }}</td>
                        <td class="text-center">{{ cuota.mes }}</td>
                        <td class="text-center">{{ cuota.valor }}</td>
                    </tr>
                    <tr v-if="!cuotas || cuotas.length === 0">
                        <td colspan="3" class="text-center text-muted">No hay cuotas registradas</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>