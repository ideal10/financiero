<?php  headerAdmin($data); ?>
<style>
    .help-article img { max-width: 100%; height: auto; }
</style>
<input type="hidden" value="<?= htmlspecialchars($data['slug'], ENT_QUOTES, 'UTF-8') ?>" ref="ruta">
<div v-show="isModalAyudaBuscar" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar artículos</h5>
                <button type="button" @click="isModalAyudaBuscar=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por título o contenido" v-model="strBuscar" @keyup="getSearch()">
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Módulo</th>
                                <th>Título</th>
                                <th>Opciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index">
                                <td>{{data.module}}</td>
                                <td>{{data.title}}</td>
                                <td>
                                    <div class="d-flex gap-2 justify-center">
                                        <app-button color="primary" btn="buscar" @click="ver(data)"></app-button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="strBuscar.trim().length >= 2 && arrData.length == 0">
                                <td colspan="3" class="text-center">No se encontraron artículos.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="workstation d-flex flex-row vh-100">
    <div class="workstation-sidebar-horizontal w-50">
        <div class="workstation-filters">
            <div class="dropdown-container" v-for="(modulo,i) in arrModulos" :key="i">
                <button type="button" onclick="showDropdown(this)" class=" dropdown-item d-flex align-items-center justify-between w-100">
                    <span class="fw-bold text-left">{{modulo.name}}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                        <path d="M480-360 280-560h400L480-360Z"/>
                    </svg>
                </button>
                <div class="dropdown-content-submenu d-none w-100 ">
                    <ul class="border-none p-0">
                        <li class="dropdown-item d-flex align-items-center justify-between" v-for="(det,index) in modulo.articles">
                            <a class="w-100" :href="det.enlace">{{det.title}}</a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <app-button btn="filtro" class="d-flex justify-center" onclick="toggleWorkstation(this)"></app-button>
    <div class="workstation-display ms-5 me-5">
        <div v-if="strError != ''" class="mb-3">
            <p class="text-danger fw-bold">{{strError}}</p>
        </div>
        <div v-if="objAyuda.slug != ''">
            <p class="text-secondary mb-1">{{objAyuda.module}}</p>
            <h1 class="fs-4 mb-3">{{objAyuda.title}}</h1>
            <div class="help-article" v-html="objAyuda.html"></div>
        </div>
        <div v-else>
            <h1>Ayuda</h1>
            <p>Aquí podrá encontrar los artículos que explican paso a paso cómo usar las funcionalidades del sistema,
                entre otras utilidades, para su correcta operación.<br>
                En la barra lateral encontrará los artículos por módulo. Si lo necesita, puede buscar los artículos con el botón de buscar.
            </p>
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>
