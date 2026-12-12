<?php headerAdmin($data); ?>
<div>
    <div class="d-flex">
        <div class="form-control w-50">
            <label class="form-label m-0" for="">Número cuenta</label>
            <input type="search" v-model="txtSearchCuenta" @keyup.enter="getSearch()">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Nombre cuenta</label>
            <input type="search" v-model="txtSearchDescripcion" @keyup.enter="getSearch()">
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Naturaleza</label>
            <select v-model="selectSearchNaturaleza">
                <option value="">Todas</option>
                <option v-for="naturaleza in arrNaturalezas" :value="naturaleza">{{ naturaleza }}</option>
            </select>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Estado</label>
            <select v-model="selectSearchEstado">
                <option value="">Todos</option>
                <option v-for="estado in arrEstados" :value="estado.value">{{ estado.label }}</option>
            </select>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Tipo catalogo</label>
            <select v-model="selectSearchTipoCatalogo">
                <option value="1">Con auxiliares</option>
                <option value="2">Todas</option>
            </select>
        </div>

        <div class="form-control justify-between text-center w-15">
            <label class="form-label m-0" for=""></label>
            <button type="button" class="btn btn-primary" @click="getSearch()">Buscar</button>
        </div>
    </div>
</div>

<div class="table-responsive" style="height:55vh" ref="tabla" @scroll.passive="showMore">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Número cuenta</th>
                <th>Descripción</th>
                <th>Tipo de cuenta</th>
                <th>Naturaleza</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-show="arrData.length == 0">
                <td colspan="7">
                    <div style="text-align: center; font-size:large" class="h4 text-center">
                        No hay cuentas contables creadas
                    </div>
                </td>
            </tr>
            <tr v-for="(item, index) in arrVisibles" :key="index" @dblclick="view(item.code)">
                <td class="text-left">{{ item.code }}</td>
                <td>{{ item.name }}</td>
                <td class="text-center">{{ item.type }}</td>
                <td class="text-center">{{ item.nature }}</td>
                <td class="text-center">
                    <span :class="item.status == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                        {{ item.status == 'S' ? 'Activo' : 'Inactivo' }}
                    </span>
                </td>
                <td class="justify-center">
                    <div class="d-flex justify-center gap-2">
                        <button type="button" class="btn d-flex justify-between align-items-center btn-success btn-success-hover" @click="view(item.code)"><div class="d-flex align-items-center"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><!--!Font Awesome Free 7.1.0 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2025 Fonticons, Inc.--><path d="M100.4 417.2C104.5 402.6 112.2 389.3 123 378.5L304.2 197.3L338.1 163.4C354.7 180 389.4 214.7 442.1 267.4L476 301.3L442.1 335.2L260.9 516.4C250.2 527.1 236.8 534.9 222.2 539L94.4 574.6C86.1 576.9 77.1 574.6 71 568.4C64.9 562.2 62.6 553.3 64.9 545L100.4 417.2zM156 413.5C151.6 418.2 148.4 423.9 146.7 430.1L122.6 517L209.5 492.9C215.9 491.1 221.7 487.8 226.5 483.2L155.9 413.5zM510 267.4C493.4 250.8 458.7 216.1 406 163.4L372 129.5C398.5 103 413.4 88.1 416.9 84.6C430.4 71 448.8 63.4 468 63.4C487.2 63.4 505.6 71 519.1 84.6L554.8 120.3C568.4 133.9 576 152.3 576 171.4C576 190.5 568.4 209 554.8 222.5C551.3 226 536.4 240.9 509.9 267.4z"/></svg></div></button>
                        <?php if (checkPermiso("d")) { ?>
                        <button v-if="item.status == 'S' && isAuxiliar(item)" type="button" class="btn d-flex justify-between align-items-center btn-danger btn-danger-hover" @click="changeStatus(item, '0')"><div class="d-flex align-items-center"><svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#5f6368"><path d="M480-80q-83 0-156-31.5T197-197q-54-54-85.5-127T80-480q0-83 31.5-156T197-763q54-54 127-85.5T480-880q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 83-31.5 156T763-197q-54 54-127 85.5T480-80Zm0-80q54 0 104-17.5t92-50.5L228-676q-33 42-50.5 92T160-480q0 134 93 227t227 93Zm252-124q33-42 50.5-92T800-480q0-134-93-227t-227-93q-54 0-104 17.5T284-732l448 448Z"/></svg></div></button>
                        <button v-if="isAuxiliar(item)" type="button" class="btn d-flex justify-between align-items-center btn-danger btn-danger-hover" @click="changeStatus(item, '1')"><div class="d-flex align-items-center"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg></div></button>
                        <?php } ?>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
</div>
<?php footerAdmin($data); ?>
