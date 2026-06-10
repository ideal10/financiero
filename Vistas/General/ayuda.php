<?php  headerAdmin($data); ?>

<div v-show="isModalAyudaBuscar" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"></h5>
                <button type="button" @click="isModalAyudaBuscar=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por nombre" v-model="strBuscar" @keyup="getSearch(1,'ayuda')">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina" @change="getSearch(1,'ayuda')">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="">Todo</option>
                        </select>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Módulo</th>
                                <th>Título</th>
                            </tr>
                        </thead>
                        <tbody>
                            
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","ayuda")?>
            </div>
        </div>
    </div>
</div>

<div v-show="isModalAyudaNuevo" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Crear artículo</h5>
                <button type="button" @click="isModalAyudaNuevo=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Módulo <span class="text-danger fw-bolder">*</span>:</label>
                        <select v-model="selectModulo">
                            <option value="">Seleccione</option>
                            <option v-for="(data,index) in arrModulos" :value ="data.id">{{data.nombre}}</option>
                        </select>
                        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.modulo" :key="index">{{data}}</li></ul>
                    </div>
                    <div class="form-control">
                        <label class="form-label">Título <span class="text-danger fw-bolder">*</span>:</label>
                        <input type="text" v-model="strTitulo">
                        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.titulo" :key="index">{{data}}</li></ul>
                    </div>
                </div>
                <div class="form-control">
                    <label class="form-label">Descripción <span class="text-danger fw-bolder">*</span>:</label>
                    <textarea id="strDescripcion" name="strDescripcion" rows="5"></textarea>
                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.descripcion" :key="index">{{data}}</li></ul>
                </div>
                <div class="d-flex justify-end mt-2">
                    <button type="button" @click="save()" class="btn btn-primary d-flex justify-between align-items-center">
                        Guardar
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path></svg>
                    </button>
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
                    <span class="fw-bold text-left">{{modulo.nombre}}</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                        <path d="M480-360 280-560h400L480-360Z"/>
                    </svg>
                </button>
                <div class="dropdown-content-submenu d-none w-100 ">
                    <ul class="border-none p-0">
                        <li class="dropdown-item" v-for="(det,index) in modulo.detalle">{{det.titulo}}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    <app-button btn="filtro" class="d-flex justify-center" onclick="toggleWorkstation(this)"></app-button>
    <div class="workstation-display ms-5 me-5">
        <h1 class="fs-4 mb-3">¿Lorem ipsum dolor, recusandae vel, velit voluptatem odio?</h1>
        <div>
            Lorem ipsum dolor sit amet consectetur adipisicing elit. Beatae adipisci nam totam veniam fugit iure nostrum repudiandae labore, culpa rem repellat unde quisquam deserunt praesentium doloremque provident? Magni, laborum possimus.
            Lorem ipsum dolor sit amet consectetur adipisicing elit. Beatae adipisci nam totam veniam fugit iure nostrum repudiandae labore, culpa rem repellat unde quisquam deserunt praesentium doloremque provident? Magni, laborum possimus.
            Lorem ipsum dolor sit amet consectetur adipisicing elit. Beatae adipisci nam totam veniam fugit iure nostrum repudiandae labore, culpa rem repellat unde quisquam deserunt praesentium doloremque provident? Magni, laborum possimus.
            Lorem ipsum dolor sit amet consectetur adipisicing elit. Beatae adipisci nam totam veniam fugit iure nostrum repudiandae labore, culpa rem repellat unde quisquam deserunt praesentium doloremque provident? Magni, laborum possimus.
            Lorem ipsum dolor sit amet consectetur adipisicing elit. Beatae adipisci nam totam veniam fugit iure nostrum repudiandae labore, culpa rem repellat unde quisquam deserunt praesentium doloremque provident? Magni, laborum possimus.
            Lorem ipsum dolor sit amet consectetur adipisicing elit. Beatae adipisci nam totam veniam fugit iure nostrum repudiandae labore, culpa rem repellat unde quisquam deserunt praesentium doloremque provident? Magni, laborum possimus.
            Lorem ipsum dolor sit amet consectetur adipisicing elit. Beatae adipisci nam totam veniam fugit iure nostrum repudiandae labore, culpa rem repellat unde quisquam deserunt praesentium doloremque provident? Magni, laborum possimus.
            Lorem ipsum dolor sit amet consectetur adipisicing elit. Beatae adipisci nam totam veniam fugit iure nostrum repudiandae labore, culpa rem repellat unde quisquam deserunt praesentium doloremque provident? Magni, laborum possimus.
            Lorem ipsum dolor sit amet consectetur adipisicing elit. Beatae adipisci nam totam veniam fugit iure nostrum repudiandae labore, culpa rem repellat unde quisquam deserunt praesentium doloremque provident? Magni, laborum possimus.
            Lorem ipsum dolor sit amet consectetur adipisicing elit. Beatae adipisci nam totam veniam fugit iure nostrum repudiandae labore, culpa rem repellat unde quisquam deserunt praesentium doloremque provident? Magni, laborum possimus.
        </div>
    </div>  
</div>

<?php footerAdmin($data); ?>