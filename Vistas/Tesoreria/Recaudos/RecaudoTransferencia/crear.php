<?php headerAdmin($data); ?>
<?php require __DIR__.'/_modal.php'; ?>
<input type="hidden" value="<?= htmlspecialchars((string) $data['modo'], ENT_QUOTES, 'UTF-8') ?>" ref="modo">
<div class="d-flex align-items-center barra-estado">
    <p class="m-0 ms-2" style="flex: 1 1 auto;">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
    <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
</div>
<div class="d-flex">
    <div class="d-flex w-50">
        <div class="form-control" style="flex: 0 0 9.5rem;">
            <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" class="text-center" v-model="strFecha">
        </div>
        <div class="form-control w-50">
            <label class="form-label text-nowrap">No. liquidación<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" class="text-center colordobleclik" title="Doble clic para buscar la liquidación" :value="objLiquidacion ? objLiquidacion.number : ''" @dblclick="abrirModal('liquidaciones')" autocomplete="off" readonly>
        </div>
        <div class="form-control">
            <label class="form-label">Recaudado en<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" :value="objLiquidacion ? (objLiquidacion.with_funds ? 'Banco' : 'Medio de pago') : ''" disabled>
        </div>
    </div>
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label">Cuenta<span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="w-25 me-1 colordobleclik" :title="objLiquidacion ? 'Doble clic para buscar la cuenta' : 'Elija primero la liquidación'" :value="objCuenta ? objCuenta.number : ''" @dblclick="abrirCuentas()" autocomplete="off" readonly>
                <input type="text" :value="objCuenta ? objCuenta.name : ''" :title="objCuenta ? objCuenta.name : ''" disabled>
            </div>
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label">Total:</label>
            <input type="text" class="text-right" :value="objLiquidacion ? $formatNumber(objLiquidacion.total) : ''" disabled>
        </div>
    </div>
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label">Contribuyente:</label>
            <div class="d-flex">
                <input type="text" class="w-25 me-1" :value="objLiquidacion ? objLiquidacion.third_party : ''" disabled>
                <input type="text" :value="objLiquidacion ? objLiquidacion.third_party_name : ''" :title="objLiquidacion ? objLiquidacion.third_party_name : ''" disabled>
            </div>
        </div>
    </div>
</div>
<div class="form-control">
    <label class="form-label">Concepto:</label>
    <textarea rows="3" :value="objLiquidacion ? objLiquidacion.concept : ''" disabled></textarea>
</div>
<h2 class="titulos m-0">Detalle</h2>
<div class="table-responsive">
    <table class="table fw-normal">
        <thead>
            <tr class="text-center">
                <th>Ingreso</th>
                <th>Sección presupuestal</th>
                <th>Fuente</th>
                <th class="text-nowrap" style="width: 1%;">Valor</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(linea, index) in (objLiquidacion ? objLiquidacion.lines : [])" :key="index">
                <td>{{ linea.income }}-{{ linea.income_name }}</td>
                <td>{{ linea.section }}-{{ linea.section_name }}</td>
                <td>{{ linea.source }}-{{ linea.source_name }}</td>
                <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
            </tr>
            <tr v-if="!objLiquidacion">
                <td colspan="4" class="text-center">Elija la liquidación que se recauda.</td>
            </tr>
        </tbody>
        <tfoot v-if="objLiquidacion" class="position-sticky" style="bottom: 0; z-index: 2;">
            <tr class="fw-bold bg-gray">
                <td colspan="3" class="text-right">Total:</td>
                <td class="text-right text-nowrap">${{ $formatNumber(objLiquidacion.total) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
<?php footerAdmin($data); ?>
