<?php headerAdmin($data);?>
<div>
    <div class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Número cuenta<span class="text-danger fw-bolder">*</span></label>
            <input type="text" inputmode="numeric" v-model="txtCuenta" @change="validaCuentaContable()">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Descripción<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtDescripcion">
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Naturaleza<span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectNaturaleza">
                <option value="">Seleccione</option>
                <option value="DEBITO">Debito</option>
                <option value="CREDITO">Credito</option>
            </select>
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Tipo<span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectTipo" disabled title="Lo da el número de la cuenta">
                <option value="">Seleccione</option>
                <option value="Mayor">Mayor</option>
                <option value="Auxiliar">Auxiliar</option>
            </select>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>