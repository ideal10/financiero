<?php
/**
 * The form of Crear and Editar: the third party's information and its bank
 * accounts, with the window to pick a bank.
 */
?>
    <div v-show="blnModalBanco" class="modal">
        <div class="modal-dialog modal-lm">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Listado de bancos</h5>
                    <button type="button" @click="blnModalBanco = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" v-model="strBuscarBanco" placeholder="Código o nombre del banco">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Código</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="banco in bancosFiltrados" :key="banco.code" class="cursor-pointer" title="Doble clic para escoger el banco" @dblclick="elegirBanco(banco)">
                                    <td class="text-center">{{ banco.code }}</td>
                                    <td>{{ banco.name }}</td>
                                </tr>
                                <tr v-if="!bancosFiltrados.length">
                                    <td colspan="2" class="text-center">No se encontraron bancos.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-between align-items-center" style="margin: 4px 0;">
        <p class="ms-2 m-0">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
        <estado-formulario v-if="!blnBloqueado" :modo="intId ? 'edicion' : 'creacion'" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="nav-tabs bg-white p-1">
        <div class="nav-item" :class="strTab == 'tercero' ? 'active' : ''" @click="strTab = 'tercero'">Información tercero</div>
        <div class="nav-item" :class="strTab == 'bancos' ? 'active' : ''" @click="strTab = 'bancos'">Información bancaria ({{ objForm.accounts.length }})</div>
    </div>

    <fieldset :disabled="blnBloqueado" style="border: 0; padding: 0; margin: 0; min-width: 0;">
    <div v-show="strTab == 'tercero'">
        <h2 class="titulos m-0">{{ intId ? 'Editar tercero' : 'Creación de tercero' }}</h2>
        <div class="d-flex align-items-end">
            <div class="form-control">
                <label class="form-label">Tipo persona<span v-if="!intId" class="text-danger fw-bolder">*</span>:</label>
                <select v-if="!intId" v-model="objForm.personType" @change="cambiarPersona()">
                    <option :value="0">Seleccione</option>
                    <option v-for="tipo in arrTiposPersona" :key="tipo.id" :value="tipo.id">{{ tipo.name }}</option>
                </select>
                <input v-else type="text" :value="strTipoPersona" disabled>
            </div>
            <div class="form-control">
                <label class="form-label">Régimen<span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objForm.regime">
                    <option :value="0">Seleccione</option>
                    <option v-for="regimen in arrRegimenes" :key="regimen.id" :value="regimen.id">{{ regimen.name }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label">Tipo documento<span v-if="!intId" class="text-danger fw-bolder">*</span>:</label>
                <select v-if="!intId" v-model="objForm.documentType" @change="validarDocumento()">
                    <option :value="0">Seleccione</option>
                    <option v-for="tipo in tiposDocumento" :key="tipo.id" :value="tipo.id">{{ tipo.name }}</option>
                </select>
                <input v-else type="text" :value="strTipoDocumento" disabled>
            </div>
            <div class="form-control">
                <label class="form-label">Documento<span v-if="!intId" class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-center" v-model="objForm.document" @change="validarDocumento()" :disabled="intId > 0" inputmode="numeric" maxlength="15" placeholder="Sin puntos ni dígito de verificación">
            </div>
            <div class="form-control w-15">
                <label class="form-label">DV:</label>
                <input type="text" class="text-center" :value="objForm.checkDigit" disabled>
            </div>
            <div v-if="intId" class="form-control w-15">
                <label class="form-label">Estado:</label>
                <span :class="['badge', strEstado == 'S' ? 'badge-success' : 'badge-danger']">{{ strEstado == 'S' ? 'Activo' : 'Desactivado' }}</span>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Primer nombre<span v-if="!esJuridica" class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="objForm.firstName" :disabled="esJuridica" maxlength="50">
            </div>
            <div class="form-control">
                <label class="form-label">Segundo nombre:</label>
                <input type="text" v-model="objForm.middleName" :disabled="esJuridica" maxlength="50">
            </div>
            <div class="form-control">
                <label class="form-label">Primer apellido<span v-if="!esJuridica" class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="objForm.surname" :disabled="esJuridica" maxlength="50">
            </div>
            <div class="form-control">
                <label class="form-label">Segundo apellido:</label>
                <input type="text" v-model="objForm.secondSurname" :disabled="esJuridica" maxlength="50">
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Razón social<span v-if="esJuridica" class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="objForm.companyName" :disabled="!esJuridica" maxlength="200">
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Dirección<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="objForm.address" maxlength="100">
            </div>
            <div class="form-control w-25">
                <label class="form-label">Teléfono:</label>
                <input type="text" v-model="objForm.phone" inputmode="tel" maxlength="50">
            </div>
            <div class="form-control w-25">
                <label class="form-label">Celular:</label>
                <input type="text" v-model="objForm.mobile" inputmode="tel" maxlength="50">
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">E-mail<span class="text-danger fw-bolder">*</span>:</label>
                <input type="email" v-model="objForm.email" placeholder="usuario@dominio.com" maxlength="80">
            </div>
            <div class="form-control">
                <label class="form-label">Página web:</label>
                <input type="text" v-model="objForm.website" maxlength="80">
            </div>
        </div>
        <div class="d-flex align-items-end">
            <div class="form-control">
                <label class="form-label">Departamento<span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objForm.department" @change="objForm.municipality = ''">
                    <option value="">Seleccione</option>
                    <option v-for="departamento in arrDepartamentos" :key="departamento.code" :value="departamento.code">{{ departamento.name }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label">Municipio<span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objForm.municipality">
                    <option value="">Seleccione</option>
                    <option v-for="municipio in municipios" :key="municipio.code" :value="municipio.code">{{ municipio.name }}</option>
                </select>
            </div>
            <div class="form-control" style="width: auto; flex-shrink: 0;">
                <label class="form-label text-nowrap">Tipo tercero<span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex align-items-center" style="gap: 12px; height: 1.8rem;">
                    <label class="d-flex align-items-center text-nowrap" style="gap: 4px;"><input type="checkbox" v-model="objForm.isTaxpayer"> Contribuyente</label>
                    <label class="d-flex align-items-center text-nowrap" style="gap: 4px;"><input type="checkbox" v-model="objForm.isSupplier"> Proveedor</label>
                    <label class="d-flex align-items-center text-nowrap" style="gap: 4px;"><input type="checkbox" v-model="objForm.isEmployee"> Empleado</label>
                </div>
            </div>
        </div>
    </div>

    <div v-show="strTab == 'bancos'">
        <h2 class="titulos m-0">Cuentas bancarias</h2>
        <div class="d-flex align-items-end">
            <div class="form-control w-25">
                <label class="form-label">Tipo de cuenta<span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objCuenta.type">
                    <option value="">Seleccione</option>
                    <option value="Ahorros">Ahorros</option>
                    <option value="Corriente">Corriente</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label">Banco<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="colordobleclik" title="Doble clic para escoger el banco" :value="objCuenta.bank_name" @dblclick="abrirBancos()" readonly>
            </div>
            <div class="form-control">
                <label class="form-label">Número de cuenta<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" v-model="objCuenta.number" inputmode="numeric" maxlength="20" placeholder="Sin puntos ni guiones">
            </div>
            <div class="form-control" style="width: auto; flex-shrink: 0;">
                <button type="button" class="btn btn-primary text-nowrap" @click="agregarCuenta()">Agregar cuenta</button>
            </div>
        </div>
        <div class="table-responsive" style="height: auto;">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th style="width: 20%;">Tipo cuenta</th>
                        <th>Banco</th>
                        <th style="width: 25%;">Número de cuenta</th>
                        <th style="width: 1%;"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(cuenta, index) in objForm.accounts" :key="index">
                        <td class="text-center">{{ cuenta.type }}</td>
                        <td>{{ cuenta.bank_code }} - {{ cuenta.bank_name }}</td>
                        <td class="text-center">{{ cuenta.number }}</td>
                        <td class="text-center"><button type="button" class="btn btn-danger btn-sm m-1" @click="objForm.accounts.splice(index, 1)">Eliminar</button></td>
                    </tr>
                    <tr v-if="!objForm.accounts.length">
                        <td colspan="4" class="text-center">El tercero no tiene cuentas bancarias.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    </fieldset>
