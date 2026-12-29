<?php
/**
 * CHIP > Marcar cuentas entidad recíproca. Datos y métodos:
 * assets/js/Informes/Contabilidad/chip_cuentas_reciprocas.js.
 *
 * @var array{puede_guardar: bool} $data
 */
headerAdmin(['seccion' => true] + $data);
?>
    <input type="hidden" ref="puedeGuardar" value="<?= $data['puede_guardar'] ? '1' : '0' ?>">
    <div class="barra-estado">
        <p class="nota-ayuda">Las cuentas que son operación recíproca con otra entidad. Los cambios quedan al guardar.</p>
        <estado-formulario v-if="isEditable && isCargado" modo="edicion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div v-if="isEditable" class="formulario-fila">
        <div class="form-control campo-sm">
            <label class="form-label" for="cuenta">Cuenta<span class="text-danger">*</span></label>
            <input type="text" id="cuenta" v-model="objNueva.account" autocomplete="off" @change="buscarNombres()" @dblclick="abrirCuentas()">
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-md btn-white" @click="abrirCuentas()">Buscar cuenta</button>
        </div>
        <div class="form-control campo-lg">
            <label class="form-label" for="nombreCuenta">Nombre de la cuenta</label>
            <input type="text" id="nombreCuenta" v-model="objNueva.accountName" readonly>
        </div>
        <div class="form-control campo-sm">
            <label class="form-label" for="entidad">Entidad</label>
            <input type="text" id="entidad" v-model="objNueva.entity" autocomplete="off" @change="buscarNombres()" @dblclick="abrirEntidades()">
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-md btn-white" @click="abrirEntidades()">Buscar entidad</button>
        </div>
        <div class="form-control campo-lg">
            <label class="form-label" for="nombreEntidad">Nombre de la entidad</label>
            <input type="text" id="nombreEntidad" v-model="objNueva.entityName" readonly>
        </div>
        <div class="form-control campo-sm">
            <label class="form-label" for="valor">Valor</label>
            <input type="text" id="valor" class="text-right" inputmode="decimal" :value="enPesos(objNueva.value)" @input="escribirValor($event, objNueva)" @keyup.enter="agregar()">
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-md btn-primary" :disabled="!isCargado" @click="agregar()">Agregar</button>
        </div>
    </div>

    <div v-show="isModalCuentas" class="modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Buscar cuentas</h5>
                    <button type="button" @click="isModalCuentas = false" class="btn btn-close" aria-label="Cerrar"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" ref="buscarCuenta" placeholder="Número o descripción" aria-label="Buscar cuenta" v-model="strBuscarCuenta">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead><tr class="text-center"><th style="width: 1%">Cuenta</th><th>Descripción</th><th style="width: 1%">Tipo</th><th style="width: 1%">Estado</th></tr></thead>
                            <tbody>
                                <tr v-for="cuenta in arrCuentasVisibles" :key="cuenta.code" :class="{ 'cursor-pointer': cuenta.code.length === 6, 'fw-bold': cuenta.code.length < 6 }" :tabindex="cuenta.code.length === 6 ? 0 : -1" @click="elegirCuenta(cuenta)" @keydown.enter="elegirCuenta(cuenta)">
                                    <td>{{ cuenta.code }}</td>
                                    <td>{{ cuenta.name }}</td>
                                    <td>{{ cuenta.type }}</td>
                                    <td class="text-center">{{ cuenta.state }}</td>
                                </tr>
                                <tr v-if="!arrCuentasVisibles.length"><td colspan="4" class="text-center">No se encontraron cuentas.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-if="arrCuentasFiltradas.length > arrCuentasVisibles.length" class="celda-secundaria">Se muestran {{ arrCuentasVisibles.length }} de {{ arrCuentasFiltradas.length }}: escriba más para encontrar la suya.</p>
                </div>
            </div>
        </div>
    </div>
    <div v-show="isModalEntidades" class="modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Buscar entidad</h5>
                    <button type="button" @click="isModalEntidades = false" class="btn btn-close" aria-label="Cerrar"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" ref="buscarEntidad" placeholder="Documento o nombre" aria-label="Buscar entidad" v-model="strBuscarEntidad">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead><tr class="text-center"><th style="width: 1%">Entidad</th><th style="width: 1%">NIT</th><th style="width: 1%">CV</th><th>Nombre</th></tr></thead>
                            <tbody>
                                <tr v-for="entidad in arrEntidadesVisibles" :key="entidad.code + '-' + entidad.nit" class="cursor-pointer" tabindex="0" @click="elegirEntidad(entidad)" @keydown.enter="elegirEntidad(entidad)">
                                    <td>{{ entidad.code }}</td>
                                    <td>{{ entidad.nit }}</td>
                                    <td class="text-center">{{ entidad.check }}</td>
                                    <td class="text-uppercase">{{ entidad.name }}</td>
                                </tr>
                                <tr v-if="!arrEntidadesVisibles.length"><td colspan="4" class="text-center">No hay coincidencias en la búsqueda.</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <p v-if="arrEntidadesFiltradas.length > arrEntidadesVisibles.length" class="celda-secundaria">Se muestran {{ arrEntidadesVisibles.length }} de {{ arrEntidadesFiltradas.length }}: escriba más para encontrar la suya.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="resumen-busqueda"><span aria-live="polite">{{ arrLineas.length }} {{ arrLineas.length === 1 ? 'cuenta recíproca' : 'cuentas recíprocas' }}</span></div>
    <div class="table-responsive">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Cuenta</th>
                    <th>Nombre cuenta</th>
                    <th style="width: 1%">Tercero</th>
                    <th>Nombre tercero</th>
                    <th style="width: 1%; min-width: 180px">Valor recíproca</th>
                    <th v-if="isEditable" style="width: 1%">Eliminar</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(linea, i) in arrLineas" :key="linea.clave">
                    <td class="text-nowrap">{{ linea.account }}</td>
                    <td>{{ linea.accountName }}</td>
                    <td class="text-nowrap">{{ linea.entity }}</td>
                    <td>{{ linea.entityName }}</td>
                    <td class="text-right text-nowrap">
                        <div v-if="isEditable" class="form-control p-0">
                            <input type="text" class="text-right" inputmode="decimal" :aria-label="'Valor de la cuenta ' + linea.account" :value="enPesos(linea.value)" @input="escribirValor($event, linea)">
                        </div>
                        <template v-else>{{ enPesos(linea.value) }}</template>
                    </td>
                    <td v-if="isEditable" class="text-center"><button type="button" class="btn btn-sm btn-danger" :aria-label="'Eliminar la cuenta ' + linea.account" @click="arrLineas.splice(i, 1)">Eliminar</button></td>
                </tr>
                <tr v-if="!arrLineas.length">
                    <td :colspan="isEditable ? 6 : 5" class="text-center">{{ isCargado ? 'No hay cuentas recíprocas.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
