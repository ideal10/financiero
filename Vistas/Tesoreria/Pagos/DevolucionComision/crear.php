<?php headerAdmin($data); ?>
<?php require __DIR__.'/_modales.php'; ?>
    <div class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <h2 class="titulos m-0">Obligación</h2>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="strFecha">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Obligación<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" class="text-center colordobleclik" title="Doble clic para buscar la obligación" v-model="strObligacion" @change="buscarObligacion()" @dblclick="abrirModal('obligaciones')" autocomplete="off">
        </div>
        <div class="form-control w-45">
            <label class="form-label">Beneficiario:</label>
            <input type="text" :value="objObligacion ? objObligacion.third_party + ' - ' + objObligacion.third_party_name : ''" disabled>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Valor obligación:</label>
            <input type="text" class="text-right" :value="objObligacion ? '$' + $formatNumber(objObligacion.value) : ''" disabled>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Objeto obligación:</label>
            <textarea class="form-textarea" rows="2" :value="objObligacion ? objObligacion.purpose : ''" disabled></textarea>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Devolución</h2>
    <div class="d-flex flex-wrap">
        <div class="form-control w-50">
            <label class="form-label">Banco<span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="w-35 me-1 text-center colordobleclik" title="Doble clic para buscar la cuenta bancaria" :value="objCuenta ? objCuenta.number : ''" @dblclick="abrirModal('cuentas')" readonly>
                <input type="text" :value="objCuenta ? objCuenta.bank + ' (' + objCuenta.type + ') - ' + objCuenta.account : ''" disabled>
            </div>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Valor devolución<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" class="text-right" v-model="strValor" inputmode="decimal" @input="formatearValor()" placeholder="0.00">
        </div>
        <div class="form-control w-25">
            <label class="form-label">Saldo después de la devolución:</label>
            <input type="text" class="text-right" :class="{ 'text-danger fw-bold': saldo < 0 }" :value="objObligacion ? '$' + $formatNumber(saldo) : ''" disabled>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Detalle<span class="text-danger fw-bolder">*</span>:</label>
            <textarea class="form-textarea" rows="2" v-model="strDetalle"></textarea>
        </div>
    </div>
<?php footerAdmin($data); ?>
