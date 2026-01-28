<?php headerAdmin($data);?>

<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Código</label>
            <input type="text" class="text-center" v-model="codigo" readonly>
        </div> 

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Fecha certificado<span class="text-danger fw-bolder">*</span></label>
            <input type="date" class="text-center" v-model="fecha">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Código de PAA</label>
            <input type="text" class="text-center" v-model="codigoPaa" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo_paa" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Objeto</label>
            <input type="text" v-model="objeto" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.objeto" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Estado</label>
            <span :class="estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                {{ estado == 'S' ? 'Activo' : 'Anulado' }}
            </span>
        </div> 
    </div>

    <div class="d-flex w-50">
        <div class="form-control w-50">
            <label class="form-label m-0" for="">Valor PAA</label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" v-model="valorVigenciaPaaFormat" readonly>
            </div>
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Valor a solicitar</label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" v-model="valorFormat" @input="formatInputNumber('valorFormat', 'valor')">
            </div>
        </div>
    </div>

    <h2 class="titulos m-0 text-center">Detalle de productos</h2>
    
    <div class="overflow-auto">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Item</th>
                    <th>Código de producto</th>
                    <th>Nombre</th>
                    <th>Ingreso almacen</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrProductos" :key="index" class="text-center">
                    <td>{{ index + 1 }}</td>
                    <td>{{ item.codigo_aprobado }}</td>
                    <td class="text-left">{{ item.nombre }}</td>
                    <td>
                        <span :class="item.ingresa_almacen == '1' ? 'badge-success' : 'badge-danger'" class="badge">
                            {{ item.ingresa_almacen == '1' ? 'Ingresa almacen' : 'No ingresa almacen' }}
                        </span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php footerAdmin($data);?>