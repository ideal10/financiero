<?php headerAdmin($data); ?>

<input type="hidden" value="2" ref="pageType">
<input type="hidden" value="<?= $data['consecutivo'] ?>" ref="consecutivo">

<div>
    <div v-if="informacionRp.estado === 'N'" class="alert alert-danger my-2" role="alert">
        <strong>Atención:</strong> Este radicado se encuentra <strong>ANULADO</strong>. La información se presenta únicamente en modo consulta.
    </div>

    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Código</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text" class="text-center" v-model="informacionRp.id" readonly>
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0" for="">Vigencia</label>
            <input type="text" class="text-center" v-model="informacionRp.vigencia" readonly>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0" for="">RP</label>
            <input type="text" class="text-center" v-model="informacionRp.rp" readonly>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Fecha RP</label>
            <input type="date" class="text-center" v-model="informacionRp.fecha" readonly>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Número de contrato</label>
            <input type="text" class="text-center" v-model="informacionRp.numeroContrato" readonly>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Número de CDP</label>
            <input type="text" class="text-center" v-model="informacionRp.numeroCdp" readonly>
        </div>

        <div class="form-control w-25 text-center">
            <label class="form-label m-0" for="">Estado</label>
            <div class="d-flex justify-center align-items-center" style="height: 100%;">
                <span :class="informacionRp.estado === 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                    {{ informacionRp.estado === 'S' ? 'Activo' : 'Anulado' }}
                </span>
            </div>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Documento tercero</label>
            <input type="text" v-model="informacionRp.documentoTercero" readonly>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Nombre tercero</label>
            <input type="text" v-model="informacionRp.nombreTercero" readonly>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Objeto</label>
            <input type="text" v-model="informacionRp.objeto" readonly>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Valor RP</label>
            <input type="text" class="text-right" v-model="informacionRp.valor" readonly>
        </div>

        <div class="form-control justify-between text-center w-15">
            <label class="form-label m-0" for=""></label>
            <button type="button" @click="viewContrato(1)" class="btn btn-primary">Ver contrato</button>
        </div>

        <div class="form-control justify-between text-center w-15">
            <label class="form-label m-0" for=""></label>
            <button type="button" @click="viewContrato(2)" class="btn btn-primary">Ver SECOP</button>
        </div>
    </div>
</div>

<div class="d-flex" v-if="informacionRp.estado !== 'N'" style="justify-content: flex-end; margin: 4px 0;">
    <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
</div>

<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Radicar destino de compra</div>
    <div class="nav-item" @click="showTab(2)">Radicar programación contable</div>
    <div class="nav-item" @click="showTab(3)">Radicar retenciones</div>
</div>

