<?php headerAdmin($data); ?>
    <div class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <h2 class="titulos m-0">Notas DB y CR Bancos</h2>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="strFecha" @change="getGastos()">
        </div>
        <div class="form-control w-30">
            <label class="form-label">Tipo de movimiento:</label>
            <select v-model="strTipoMov">
                <option v-for="tipo in arrTipos" :key="tipo.value" :value="tipo.value">{{ tipo.value }} - {{ tipo.name }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Valor total:</label>
            <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(total)" disabled>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Concepto<span class="text-danger fw-bolder">*</span>:</label>
            <textarea class="form-textarea" rows="2" v-model="strConcepto" maxlength="200" placeholder="Objeto de la nota bancaria"></textarea>
        </div>
    </div>
<?php require __DIR__.'/_formulario.php'; ?>
<?php footerAdmin($data); ?>
