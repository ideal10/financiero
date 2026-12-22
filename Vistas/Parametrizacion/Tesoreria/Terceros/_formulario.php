<?php
/**
 * El formulario de Crear y de Editar, como los de Presupuesto: los datos en
 * pasos, a la derecha el resumen con lo que falta para guardar y debajo las
 * cuentas bancarias. Al editar, la identificación no cambia. Sin permiso de
 * editar se ve todo, pero solo para consultar. Datos y métodos:
 * assets/js/Parametrizacion/Tesoreria/Terceros/terceros_formulario.js.
 */
$editable = $data['editable'];
?>
            <div class="paneles-formulario<?= $editable ? '' : ' paneles-formulario--uno' ?>">
<?php if ($editable) { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del tercero</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Identificación</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <label class="form-label" for="tipoPersona">Tipo de persona<span class="text-danger">*</span></label>
                            <select id="tipoPersona" v-if="!intId" v-model="objForm.personType" @change="cambiarPersona()">
                                <option :value="0">Seleccione</option>
                                <option v-for="tipo in arrTiposPersona" :key="tipo.id" :value="tipo.id">{{ tipo.name }}</option>
                            </select>
                            <input id="tipoPersona" v-else type="text" :value="nombrePersona" disabled>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="tipoDocumento">Tipo de documento<span class="text-danger">*</span></label>
                            <select id="tipoDocumento" v-if="!intId" v-model="objForm.documentType" :disabled="!objForm.personType" @change="validarDocumento()">
                                <option :value="0">{{ objForm.personType ? 'Seleccione' : 'Elija primero el tipo de persona' }}</option>
                                <option v-for="tipo in tiposDocumento" :key="tipo.id" :value="tipo.id">{{ tipo.name }}</option>
                            </select>
                            <input id="tipoDocumento" v-else type="text" :value="nombreDocumento" disabled>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="regimen">Régimen<span class="text-danger">*</span></label>
                            <select id="regimen" v-model="objForm.regime">
                                <option :value="0">Seleccione</option>
                                <option v-for="regimen in arrRegimenes" :key="regimen.id" :value="regimen.id">{{ regimen.name }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-doble">
                            <label class="form-label" for="documento">Documento<span class="text-danger">*</span></label>
                            <input type="text" id="documento" class="text-center" v-model.trim="objForm.document" :disabled="intId > 0" inputmode="numeric" maxlength="15" placeholder="Sin puntos ni dígito de verificación" @input="escribirDocumento()" @change="validarDocumento()">
                            <span v-if="strErrorDocumento" class="text-danger" role="alert">{{ strErrorDocumento }}</span>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="digito">Dígito de verificación</label>
                            <input type="text" id="digito" class="text-center" :value="objForm.checkDigit" placeholder="Solo NIT" disabled>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>{{ esJuridica ? 'Razón social' : 'Nombres y apellidos' }}</p>
                    <div class="panel-formulario__rejilla">
                        <div v-if="esJuridica" class="form-control campo-ancho">
                            <label class="form-label" for="razonSocial">Razón social<span class="text-danger">*</span></label>
                            <input type="text" id="razonSocial" v-model="objForm.companyName" maxlength="200">
                        </div>
                        <template v-else>
                            <div class="form-control">
                                <label class="form-label" for="nombre1">Primer nombre<span class="text-danger">*</span></label>
                                <input type="text" id="nombre1" v-model="objForm.firstName" maxlength="50">
                            </div>
                            <div class="form-control campo-doble">
                                <label class="form-label" for="nombre2">Segundo nombre</label>
                                <input type="text" id="nombre2" v-model="objForm.middleName" maxlength="50">
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="apellido1">Primer apellido<span class="text-danger">*</span></label>
                                <input type="text" id="apellido1" v-model="objForm.surname" maxlength="50">
                            </div>
                            <div class="form-control campo-doble">
                                <label class="form-label" for="apellido2">Segundo apellido</label>
                                <input type="text" id="apellido2" v-model="objForm.secondSurname" maxlength="50">
                            </div>
                        </template>
                    </div>

                    <p class="panel-formulario__paso"><span>3</span>Contacto y ubicación</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="direccion">Dirección<span class="text-danger">*</span></label>
                            <input type="text" id="direccion" v-model="objForm.address" maxlength="100">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="departamento">Departamento<span class="text-danger">*</span></label>
                            <select id="departamento" v-model="objForm.department" @change="objForm.municipality = ''">
                                <option value="">Seleccione</option>
                                <option v-for="departamento in arrDepartamentos" :key="departamento.code" :value="departamento.code">{{ departamento.name }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-doble">
                            <label class="form-label" for="municipio">Municipio<span class="text-danger">*</span></label>
                            <select id="municipio" v-model="objForm.municipality" :disabled="!objForm.department">
                                <option value="">{{ objForm.department ? 'Seleccione' : 'Elija primero el departamento' }}</option>
                                <option v-for="municipio in municipios" :key="municipio.code" :value="municipio.code">{{ municipio.name }}</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="telefono">Teléfono</label>
                            <input type="text" id="telefono" v-model="objForm.phone" inputmode="tel" maxlength="50">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="celular">Celular</label>
                            <input type="text" id="celular" v-model="objForm.mobile" inputmode="tel" maxlength="50">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="web">Página web</label>
                            <input type="text" id="web" v-model="objForm.website" maxlength="80">
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="email">E-mail<span class="text-danger">*</span></label>
                            <input type="email" id="email" v-model="objForm.email" placeholder="usuario@dominio.com" maxlength="80">
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>4</span>Tipo de tercero (uno o varios)</p>
                    <div class="panel-formulario__rejilla">
                        <div class="contrato-marcas campo-ancho" role="group" aria-label="Tipo de tercero">
                            <label v-for="(nombre, campo) in objTipos" :key="campo" class="contrato-marca" :for="campo"><span class="form-switch"><input type="checkbox" :id="campo" v-model="objForm[campo]"><span></span></span>{{ nombre }}</label>
                        </div>
                    </div>
                </section>
<?php } ?>

                <section class="panel-formulario<?= $editable ? ' rp-basico__resumen' : '' ?>">
                    <header class="panel-formulario__encabezado">
                        <h2><?= $editable ? 'Resumen' : 'Datos del tercero' ?></h2>
                        <span v-if="objForm.accounts.length" class="panel-formulario__contador">{{ objForm.accounts.length }} {{ objForm.accounts.length === 1 ? 'cuenta bancaria' : 'cuentas bancarias' }}</span>
                    </header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>{{ esJuridica ? 'Razón social' : 'Nombre' }}</dt><dd>{{ nombreTercero || '—' }}</dd></div>
                        <div><dt>{{ nombreDocumento || 'Documento' }}</dt><dd>{{ objForm.document || '—' }}{{ objForm.checkDigit !== '' ? '-' + objForm.checkDigit : '' }}</dd></div>
                        <div><dt>Tipo de persona</dt><dd>{{ nombrePersona || '—' }}</dd></div>
<?php if (! $editable) { ?>
                        <div><dt>Régimen</dt><dd>{{ nombreRegimen || '—' }}</dd></div>
                        <div><dt>Teléfono</dt><dd>{{ objForm.phone || '—' }}</dd></div>
                        <div><dt>Celular</dt><dd>{{ objForm.mobile || '—' }}</dd></div>
                        <div><dt>E-mail</dt><dd>{{ objForm.email || '—' }}</dd></div>
                        <div><dt>Página web</dt><dd>{{ objForm.website || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Dirección</dt><dd>{{ objForm.address || '—' }}</dd></div>
<?php } ?>
                        <div class="datos-rubro__completo"><dt>Ubicación</dt><dd>{{ nombreLugar || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Tipo de tercero</dt><dd>{{ nombreTipos || '—' }}</dd></div>
                    </dl>
<?php if ($editable) { ?>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">{{ intId ? 'Guardar cambios' : 'Guardar tercero' }}</button>
<?php } ?>
                </section>
            </div>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Cuentas bancarias <span class="panel-formulario__contador">{{ objForm.accounts.length }}</span></h2>
                </header>
<?php if ($editable) { ?>
                <div class="contrato-items__nuevo">
                    <div class="form-control">
                        <label class="form-label" for="cuentaTipo">Tipo de cuenta</label>
                        <select id="cuentaTipo" v-model="objCuenta.type">
                            <option value="">Seleccione</option>
                            <option value="Ahorros">Ahorros</option>
                            <option value="Corriente">Corriente</option>
                        </select>
                    </div>
                    <div class="form-control contrato-items__descripcion">
                        <label class="form-label" for="cuentaBanco">Banco</label>
                        <select id="cuentaBanco" v-model="objCuenta.bank_code">
                            <option value="">Seleccione</option>
                            <option v-for="banco in arrBancos" :key="banco.code" :value="banco.code">{{ banco.code }} - {{ banco.name }}</option>
                        </select>
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="cuentaNumero">Número de cuenta</label>
                        <input type="text" id="cuentaNumero" class="text-center" v-model.trim="objCuenta.number" inputmode="numeric" maxlength="20" placeholder="Sin puntos ni guiones" @keyup.enter="agregarCuenta()">
                    </div>
                    <button type="button" class="btn btn-primary" @click="agregarCuenta()">Agregar cuenta</button>
                </div>
                <span v-if="strErrorCuenta" class="text-danger" role="alert">{{ strErrorCuenta }}</span>
<?php } ?>
                <p v-if="!objForm.accounts.length" class="panel-formulario__vacio">El tercero no tiene cuentas bancarias.</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th class="text-nowrap" style="width: 1%">Tipo de cuenta</th>
                                <th>Banco</th>
                                <th class="text-nowrap" style="width: 1%">Número de cuenta</th>
<?php if ($editable) { ?>
                                <th style="width: 1%"></th>
<?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(cuenta, index) in objForm.accounts" :key="index">
                                <td class="text-center">{{ cuenta.type }}</td>
                                <td>{{ cuenta.bank_code }} - {{ cuenta.bank_name || 'el banco ya no existe' }}<?php if ($editable) { ?> <span v-if="!esCuentaValida(cuenta)" class="text-danger">Revísela: el banco está inactivo o el número no es de solo dígitos. Elimínela y agréguela de nuevo.</span><?php } ?></td>
                                <td class="text-center text-nowrap">{{ cuenta.number }}</td>
<?php if ($editable) { ?>
                                <td class="text-center"><button type="button" class="btn btn-danger btn-sm" @click="objForm.accounts.splice(index, 1)">Eliminar</button></td>
<?php } ?>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
