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
            <label class="form-label m-0" for="">Lectura anterior</label>
            <input type="text" class="text-center" v-model="lecturaAnterior" readonly>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Lectura actual<span class="text-danger fw-bolder">*</span></label>
            <input type="number" class="text-center" v-model="lecturaActual">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Consumo<span class="text-danger fw-bolder">*</span></label>
            <input type="number" class="text-center" v-model="consumo">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Novedad<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="colordobleclik" v-model="novedad" @dblclick="isModalNovedades=true;" readonly>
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
                    <th>Subisidio cargo fijo</th>
                    <th>Subsidio consumo</th>
                    <th>Contribucción</th>
                    <th>Acuerdo de pago</th>
                    <th>Otros cobros</th>
                    <th>Deuda</th>
                    <th>Intereses</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item, index) in arrDetalle" :key="index">
                    
                </tr>
            </tbody>
            <!-- <tfoot>
                <tr class="bg-secondary fw-bold text-right">
                    <td colspan="8">Total</td>
                    <td>{{viewFormatNumber(floatTotalDet)}}</td>
                </tr>
            </tfoot> -->
        </table>
    </div>
</div>

<div v-show="isModalNovedades" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar Novedades</h5>
                <button type="button" @click="isModalNovedades=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex mt-0">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar código o nombre de novedad" v-model="txtSearchNovedad" @keyup="arrayFilter('novedad')">
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Código novedad</th>
                                <th>Nombre</th>
                                <th>Afecta facturación</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrNovedades" :key="index" @dblclick="selectItem('novedad', item)">
                                <td class="text-center">{{ item.codigo_observacion }}</td>
                                <td>{{ item.descripcion }}</td>
                                <td class="text-center">
                                    <span class="badge" :class="item.afecta_facturacion == 'N' ? 'badge-success' : 'badge-warning'">
                                        {{ item.afecta_facturacion == 'N' ? 'No afecta facturación' : 'Afecta facturación' }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>