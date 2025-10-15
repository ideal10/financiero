<?php  headerAdmin($data); ?>
<div class="d-flex">
    <div class="w-25">
        <div class="mb-3 uploadImg">
            <img :src="strImagenUrl">
            <label for="strImagen"><a class="btn btn-primary w-100">Cargar imagen</a></label>
            <input class="d-none" type="file" id="strImagen" @change="uploadImagen"  accept="image/*"> 
        </div>
    </div>
    <div class="w-75">
        <div class="d-flex">
            
            <div class="w-50 d-flex">
                <div class="form-control">
                    <label class="form-label" for="">Código:</label>
                    <div class="d-flex">
                        <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                        <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
                        <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                    </div>
                </div>
                <div class="form-control">
                    <label class="form-label">Estado:</label>
                    <span :class="[intEstado == 1 ? 'badge-success' : 'badge-danger']"class="badge">{{ intEstado == 1 ? 'Activo' : 'Inactivo'}}</span>
                </div>
                <div class="form-control">
                    <label class="form-label">Nombre <span class="text-danger fw-bolder">*</span>:</label>
                    <input type="text" v-model="strNombre">
                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
                </div>
                <div class="form-control">
                    <label class="form-label">Usuario <span class="text-danger fw-bolder">*</span>:</label>
                    <input type="text" v-model="strUsuario">
                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.usuario" :key="index">{{data}}</li></ul>
                </div>
            </div>
            <div class="w-50">
                <div class="form-control">
                    <label class="form-label">CC/NIT <span class="text-danger fw-bolder">*</span>:</label>
                    <input type="text" v-model="strDocumento">
                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
                </div>
            </div>
        </div>
        <div class="d-flex">
            <div class="w-50 d-flex">
                <div class="form-control">
                    <label class="form-label">Correo <span class="text-danger fw-bolder">*</span>:</label>
                    <input type="email" v-model="strCorreo">
                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.correo" :key="index">{{data}}</li></ul>
                </div>
                <div class="form-control">
                    <label class="form-label">Perfil <span class="text-danger fw-bolder">*</span>:</label>
                    <select v-model="intPerfil" @change="getPermisos()">
                        <option value="">Seleccione</option>
                        <option v-for="(data,index) in arrPerfiles" :key="index" :value="data.id">{{data.nombre}}</option>
                    </select>
                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.perfil" :key="index">{{data}}</li></ul>
                </div>
            </div>
            <div class="w-50 d-flex">
                <div class="form-control">
                    <label class="form-label">Contraseña <span class="text-danger fw-bolder">*</span>:</label>
                    <input type="password" v-model="strContrasena">
                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.contrasena" :key="index">{{data}}</li></ul>
                </div>
                <div class="form-control">
                    <label class="form-label">Estado <span class="text-danger fw-bolder">*</span>:</label>
                    <select v-model="intEstado">
                        <option value="1">Activo</option>
                        <option value="2">Inactivo</option>
                    </select>
                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.estado" :key="index">{{data}}</li></ul>
                </div>
            </div>
        </div>
    </div>
