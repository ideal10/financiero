<?php headerAdmin($data); ?>
    <section class="border border-radius p-2" style="max-width: 720px;">
        <div class="d-flex justify-between align-items-center flex-wrap gap-2">
            <div>
                <h3 class="m-0 fs-3 fw-bold text-black-light">
                    Niveles cuentas NICSP
                    <span v-if="isCargado" class="badge badge-success ms-1">{{ arrNiveles.length }} {{ arrNiveles.length == 1 ? 'nivel' : 'niveles' }}</span>
                </h3>
                <p class="fs-22 text-black-light m-0">
                    Cada nivel agrega sus dígitos al código de la cuenta; la posición es el largo del código en ese nivel.
                    Solo se puede quitar el último nivel.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <estado-formulario v-if="isPuedeGuardar" modo="edicion" :cambios="hayCambios"></estado-formulario>
                <button v-if="isPuedeGuardar" type="button" class="btn btn-white btn-primary-hover d-flex align-items-center" @click="agregarNivel()">
                    <span>Agregar nivel</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"/></svg>
                </button>
            </div>
        </div>
        <div class="table-responsive mt-2" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th style="width: 20%;">Nivel</th>
                        <th>Dígitos</th>
                        <th style="width: 20%;">Posición</th>
                        <th style="width: 15%;"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(nivel, index) in arrNiveles" :key="nivel.key" class="text-center">
                        <td>{{ index + 1 }}</td>
                        <td>
                            <input type="text" inputmode="numeric" maxlength="2" class="w-50 p-1 border border-radius text-center"
                                :class="{ 'border-danger': errorNivel(nivel) }" v-model="nivel.digits"
                                @input="nivel.digits = nivel.digits.replace(/\D/g, '')" :ref="'digitos' + nivel.key" :disabled="!isPuedeGuardar">
                            <small v-if="errorNivel(nivel)" class="d-block fs-22 text-danger">{{ errorNivel(nivel) }}</small>
                        </td>
                        <td>{{ arrPosiciones[index] }}</td>
                        <td>
                            <button v-if="isPuedeGuardar && index == arrNiveles.length - 1" type="button" class="btn btn-white btn-danger-hover btn-sm" title="Quitar el último nivel" @click="quitarNivel()"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg></button>
                        </td>
                    </tr>
                    <tr v-if="isCargado && !arrNiveles.length">
                        <td colspan="4" class="text-center p-3">
                            No hay niveles. <span v-if="isPuedeGuardar">Use <b>Agregar nivel</b> para definirlos.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
<?php footerAdmin($data); ?>
