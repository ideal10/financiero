    <div v-show="isModal" class="modal"><!-- Cuentas -->
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Buscar cuentas</h5>
                    <button type="button" @click="isModal = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex flex-column">
                        <div class="form-control m-0 mb-3">
                            <input type="search" v-model="txtSearch" @keyup="search('modal')" placeholder="Buscar cuenta, cuenta bancaria o nombre">
                        </div>
                        <div class="form-control m-0 p-2">
                            <label class="form-label">Resultados: <span class="fw-bold">{{ arrCuentasCopy.length }}</span></label>
                        </div>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal p-2">
                            <thead>
                                <tr>
                                    <th class="text-center">Item</th>
                                    <th class="text-center">Nombre</th>
                                    <th class="text-center">Cuenta</th>
                                    <th class="text-center">Cuenta banco</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(cuenta, index) in arrCuentasCopy" :key="index" class="cursor-pointer" @dblclick="selectItem(cuenta)">
                                    <td>{{ index + 1 }}</td>
                                    <td>{{ cuenta.name }}</td>
                                    <td>{{ cuenta.code }}</td>
                                    <td>{{ cuenta.bank_account }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-show="isModal2" class="modal"><!-- Notas -->
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Registro de Diferencias Conciliatorias</h5>
                    <button type="button" @click="cerrarNotas()" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex flex-column">
                        <div class="form-control w-100">
                            <label class="form-label text-center">
                                <strong>Cuenta:</strong> {{ objNota.cuenta }}&nbsp;&nbsp;
                                <strong>Fecha:</strong> {{ objNota.fecha }}&nbsp;&nbsp;
                                <strong>Tipo:</strong> {{ objNota.tipo_nota === 'G' ? 'Observación General' : objNota.nombre_comprobante }}&nbsp;&nbsp;
                                <span v-if="objNota.tipo_nota !== 'G'"><strong>No.</strong> {{ objNota.numero_comprobante }}</span>
                            </label>
                        </div>
                        <div class="d-flex w-100">
                            <div class="form-control w-50">
                                <label class="form-label">Fecha:</label>
                                <input type="date" v-model="notaNueva.fecha" class="w-75">
                            </div>
                            <div class="form-control number-primary w-50">
                                <label class="form-label">Valor:</label>
                                <input type="number" v-model="notaNueva.valor" class="text-right w-75">
                            </div>
                        </div>
                        <div class="d-flex w-100">
                            <div class="form-control w-100">
                                <label class="form-label">Descripción:</label>
                                <textarea v-model="notaNueva.nota" rows="3"></textarea>
                            </div>
                        </div>
                        <div class="d-flex w-100">
                            <div class="form-control w-15">
                                <label class="form-label">Movimiento:</label>
                                <label class="d-flex align-items-center gap-1">
                                    <input type="radio" v-model="notaNueva.movimiento" value="debito" class="w-15 m-0">
                                    <span>Débito</span>
                                </label>
                            </div>
                            <div class="form-control w-15">
                                <label class="form-label">&nbsp;</label>
                                <label class="d-flex align-items-center gap-1">
                                    <input type="radio" v-model="notaNueva.movimiento" value="credito" class="w-15 m-0">
                                    <span>Crédito</span>
                                </label>
                            </div>
                            <div class="form-control w-25">
                                <label class="form-label">&nbsp;</label>
                                <button type="button" class="btn btn-primary me-2" @click="guardarNotas()">Agregar Nota</button>
                            </div>
                            <div class="form-control w-25">
                                <label class="form-label">&nbsp;</label>
                                <button type="button" class="btn btn-white me-2" @click="limpiarNotas()">Limpiar Campos</button>
                            </div>
                        </div>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal p-2">
                            <thead>
                                <tr>
                                    <th class="text-center">Fecha</th>
                                    <th class="text-center">Descripción</th>
                                    <th class="text-center">Débito</th>
                                    <th class="text-center">Crédito</th>
                                    <th class="text-center">Eliminar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="nota in arrNotas" :key="nota.id">
                                    <td>{{ nota.date }}</td>
                                    <td>{{ nota.note }}</td>
                                    <td>{{ nota.debit }}</td>
                                    <td>{{ nota.credit }}</td>
                                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger" title="Eliminar nota" @click="eliminarNotas(nota.id)"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg></button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-show="isModal3" class="modal"><!-- Extractos -->
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Ingreso de Extractos Bancarios</h5>
                    <button type="button" @click="cerrarExtracto()" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex flex-column">
                        <div class="form-control w-100">
                            <label class="form-label text-center">
                                <strong>Cuenta:</strong> {{ objCuenta.code }}&nbsp;&nbsp;
                                <strong>Periodo:</strong> {{ fechaFormato(txtFechaInicial) }} - {{ fechaFormato(txtFechaFinal) }}
                            </label>
                        </div>
                        <div v-if="!objCierre" class="d-flex w-100">
                            <div class="form-control w-50">
                                <label class="form-label">Extracto:</label>
                                <input type="file" accept="application/pdf" ref="fileInput" @change="pdfExtracto = $event.target.files[0] ?? ''">
                            </div>
                            <div class="form-control w-25">
                                <label class="form-label">&nbsp;</label>
                                <button type="button" class="btn btn-primary me-2" @click="guardarExtracto()">Guardar Extracto</button>
                            </div>
                        </div>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal p-2">
                            <thead>
                                <tr>
                                    <th class="text-center">Id</th>
                                    <th class="text-center">Archivo</th>
                                    <th class="text-center">Descarga</th>
                                    <th class="text-center">Saldo</th>
                                    <th class="text-center">Usuario</th>
                                    <th class="text-center">Creado</th>
                                    <th class="text-center">Eliminar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(extracto, index) in arrExtractos" :key="extracto.id">
                                    <td>{{ index }}</td>
                                    <td>{{ extracto.file }}</td>
                                    <td class="text-center">
                                        <img v-if="extracto.url" src="<?= URL ?>/imagenes/descargar_pdf.png" style="height:25px; width:25px;" class="cursor-pointer" title="Descargar Extracto" @click="descargarExtracto(extracto.url)">
                                        <img v-else src="<?= URL ?>/imagenes/descargar_pdf2.png" style="height:25px; width:25px;" title="Sin Extracto">
                                    </td>
                                    <td>{{ extracto.balance }}</td>
                                    <td>{{ extracto.user_name }}</td>
                                    <td>{{ extracto.created }}</td>
                                    <td class="text-center"><button v-if="!objCierre" type="button" class="btn btn-sm btn-danger" title="Eliminar extracto" @click="eliminarExtracto(extracto.id)"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg></button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
