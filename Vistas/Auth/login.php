<?php headerAdmin($data); ?>

<div class="login-body d-flex flex-wrap">
    <div class="bg-primary h-100 w-40 position-relative overflow-hidden">
        <img class="img-cover h-100 w-100" src="<?=media()."/img/login.jpg"?>" alt="">
        <div class="d-flex justify-center align-items-center position-absolute top-0 start-0 h-100 w-100 p-5">
            <div class="w-75 d-flex flex-column align-items-center justify-center">
                <div class="d-flex justify-center mb-4 border border-primary border-rounded border-1 bg-white p-4 overflow-hidden" style="height:200px;width:200px;">
                    <img class="img-cover w-100" src="<?=media()?>/img/logo_ideal.jpeg" alt="">
                </div>
                <h1 class="text-center fw-bold flex-wrap text-white mb-3">Informacion Digital Estrategica Administrativa en Linea.</h1>
                <p class="text-white fs-3 text-center">Centraliza, controla y administra cada módulo desde un solo lugar</p>
            </div>
        </div>
    </div>
    <div class="d-flex align-items-center p-5 h-100 w-60">
        <form class="login-form p-5 w-100">
            <div class="d-flex justify-center">
                <div class="d-flex justify-center mb-4 bg-white p-4" style="height:150px;width:150px;">
                    <img class="img-cover w-100" src="<?=getRutaLogo()?>" alt="">
                </div>
            </div>
            <h2 class="text-center fs-3">BIENVENIDO A <?=$data['razon_social']?>!</h2>
            <p class="mb-0 mt-2 text-center" >Inicia sesión para acceder a nuestros módulos.</p>
            <div class="d-flex justify-center align-items-center mt-4 mb-3">
                <div class=" w-60">
                    <?php if (!empty($data['identity_error'])): ?>
                        <p class="text-danger fw-bold text-center"><?= htmlspecialchars((string) $data['identity_error'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php if (!empty($data['identity_provider'])): ?>
                        <div class="form-control fw-bold mb-3">
                            <a class="mt-2 btn btn-primary w-100 d-block text-center" href="<?= URL ?>/identity/login">Ingresar con IDEAL.10</a>
                        </div>
                        <p class="text-center mb-2" style="font-size:12px">o con su usuario y contraseña de Financiero</p>
                    <?php endif; ?>
                    <div class="form-control">
                        <label class="form-label m-0" for="">Nombre de usuario</label>
                        <div class="form-icon">
                            <span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M480-480q-66 0-113-47t-47-113q0-66 47-113t113-47q66 0 113 47t47 113q0 66-47 113t-113 47ZM160-160v-112q0-34 17.5-62.5T224-378q62-31 126-46.5T480-440q66 0 130 15.5T736-378q29 15 46.5 43.5T800-272v112H160Zm80-80h480v-32q0-11-5.5-20T700-306q-54-27-109-40.5T480-360q-56 0-111 13.5T260-306q-9 5-14.5 14t-5.5 20v32Zm240-320q33 0 56.5-23.5T560-640q0-33-23.5-56.5T480-720q-33 0-56.5 23.5T400-640q0 33 23.5 56.5T480-560Zm0-80Zm0 400Z"/></svg>
                            </span>
                            <input type="text" name="user" id="user" v-model="strUsuario" @keyup.enter="login">
                        </div>
                        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.usuario" :key="index">{{data}}</li></ul>
                    </div>
                    <div class="form-control">
                        <label class="form-label m-0" for="">Contraseña</label>
                        <div class="form-icon">
                            <span>
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M240-80q-33 0-56.5-23.5T160-160v-400q0-33 23.5-56.5T240-640h40v-80q0-83 58.5-141.5T480-920q83 0 141.5 58.5T680-720v80h40q33 0 56.5 23.5T800-560v400q0 33-23.5 56.5T720-80H240Zm0-80h480v-400H240v400Zm240-120q33 0 56.5-23.5T560-360q0-33-23.5-56.5T480-440q-33 0-56.5 23.5T400-360q0 33 23.5 56.5T480-280ZM360-640h240v-80q0-50-35-85t-85-35q-50 0-85 35t-35 85v80ZM240-160v-400 400Z"/></svg>
                            </span>
                            <input type="password" name="pass" id="pass" v-model="strContrasena" @keyup.enter="login">
                        </div>
                        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.contrasena" :key="index">{{data}}</li></ul>
                    </div>
                    <div class="form-control fw-bold mb-3">
                        <button class="mt-2 btn btn-primary w-100" type="button" @click="login()" @keyup.enter="login">Iniciar sesión</button>
                    </div>
                    <p class="text-center" style="font-size:12px">Este Software es propiedad de IDEAL 10 SAS, su uso debe ser autorizado.</p>
                </div>
            </div>
        </form>
    </div>
    
</div>
<?php footerAdmin($data); ?>
