<?php headerAdmin($data); ?>

<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Código</label>
            <input type="search" v-model="objBuscar.codigo" @keyup.enter="getSearch(1)" placeholder="Buscar código">
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">RP</label>
            <input type="search" v-model="objBuscar.rp" @keyup.enter="getSearch(1)" placeholder="Buscar RP">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Objeto</label>
            <input type="search" v-model="objBuscar.objeto" @keyup.enter="getSearch(1)" placeholder="Buscar objeto">
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Tercero</label>
            <input type="search" v-model="objBuscar.tercero" @keyup.enter="getSearch(1)" placeholder="Documento o nombre">
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Fecha inicial</label>
            <input type="date" v-model="objBuscar.fecha_inicial" @change="getSearch(1)">
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Fecha final</label>
            <input type="date" v-model="objBuscar.fecha_final" @change="getSearch(1)">
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Estado:</label>
            <select v-model="objBuscar.estado" @change="getSearch(1)">
                <option value="">Seleccione</option>
                <option value="S">Activo</option>
                <option value="N">Anulado</option>
            </select>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0" for="">Por página:</label>
            <select class="text-center" v-model="objBuscar.limite_pagina" @change="getSearch(1)">
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
                <option value="250">250</option>
                <option value="500">500</option>
                <option value="1000">1000</option>
                <option value="">Todo</option>
            </select>
        </div>

        <div class="form-control justify-between text-center w-15">
            <label class="form-label m-0" for=""></label>
            <button type="button" class="btn btn-primary" @click="getSearch(1)">Buscar</button>
        </div>
    </div>
</div>

<div class="table-responsive" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código radicado</th>
                <th>Fecha</th>
                <th>RP</th>
                <th>Vigencia RP</th>
                <th>Número contrato</th>
                <th>Tercero</th>
                <th>Objeto</th>
                <th>Valor</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-show="arrData.length === 0">
                <td colspan="10">
                    <div style="text-align: center; font-size:large" class="h4 text-center">
                        No se encontraron radicados
                    </div>
                </td>
            </tr>
            <tr v-for="(item, index) in arrData" :key="index" @dblclick="ver(item.id)">
                <td class="text-center">{{ item.id }}</td>
                <td class="text-center">{{ formatFecha(item.date) }}</td>
                <td class="text-center">{{ item.budget_commitment }}</td>
                <td class="text-center">{{ item.fiscal_year }}</td>
                <td class="text-center">{{ item.contract }}</td>
                <td>{{ item.third_party }} - {{ item.third_party_name }}</td>
                <td>{{ item.purpose }}</td>
                <td class="text-right">{{ formatNumber(item.value) }}</td>
                <td class="text-center">
                    <span :class="item.status === 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                        {{ item.status === 'S' ? 'Activo' : 'Anulado' }}
                    </span>
                </td>
                <td class="text-center">
                    <div class="d-flex justify-center gap-2">
                        <app-button btn="editar" @click.stop="ver(item.id)" title="Editar"></app-button>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>

<?php getComponent('paginacion', 'buscar'); ?>

<?php footerAdmin($data); ?>
