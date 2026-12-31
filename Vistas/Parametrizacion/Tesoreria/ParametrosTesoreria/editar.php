<?php headerAdmin($data); ?>
    <div v-show="strModal == 'cuentas'" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cuenta contable<span v-if="strDestinoCuenta">: {{ strDestinoCuenta }}</span></h5>
                    <button type="button" @click="cerrarModal()" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" ref="buscarCuenta" placeholder="Escriba el código o el nombre de la cuenta" v-model="strBuscarModal" @input="buscarConPausa(buscarCuentas)" @keyup.enter="buscarCuentas()" @search="buscarCuentas()">
                    </div>
                    <p class="fs-22 text-black-light m-0 mt-1 mb-1">
                        Solo cuentas auxiliares activas. Clic para elegir.
                        <span v-if="arrModal.length > intMaximoFilas">Se muestran {{ intMaximoFilas }} de {{ arrModal.length }}: escriba para filtrar.</span>
                    </p>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Cuenta</th>
                                    <th>Nombre</th>
                                    <th style="width: 20%;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in arrModal.slice(0, intMaximoFilas)" :key="cuenta.code" :class="cajaConCuenta(cuenta.code) ? 'opacity-50' : 'cursor-pointer'" :title="cajaConCuenta(cuenta.code) ? 'Ya la usa otra caja' : 'Clic para elegir la cuenta'" @click="elegirCuenta(cuenta)">
                                    <td class="text-center">{{ cuenta.code }}</td>
                                    <td>{{ cuenta.name }}</td>
                                    <td class="text-center">
                                        <span v-if="cajaConCuenta(cuenta.code)" class="badge badge-warning">En {{ cajaConCuenta(cuenta.code) }}</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!isBuscando && arrModal.length == 0" class="text-center fw-normal">No hay cuentas que coincidan con la búsqueda.</p>
                        <p v-if="isBuscando" class="text-center fw-normal">Buscando...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-show="strModal == 'terceros'" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tesorero</h5>
                    <button type="button" @click="cerrarModal()" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" ref="buscarTercero" placeholder="Escriba el documento o el nombre" v-model="strBuscarModal" @input="buscarConPausa(buscarTerceros)" @keyup.enter="buscarTerceros()" @search="buscarTerceros()">
                    </div>
                    <p class="fs-22 text-black-light m-0 mt-1 mb-1">Terceros activos, hasta 100 por búsqueda. Clic para elegir.</p>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Documento</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="tercero in arrModal" :key="tercero.document" class="cursor-pointer" title="Clic para elegir el tercero" @click="elegirTercero(tercero)">
                                    <td class="text-center">{{ tercero.document }}</td>
                                    <td>{{ tercero.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!isBuscando && arrModal.length == 0" class="text-center fw-normal">No hay terceros que coincidan con la búsqueda.</p>
                        <p v-if="isBuscando" class="text-center fw-normal">Buscando...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div v-if="!isPuedeGuardar && isCargado" class="border border-radius p-2 mt-2 bg-gray fw-normal">
        Solo lectura: no tiene permiso para modificar estos parámetros.
    </div>
    <div v-if="isCargado && isPuedeGuardar" class="d-flex align-items-center" style="margin: 4px 0;">
        <estado-formulario modo="edicion" :cambios="hayCambios" style="margin-left: auto;"></estado-formulario>
    </div>
    <div v-if="hayCambios" class="d-flex justify-between align-items-center border border-radius p-1 ps-2 mt-2 bg-green-cyan">
        <span class="fw-normal">Hay cambios sin guardar. Use Guardar para aplicarlos.</span>
        <button type="button" class="btn btn-white btn-sm" @click="descartar()">Descartar cambios</button>
    </div>

    <div class="d-flex flex-wrap gap-2 mt-2">
        <section class="border border-radius p-2 w-40 flex-fill">
            <h3 class="m-0 fs-3 fw-bold text-black-light">Responsable y contabilización</h3>
            <p class="fs-22 text-black-light m-0 mb-2">Quién firma como tesorero y dónde se registran las retenciones.</p>
            <div class="form-control mb-2">
                <label class="form-label fw-bold">Tesorero</label>
                <div class="d-flex align-items-center">
                    <input type="text" class="w-30 me-1 text-center" :class="{ colordobleclik: isPuedeGuardar }" :title="isPuedeGuardar ? 'Clic para buscar el tercero' : ''" placeholder="Buscar..." :value="objParametros.treasurer" @click="abrirTerceros()" readonly :disabled="!isPuedeGuardar">
                    <input type="text" class="me-1" :value="objParametros.treasurer_name" :title="objParametros.treasurer_name" placeholder="Sin tesorero" disabled>
                    <button v-if="isPuedeGuardar" type="button" class="btn btn-white btn-primary-hover btn-sm" title="Buscar el tercero" @click="abrirTerceros()"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"/></svg></button>
                    <button v-if="isPuedeGuardar && objParametros.treasurer" type="button" class="btn btn-white btn-sm ms-1" title="Quitar el tesorero" @click="objParametros.treasurer = ''; objParametros.treasurer_name = ''"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="m256-200-56-56 224-224-224-224 56-56 224 224 224-224 56 56-224 224 224 224-56 56-224-224-224 224Z"/></svg></button>
                </div>
                <small class="fs-22 text-black-light">Su nombre sale en los documentos que firma el tesorero.</small>
            </div>
            <div class="form-control">
                <label class="form-label fw-bold">Contabiliza retenciones en</label>
                <div class="d-flex gap-1">
                    <button v-for="opcion in arrOpcionesRetenciones" :key="opcion.valor" type="button" class="btn flex-fill" :class="objParametros.withholdings_posted_in == opcion.valor ? 'btn-primary' : 'btn-white btn-primary-hover'" :disabled="!isPuedeGuardar" @click="objParametros.withholdings_posted_in = opcion.valor">{{ opcion.texto }}</button>
                </div>
                <small v-if="objParametros.withholdings_posted_in === ''" class="fs-22 text-danger">Sin definir: elija una opción.</small>
                <small v-else class="fs-22 text-black-light">Al contabilizar los pagos, las retenciones van en {{ objParametros.withholdings_posted_in == '1' ? 'la cuenta por pagar' : 'el egreso' }}.</small>
            </div>
        </section>

        <section class="border border-radius p-2 w-55 flex-fill">
            <h3 class="m-0 fs-3 fw-bold text-black-light">Cuentas contables</h3>
            <p class="fs-22 text-black-light m-0 mb-2">Cuentas auxiliares que tesorería usa al contabilizar.</p>
            <div v-for="campo in arrCamposCuenta" :key="campo.clave" class="form-control mb-2">
                <label class="form-label fw-bold">{{ campo.etiqueta }}</label>
                <div class="d-flex align-items-center">
                    <input type="text" class="w-30 me-1 text-center" :class="{ colordobleclik: isPuedeGuardar }" :title="isPuedeGuardar ? 'Clic para buscar la cuenta' : ''" placeholder="Buscar..." :value="objParametros[campo.clave]" @click="abrirCuentas(campo.clave)" readonly :disabled="!isPuedeGuardar">
                    <input type="text" class="me-1" :value="nombreCuenta(objParametros[campo.clave])" :title="nombreCuenta(objParametros[campo.clave])" :placeholder="objParametros[campo.clave] ? 'No está en el plan de cuentas' : 'Sin cuenta'" disabled>
                    <button v-if="isPuedeGuardar" type="button" class="btn btn-white btn-primary-hover btn-sm" :title="'Buscar la ' + campo.etiqueta.toLowerCase()" @click="abrirCuentas(campo.clave)"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"/></svg></button>
                    <button v-if="isPuedeGuardar && objParametros[campo.clave]" type="button" class="btn btn-white btn-sm ms-1" title="Quitar la cuenta" @click="objParametros[campo.clave] = ''"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="m256-200-56-56 224-224-224-224 56-56 224 224 224-224 56 56-224 224 224 224-56 56-224-224-224 224Z"/></svg></button>
                </div>
                <small class="fs-22 text-black-light">{{ campo.ayuda }}</small>
            </div>
        </section>
    </div>

    <section class="border border-radius p-2 mt-2">
        <h3 class="m-0 fs-3 fw-bold text-black-light">Mayor y menor valor pagado en recibos de caja</h3>
        <p class="fs-22 text-black-light m-0 mb-2">Qué se hace cuando el contribuyente paga más o menos de lo liquidado. Lo que se deje vacío no se puede usar en el recibo de caja.</p>
        <div class="d-flex flex-wrap gap-2">
            <div class="form-control w-40 flex-fill">
                <label class="form-label fw-bold" for="ingresoMayorValor">Ingreso del mayor valor pagado</label>
                <select id="ingresoMayorValor" v-model="objParametros.excess_income" :disabled="!isPuedeGuardar">
                    <option value="">Sin ingreso</option>
                    <option v-for="ingreso in arrIngresos" :key="ingreso.code" :value="ingreso.code">{{ ingreso.code }} - {{ ingreso.name }}</option>
                </select>
                <small class="fs-22 text-black-light">Lo que sobra, cuando el recibo dice que es un ingreso. Suma en su rubro, si lo tiene.</small>
            </div>
            <div class="form-control w-40 flex-fill">
                <label class="form-label fw-bold" for="topeMenorValor">Tope del menor valor pagado</label>
                <input type="text" id="topeMenorValor" inputmode="decimal" class="text-right" placeholder="0" :value="strTope" @input="strTope = enMiles($event); objParametros.short_limit = parseNumber(strTope)" :disabled="!isPuedeGuardar">
                <small class="fs-22 text-black-light">Lo más que puede faltar en un recibo. Si falta más, no se guarda.</small>
            </div>
        </div>
    </section>

    <section class="border border-radius p-2 mt-2">
        <div class="d-flex justify-between align-items-center flex-wrap gap-2">
            <div>
                <h3 class="m-0 fs-3 fw-bold text-black-light">
                    Cajas
                    <span class="badge badge-success ms-1">{{ intCajasActivas }} {{ intCajasActivas == 1 ? 'activa' : 'activas' }}</span>
                    <span v-if="intCajasInactivas" class="badge badge-danger ms-1">{{ intCajasInactivas }} {{ intCajasInactivas == 1 ? 'inactiva' : 'inactivas' }}</span>
                </h3>
                <p class="fs-22 text-black-light m-0">
                    El recibo de caja propone la caja principal, y las pantallas que no permiten elegir caja usan su cuenta.
                    Una caja guardada no se borra: se inactiva y deja de aparecer en el recibo de caja.
                </p>
            </div>
            <button v-if="isPuedeGuardar" type="button" class="btn btn-white btn-primary-hover d-flex align-items-center" @click="agregarCaja()">
                <span>Agregar caja</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"/></svg>
            </button>
        </div>
        <div class="table-responsive mt-2" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th style="width: 30%;">Nombre</th>
                        <th>Cuenta contable</th>
                        <th style="width: 12%;">Estado</th>
                        <th style="width: 16%;"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(caja, index) in objParametros.cash_boxes" :key="caja.key" :class="{ 'bg-green-cyan': caja.is_primary }">
                        <td :class="{ 'opacity-50': !caja.is_active }">
                            <input type="text" class="w-100 p-1 border border-radius" :class="{ 'border-danger': errorCaja(caja, 'name') }" maxlength="100" v-model="caja.name" placeholder="Nombre de la caja" :ref="'nombreCaja' + caja.key" :disabled="!isPuedeGuardar">
                            <div class="d-flex gap-1 mt-1">
                                <span v-if="caja.is_primary" class="badge badge-success">Principal</span>
                                <span v-if="caja.id === null" class="badge badge-primary">Nueva</span>
                            </div>
                            <small v-if="errorCaja(caja, 'name')" class="fs-22 text-danger">{{ errorCaja(caja, 'name') }}</small>
                        </td>
                        <td :class="{ 'opacity-50': !caja.is_active }">
                            <div class="d-flex align-items-center">
                                <input type="text" class="w-30 me-1 p-1 border border-radius text-center" :class="{ colordobleclik: isPuedeGuardar, 'border-danger': errorCaja(caja, 'account') }" :title="isPuedeGuardar ? 'Clic para buscar la cuenta' : ''" placeholder="Buscar..." :value="caja.account" @click="abrirCuentas(index)" readonly :disabled="!isPuedeGuardar">
                                <span class="text-truncate" :title="caja.account_name">{{ caja.account_name || (caja.account ? 'No está en el plan de cuentas' : '') }}</span>
                            </div>
                            <small v-if="errorCaja(caja, 'account')" class="fs-22 text-danger">{{ errorCaja(caja, 'account') }}</small>
                        </td>
                        <td>
                            <div class="d-flex justify-center align-items-center gap-2">
                                <label :for="'cajaActiva' + caja.key" class="form-switch flex-shrink-0" style="width: 4rem;" :title="caja.is_primary ? 'La caja principal no se puede inactivar' : (caja.is_active ? 'Inactivar' : 'Activar')">
                                    <input type="checkbox" :id="'cajaActiva' + caja.key" v-model="caja.is_active" :disabled="!isPuedeGuardar || caja.is_primary">
                                    <span></span>
                                </label>
                                <span>{{ caja.is_active ? 'Activa' : 'Inactiva' }}</span>
                            </div>
                        </td>
                        <td>
                            <div v-if="isPuedeGuardar" class="d-flex justify-end gap-1">
                                <button v-if="!caja.is_primary && caja.is_active" type="button" class="btn btn-white btn-primary-hover btn-sm text-nowrap" title="Usar esta caja como principal" @click="marcarPrincipal(index)">Hacer principal</button>
                                <button v-if="caja.id === null" type="button" class="btn btn-white btn-danger-hover btn-sm" title="Quitar la caja que aún no se ha guardado" @click="quitarCaja(index)"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg></button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="isCargado && !objParametros.cash_boxes.length">
                        <td colspan="4" class="text-center p-3">
                            No hay cajas. <span v-if="isPuedeGuardar">Use <b>Agregar caja</b> para registrar la caja donde se recauda en efectivo.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-if="strErrorCajas" class="text-danger fw-normal m-0">{{ strErrorCajas }}</p>
    </section>
<?php footerAdmin($data); ?>