</div>
<h2 class="titulos m-0 mt-2">Asignar permisos</h2>
<div class="table-responsive overflow-auto" style="height:45vh">
    <table class="table fw-normal">
        <thead>
            <tr class="text-center bg-blue-light fw-bold">
                <th style="width:20%">Nombre</th>
                <th style="width:20%">Leer</th>
                <th style="width:20%">Crear</th>
                <th style="width:20%">Actualizar</th>
                <th style="width:20%">Eliminar</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="fw-bold">Todo</td>
                <td style="width:20%">
                    <div class="d-flex justify-center align-items-center">
                        <label for="labelCheckTodoR" class="form-switch">
                            <input type="checkbox" @change="setPermisos('todo')" v-model="arrPermisos.r" id="labelCheckTodoR">
                            <span></span>
                        </label>
                    </div>
                </td>
                <td style="width:20%">
                    <div class="d-flex justify-center align-items-center">
                        <label for="labelCheckTodoW" class="form-switch">
                            <input type="checkbox" @change="setPermisos('todo')" v-model="arrPermisos.w" id="labelCheckTodoW">
                            <span></span>
                        </label>
                    </div>
                </td>
                <td style="width:20%">
                    <div class="d-flex justify-center align-items-center">
                        <label for="labelCheckTodoU" class="form-switch">
                            <input type="checkbox" @change="setPermisos('todo')" v-model="arrPermisos.u" id="labelCheckTodoU">
                            <span></span>
                        </label>
                    </div>
                </td>
                <td style="width:20%">
                    <div class="d-flex justify-center align-items-center">
                        <label for="labelCheckTodoD" class="form-switch">
                            <input type="checkbox" @change="setPermisos('todo')" v-model="arrPermisos.d" id="labelCheckTodoD">
                            <span></span>
                        </label>
                    </div>
                </td>
            </tr>
            <tr v-for="(modulo,id) in arrPermisos.data" :key="id" >
                <td colspan="5">
                    <table class="table fw-normal">
                        <tbody>
                            <tr class="bg-blue-light">
                                <td style="width:20%" class="fw-bold">{{modulo.nombre}}</td>
                                <td style="width:20%">
                                    <div class="d-flex justify-center align-items-center">
                                        <label :for="'labelCheckModuloR'+modulo.id+modulo.etiqueta" class="form-switch">
                                            <input type="checkbox" :id="'labelCheckModuloR'+modulo.id+modulo.etiqueta"
                                            v-model="modulo.r" @change="setPermisos('modulo',modulo)">
                                            <span></span>
                                        </label>
                                    </div>
                                </td>
                                <td style="width:20%">
                                    <div class="d-flex justify-center align-items-center">
                                        <label :for="'labelCheckModuloW'+modulo.id+modulo.etiqueta" class="form-switch">
                                            <input type="checkbox" :id="'labelCheckModuloW'+modulo.id+modulo.etiqueta"
                                            v-model="modulo.w" @change="setPermisos('modulo',modulo)">
                                            <span></span>
                                        </label>
                                    </div>
                                </td>
                                <td style="width:20%">
                                    <div class="d-flex justify-center align-items-center">
                                        <label :for="'labelCheckModuloU'+modulo.id+modulo.etiqueta" class="form-switch">
                                            <input type="checkbox" :id="'labelCheckModuloU'+modulo.id+modulo.etiqueta"
                                            v-model="modulo.u" @change="setPermisos('modulo',modulo)">
                                            <span></span>
                                        </label>
                                    </div>
                                </td>
                                <td style="width:20%">
                                    <div class="d-flex justify-center align-items-center">
                                        <label :for="'labelCheckModuloD'+modulo.id+modulo.etiqueta" class="form-switch">
                                            <input type="checkbox" :id="'labelCheckModuloD'+modulo.id+modulo.etiqueta"
                                            v-model="modulo.d" @change="setPermisos('modulo',modulo)">
                                            <span></span>
                                        </label>
                                    </div>
                                </td>
                            </tr>
                            <!-- Niveles ligados al módulo -->
                            <tr class="bg-blue-water" v-show="modulo.niveles.data.length > 0">
                                <td><div class="ps-1 fw-bold">Niveles</div></td>
                                <td style="width:20%">
                                    <div class="d-flex justify-center align-items-center">
                                        <label :for="'labelCheckNivelTodoR'+modulo.id+modulo.etiqueta" class="form-switch">
                                            <input type="checkbox" :id="'labelCheckNivelTodoR'+modulo.id+modulo.etiqueta"
                                            v-model="modulo.niveles.r" @change="setPermisos('niveles',modulo.niveles)">
                                            <span></span>
                                        </label>
                                    </div>
                                </td>
                                <td style="width:20%">
                                    <div class="d-flex justify-center align-items-center">
                                        <label :for="'labelCheckNivelTodoW'+modulo.id+modulo.etiqueta" class="form-switch">
                                            <input type="checkbox" :id="'labelCheckNivelTodoW'+modulo.id+modulo.etiqueta"
                                            v-model="modulo.niveles.w" @change="setPermisos('niveles',modulo.niveles)">
                                            <span></span>
                                        </label>
                                    </div>
                                </td>
                                <td style="width:20%">
                                    <div class="d-flex justify-center align-items-center">
                                        <label :for="'labelCheckNivelTodoU'+modulo.id+modulo.etiqueta" class="form-switch">
                                            <input type="checkbox" :id="'labelCheckNivelTodoU'+modulo.id+modulo.etiqueta"
                                            v-model="modulo.niveles.u" @change="setPermisos('niveles',modulo.niveles)">
                                            <span></span>
                                        </label>
                                    </div>
                                </td>
                                <td style="width:20%">
                                    <div class="d-flex justify-center align-items-center">
                                        <label :for="'labelCheckNivelTodoD'+modulo.id+modulo.etiqueta" class="form-switch">
                                            <input type="checkbox" :id="'labelCheckNivelTodoD'+modulo.id+modulo.etiqueta"
                                            v-model="modulo.niveles.d" @change="setPermisos('niveles',modulo.niveles)">
                                            <span></span>
                                        </label>
                                    </div>
                                </td>
                            </tr>
                            <tr v-for="(nivel,id) in modulo.niveles.data" :key="id">
                                <td colspan="5">
                                    <table class="table fw-normal">
                                        <tbody>
                                            <tr>
                                                <td style="width:20%"><div class="ps-1 fw-bold">{{nivel.nombre}}</div></td>
                                                </td>
                                                <td style="width:20%">
                                                    <div class="d-flex justify-center align-items-center">
                                                        <label :for="'labelCheckNivelR'+nivel.id+modulo.etiqueta+nivel.etiqueta" class="form-switch">
                                                            <input type="checkbox" :id="'labelCheckNivelR'+nivel.id+modulo.etiqueta+nivel.etiqueta"
                                                            v-model="nivel.r" @change="setPermisos('nivel',nivel)">
                                                            <span></span>
                                                        </label>
                                                    </div>
                                                </td>
                                                <td style="width:20%">
                                                    <div class="d-flex justify-center align-items-center">
                                                        <label :for="'labelCheckNivelW'+nivel.id+modulo.etiqueta+nivel.etiqueta" class="form-switch">
                                                            <input type="checkbox" :id="'labelCheckNivelW'+nivel.id+modulo.etiqueta+nivel.etiqueta"
                                                            v-model="nivel.w" @change="setPermisos('nivel',nivel)">
                                                            <span></span>
                                                        </label>
                                                    </div>
                                                </td>
                                                <td style="width:20%">
                                                    <div class="d-flex justify-center align-items-center">
                                                        <label :for="'labelCheckNivelU'+nivel.id+modulo.etiqueta+nivel.etiqueta" class="form-switch">
                                                            <input type="checkbox" :id="'labelCheckNivelU'+nivel.id+modulo.etiqueta+nivel.etiqueta"
                                                            v-model="nivel.u" @change="setPermisos('nivel',nivel)">
                                                            <span></span>
                                                        </label>
                                                    </div>
                                                </td>
                                                <td style="width:20%">
                                                    <div class="d-flex justify-center align-items-center">
                                                        <label :for="'labelCheckNivelD'+nivel.id+modulo.etiqueta+nivel.etiqueta" class="form-switch">
                                                            <input type="checkbox" :id="'labelCheckNivelD'+nivel.id+modulo.etiqueta+nivel.etiqueta"
                                                            v-model="nivel.d" @change="setPermisos('nivel',nivel)">
                                                            <span></span>
                                                        </label>
                                                    </div>
                                                </td>
                                            </tr>
                                            <!-- Opciones ligados directamente al nivel -->
                                            <!-- <tr class="bg-blue-light" v-if="nivel.opciones.data.length > 0"><td colspan="5"><div class="ps-2">Opciones</div></td></tr> -->
                                            <tr v-for="(opcion,id) in nivel.opciones.data" :key="id">
                                                <td style="width:20%"><div class="ps-2">{{opcion.nombre}}</div></td>
                                                </td>
                                                <td style="width:20%">
                                                    <div class="d-flex justify-center align-items-center">
                                                        <label :for="'labelCheckOpcionR'+opcion.id+nivel.etiqueta+opcion.etiqueta" class="form-switch">
                                                            <input type="checkbox" :id="'labelCheckOpcionR'+opcion.id+nivel.etiqueta+opcion.etiqueta"
                                                            v-model="opcion.r">
                                                            <span></span>
                                                        </label>
                                                    </div>
                                                </td>
                                                <td style="width:20%">
                                                    <div class="d-flex justify-center align-items-center">
                                                        <label :for="'labelCheckOpcionW'+opcion.id+nivel.etiqueta+opcion.etiqueta" class="form-switch">
                                                            <input type="checkbox" :id="'labelCheckOpcionW'+opcion.id+nivel.etiqueta+opcion.etiqueta"
                                                            v-model="opcion.w">
                                                            <span></span>
                                                        </label>
                                                    </div>
                                                </td>
                                                <td style="width:20%">
                                                    <div class="d-flex justify-center align-items-center">
                                                        <label :for="'labelCheckOpcionU'+opcion.id+nivel.etiqueta+opcion.etiqueta" class="form-switch">
                                                            <input type="checkbox" :id="'labelCheckOpcionU'+opcion.id+nivel.etiqueta+opcion.etiqueta"
                                                            v-model="opcion.u">
                                                            <span></span>
                                                        </label>
                                                    </div>
                                                </td>
                                                <td style="width:20%">
                                                    <div class="d-flex justify-center align-items-center">
                                                        <label :for="'labelCheckOpcionD'+opcion.id+nivel.etiqueta+opcion.etiqueta" class="form-switch">
                                                            <input type="checkbox" :id="'labelCheckOpcionD'+opcion.id+nivel.etiqueta+opcion.etiqueta"
                                                            v-model="opcion.d">
                                                            <span></span>
                                                        </label>
                                                    </div>
                                                </td>
                                            </tr>
                                            <!-- Secciones y opciones ligados a la sección -->
                                            <tr v-for="(seccion,id) in nivel.secciones.data" :key="id">
                                                <td colspan="5">
                                                    <table class="table fw-normal">
                                                        <tbody>
                                                            <tr>
                                                                <td style="width:20%"><div class="ps-2 fw-bold">{{seccion.nombre}}</div></td>
                                                                </td>
                                                                <td style="width:20%">
                                                                    <div class="d-flex justify-center align-items-center">
                                                                        <label :for="'labelCheckSeccionR'+seccion.id+nivel.etiqueta+seccion.etiqueta" class="form-switch">
                                                                            <input type="checkbox" :id="'labelCheckSeccionR'+seccion.id+nivel.etiqueta+seccion.etiqueta"
                                                                            v-model="seccion.r" @change="setPermisos('seccion',seccion)">
                                                                            <span></span>
                                                                        </label>
                                                                    </div>
                                                                </td>
                                                                <td style="width:20%">
                                                                    <div class="d-flex justify-center align-items-center">
                                                                        <label :for="'labelCheckSeccionW'+seccion.id+nivel.etiqueta+seccion.etiqueta" class="form-switch">
                                                                            <input type="checkbox" :id="'labelCheckSeccionW'+seccion.id+nivel.etiqueta+seccion.etiqueta"
                                                                            v-model="seccion.w" @change="setPermisos('seccion',seccion)">
                                                                            <span></span>
                                                                        </label>
                                                                    </div>
                                                                </td>
                                                                <td style="width:20%">
                                                                    <div class="d-flex justify-center align-items-center">
                                                                        <label :for="'labelCheckSeccionU'+seccion.id+nivel.etiqueta+seccion.etiqueta" class="form-switch">
                                                                            <input type="checkbox" :id="'labelCheckSeccionU'+seccion.id+nivel.etiqueta+seccion.etiqueta"
                                                                            v-model="seccion.u" @change="setPermisos('seccion',seccion)">
                                                                            <span></span>
                                                                        </label>
                                                                    </div>
                                                                </td>
                                                                <td style="width:20%">
                                                                    <div class="d-flex justify-center align-items-center">
                                                                        <label :for="'labelCheckSeccionD'+seccion.id+nivel.etiqueta+seccion.etiqueta" class="form-switch">
                                                                            <input type="checkbox" :id="'labelCheckSeccionD'+seccion.id+nivel.etiqueta+seccion.etiqueta"
                                                                            v-model="seccion.d" @change="setPermisos('seccion',seccion)">
                                                                            <span></span>
                                                                        </label>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                            <!-- <tr class="bg-blue-light" v-if="seccion.opciones.data.length > 0"><td colspan="5"><div class="ps-3">Opciones</div></td></tr> -->
                                                            <tr v-for="(opcion,id) in seccion.opciones.data" :key="id">
                                                                <td style="width:20%"><div class="ps-3">{{opcion.nombre}}</div></td>
                                                                </td>
                                                                <td style="width:20%">
                                                                    <div class="d-flex justify-center align-items-center">
                                                                        <label :for="'labelCheckSeccionOpcionR'+opcion.id+nivel.etiqueta+seccion.etiqueta+opcion.etiqueta" class="form-switch">
                                                                            <input type="checkbox" :id="'labelCheckSeccionOpcionR'+opcion.id+nivel.etiqueta+seccion.etiqueta+opcion.etiqueta"
                                                                            v-model="opcion.r">
                                                                            <span></span>
                                                                        </label>
                                                                    </div>
                                                                </td>
                                                                <td style="width:20%">
                                                                    <div class="d-flex justify-center align-items-center">
                                                                        <label :for="'labelCheckSeccionOpcionW'+opcion.id+nivel.etiqueta+seccion.etiqueta+opcion.etiqueta" class="form-switch">
                                                                            <input type="checkbox" :id="'labelCheckSeccionOpcionW'+opcion.id+nivel.etiqueta+seccion.etiqueta+opcion.etiqueta"
                                                                            v-model="opcion.w">
                                                                            <span></span>
                                                                        </label>
                                                                    </div>
                                                                </td>
                                                                <td style="width:20%">
                                                                    <div class="d-flex justify-center align-items-center">
                                                                        <label :for="'labelCheckSeccionOpcionU'+opcion.id+nivel.etiqueta+seccion.etiqueta+opcion.etiqueta" class="form-switch">
                                                                            <input type="checkbox" :id="'labelCheckSeccionOpcionU'+opcion.id+nivel.etiqueta+seccion.etiqueta+opcion.etiqueta"
                                                                            v-model="opcion.u">
                                                                            <span></span>
                                                                        </label>
                                                                    </div>
                                                                </td>
                                                                <td style="width:20%">
                                                                    <div class="d-flex justify-center align-items-center">
                                                                        <label :for="'labelCheckSeccionOpcionD'+opcion.id+nivel.etiqueta+seccion.etiqueta+opcion.etiqueta" class="form-switch">
                                                                            <input type="checkbox" :id="'labelCheckSeccionOpcionD'+opcion.id+nivel.etiqueta+seccion.etiqueta+opcion.etiqueta"
                                                                            v-model="opcion.d">
                                                                            <span></span>
                                                                        </label>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>