<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
        <div class="d-flex justify-end">
            <div class="form-control w-25">
                <label class="form-label m-0" for="">Aplicar destino de compra a todos</label>
                <select v-model="selectDestinoCompraGlobal" @change="aplicarDestinoCompraGlobal()" :disabled="informacionRp.estado === 'N'">
                    <option value="">Seleccionar destino de compra</option>
                    <option v-for="(dest, index) in arrDestinosCompra" :key="index" :value="dest.codigo">{{ dest.nombre }}</option>
                </select>
            </div>
        </div>

        <div class="table-responsive overflow-auto" style="max-height: 45vh;">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Dependencia</th>
                        <th>Cuenta</th>
                        <th>BPIM</th>
                        <th>Fuente</th>
                        <th>Producto / servicio</th>
                        <th>Indicador producto</th>
                        <th>Sector</th>
                        <th>Vigencia del gasto</th>
                        <th>Medio de pago</th>
                        <th>Valor</th>
                        <th>Destino de compra</th>
                        <th>Contabiliza</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-show="arrDetalleRp.length == 0">
                        <td colspan="12">
                            <div style="text-align: center; font-size:large" class="h4 text-center">
                                No se encontraron registros en el detalle
                            </div>
                        </td>
                    </tr>

                    <tr v-for="(item, index) in arrDetalleRp" :key="index">
                        <td>{{ item.seccion_presupuestal ? item.seccion_presupuestal + ' - ' + item.nombre_seccion_presupuestal : '' }}</td>
                        <td>{{ item.cuenta ? item.cuenta + ' - ' + item.nombre_cuenta : '' }}</td>
                        <td class="text-center">{{ item.bpim }}</td>
                        <td>{{ item.fuente ? item.fuente + ' - ' + item.nombre_fuente : '' }}</td>
                        <td>{{ item.productoservicio ? item.productoservicio + ' - ' + item.nombre_productoservicio : '' }}</td>
                        <td>{{ item.indicador_producto ? item.indicador_producto + ' - ' + item.nombre_indicador : '' }}</td>
                        <td>{{ item.codigo_sector ? item.codigo_sector + ' - ' + item.nombre_sector : '' }}</td>
                        <td>{{ item.codigo_vigenciag ? item.codigo_vigenciag + ' - ' + item.nombre_vigenciag : '' }}</td>
                        <td class="text-center">{{ item.medio_pago }}</td>
                        <td class="text-right">{{ formatNumber(item.valor) }}</td>
                        <td>
                            <div class="form-control m-0">
                                <select v-model="item.destino_compra" @change="cambiarDestinoCompra(item)" :disabled="informacionRp.estado === 'N'">
                                    <option value="">Seleccionar destino de compra</option>
                                    <option v-for="(dest, idx) in arrDestinosCompra" :key="idx" :value="dest.codigo">{{ dest.nombre }}</option>
                                </select>
                            </div>
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-center align-items-center">
                                <label :for="'chkContabiliza' + index" class="form-switch">
                                    <input type="checkbox" :id="'chkContabiliza' + index" v-model="item.contabiliza" true-value="S" false-value="N" :disabled="informacionRp.estado === 'N'">
                                    <span></span>
                                </label>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="nav-content">
        <div class="table-responsive overflow-auto" style="max-height: 45vh;">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Dependencia</th>
                        <th>Cuenta</th>
                        <th>BPIM</th>
                        <th>Fuente</th>
                        <th>Producto / servicio</th>
                        <th>Indicador producto</th>
                        <th>Sector</th>
                        <th>Vigencia del gasto</th>
                        <th>Medio de pago</th>
                        <th>Valor</th>
                        <th>Cuenta débito</th>
                        <th>Cuenta crédito</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-show="arrDetalleRp.length == 0">
                        <td colspan="13">
                            <div style="text-align: center; font-size:large" class="h4 text-center">
                                No se encontraron registros en el detalle
                            </div>
                        </td>
                    </tr>

                    <tr v-for="(item, index) in arrDetalleRp" :key="index">
                        <td>{{ item.seccion_presupuestal ? item.seccion_presupuestal + ' - ' + item.nombre_seccion_presupuestal : '' }}</td>
                        <td>{{ item.cuenta ? item.cuenta + ' - ' + item.nombre_cuenta : '' }}</td>
                        <td class="text-center">{{ item.bpim }}</td>
                        <td>{{ item.fuente ? item.fuente + ' - ' + item.nombre_fuente : '' }}</td>
                        <td>{{ item.productoservicio ? item.productoservicio + ' - ' + item.nombre_productoservicio : '' }}</td>
                        <td>{{ item.indicador_producto ? item.indicador_producto + ' - ' + item.nombre_indicador : '' }}</td>
                        <td>{{ item.codigo_sector ? item.codigo_sector + ' - ' + item.nombre_sector : '' }}</td>
                        <td>{{ item.codigo_vigenciag ? item.codigo_vigenciag + ' - ' + item.nombre_vigenciag : '' }}</td>
                        <td class="text-center">{{ item.medio_pago }}</td>
                        <td class="text-right">{{ formatNumber(item.valor) }}</td>
                        <td>
                            <div v-for="(cta, idxCta) in item.cuentas_contables" :key="idxCta" class="form-control m-0" :style="idxCta > 0 ? 'margin-top: 5px;' : ''">
                                <input type="text" class="colordobleclik text-center" v-model="cta.cuenta_debito" @dblclick="getDataCuentasDebito(index, idxCta)" readonly :disabled="informacionRp.estado === 'N'">
                            </div>
                        </td>
                        <td>
                            <div v-for="(cta, idxCta) in item.cuentas_contables" :key="idxCta" class="form-control m-0" :style="idxCta > 0 ? 'margin-top: 5px;' : ''">
                                <input type="text" class="text-center" v-model="cta.cuenta_credito" readonly>
                            </div>
                        </td>
                        <td class="text-center">
                            <div class="d-flex justify-center" style="gap: 5px;">
                                <button type="button" class="btn btn-sm btn-primary" @click="agregarInputCuenta(index)" :disabled="informacionRp.estado === 'N' || item.cuentas_contables.length >= 3" title="Agregar cuenta">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"/></svg>
                                </button>
                                <button type="button" class="btn btn-sm btn-danger" @click="quitarInputCuenta(index)" :disabled="informacionRp.estado === 'N' || item.cuentas_contables.length <= 1" title="Quitar cuenta">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M200-440v-80h560v80H200Z"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="nav-content">
        <div class="d-flex align-items-center">
            <div class="form-control w-50">
                <label class="form-label m-0" for="">Retención y descuento</label>
                <multiselect
                    v-model="retencionSeleccionada"
                    @update:model-value="seleccionarRetencion()"
                    track-by="id"
                    label="nombre_completo"
                    placeholder="Seleccione una retención"
                    :options="arrRetenciones"
                    :searchable="true"
                    :disabled="noAplicaRetenciones || informacionRp.estado === 'N'">
                </multiselect>
            </div>

            <div class="form-control w-15">
                <label class="form-label m-0" for="">Porcentaje (%)</label>
                <input type="text" class="text-center" v-model="retencionForm.porcentajeFormat" readonly>
            </div>

            <div class="form-control w-25">
                <label class="form-label m-0" for="">Valor retención</label>
                <input type="text" class="text-right" v-model="retencionForm.valorFormat" readonly>
            </div>

            <div class="d-flex flex-column align-items-center w-15" style="padding: 0.2rem 0.2rem 0 0.2rem;">
                <label class="form-label m-0 text-center" for="chkNoAplicaRetenciones">No aplica retenciones</label>
                <label for="chkNoAplicaRetenciones" class="form-switch">
                    <input type="checkbox" id="chkNoAplicaRetenciones" v-model="noAplicaRetenciones" @change="cambiarNoAplicaRetenciones()" :disabled="informacionRp.estado === 'N'">
                    <span></span>
                </label>
            </div>

            <div class="form-control justify-between text-center w-15">
                <label class="form-label m-0" for=""></label>
                <button type="button" @click="agregarRetencion()" class="btn btn-primary" :disabled="noAplicaRetenciones || informacionRp.estado === 'N'">Agregar</button>
            </div>
        </div>

        <div class="table-responsive overflow-auto" style="max-height: 45vh;">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Código de retención</th>
                        <th>Nombre de retención</th>
                        <th>Porcentaje retención</th>
                        <th>Valor retención</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-show="arrRetencionesAgregadas.length == 0">
                        <td colspan="5">
                            <div style="text-align: center; font-size:large" class="h4 text-center">
                                No se han agregado retenciones
                            </div>
                        </td>
                    </tr>

                    <tr v-for="(item, index) in arrRetencionesAgregadas" :key="index">
                        <td class="text-center w-15">{{ item.codigo }}</td>
                        <td>{{ item.nombre }}</td>
                        <td class="text-center w-15">{{ item.porcentaje }}%</td>
                        <td class="text-right w-20">{{ formatNumber(item.valor) }}</td>
                        <td class="text-center w-15">
                            <div class="d-flex justify-center" style="gap: 5px;">
                                <button type="button" class="btn btn-sm btn-primary" @click="editarRetencion(item)" title="Editar tipo de retención">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M200-200h57l391-391-57-57-391 391v57Zm-80 80v-170l528-527q12-11 26.5-17t30.5-6q16 0 31 6t26 18l55 56q12 11 17.5 26t5.5 30q0 16-5.5 30.5T817-647L290-120H120Zm640-584-56-56 56 56Zm-141 85-28-29 57 57-29-28Z"/></svg>
                                </button>
                                <button type="button" class="btn btn-sm btn-danger" @click="eliminarRetencion(index)" :disabled="informacionRp.estado === 'N'" title="Eliminar retención">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td class="text-right" colspan="3">Total:</td>
                        <td class="text-right">{{ formatNumber(totalRetenciones) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- MODAL CUENTA DEBITO -->
<div v-show="modalCuentaDebito" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cuentas contables débito</h5>
                <button type="button" @click="modalCuentaDebito = false;" class="btn btn-close">
                    <div></div>
                    <div></div>
                </button>
            </div>
            <div class="modal-body">
                <div class="overflow-auto max-vh-50 overflow-x-hidden">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Item</th>
                                <th>Cuenta contable</th>
                                <th>Nombre de cuenta</th>
                                <th>Centro de costos</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-show="arrCuentasDebito.length == 0">
                                <td colspan="4">
                                    <div style="text-align: center; font-size:large" class="h4 text-center">
                                        Cuentas contables no encontradas
                                    </div>
                                </td>
                            </tr>

                            <tr v-for="(data, index) in arrCuentasDebito" :key="index" @click="selectCuentaDebito(data)">
                                <td class="text-center w-10">{{ index + 1 }}</td>
                                <td class="text-center w-20">{{ data.cuenta }}</td>
                                <td>{{ data.nombre_cuenta }}</td>
                                <td class="text-center w-15">{{ data.cc }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>
