<?php  headerAdmin($data); ?>
<div class="mb-3 uploadImg">
    <img :src="strImagenUrl">
    <label for="strImagen"><a class="btn btn-primary w-100">Cargar imagen</a></label>
    <input class="d-none" type="file" id="strImagen" @change="uploadImagen"  accept="image/*"> 
</div>

<div class="d-flex">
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
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">CC/NIT:</label>
        <input type="text" :value="strDocumento" disabled>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label">Correo <span class="text-danger fw-bolder">*</span>:</label>
        <input type="email" v-model="strCorreo">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.correo" :key="index">{{data}}</li></ul>
    </div>
</div>
<div class="form-control">
    <label class="form-label">Contraseña:</label>
    <input type="password" v-model="strContrasena">
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.contrasena" :key="index">{{data}}</li></ul>
</div>
<?php footerAdmin($data); ?>