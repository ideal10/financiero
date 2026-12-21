<?php headerAdmin($data); ?>
<?php require __DIR__.'/_modales.php'; ?>
<input type="hidden" value="<?= (int) $data['consecutivo'] ?>" ref="intConsecutivo">
<input type="hidden" value="<?= htmlspecialchars((string) $data['modo'], ENT_QUOTES, 'UTF-8') ?>" ref="modo">
<input type="hidden" value="<?= !empty($data['editable']) ? '1' : '' ?>" ref="editable">
<template v-if="objLiquidacion">
    <div class="d-flex align-items-center barra-estado">
        <p v-if="isEditable" class="m-0 ms-2" style="flex: 1 1 auto;">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
        <p v-else class="m-0 ms-2" style="flex: 1 1 auto;"></p>
        <estado-formulario v-if="isEditable" modo="edicion" :cambios="hayCambios"></estado-formulario>
        <span v-else class="estado-documento" :class="'estado-documento--' + objLiquidacion.status" role="status"
            :title="objLiquidacion.can_change ? '' : 'La liquidación no se puede modificar.'">
            <span class="estado-documento__punto"></span>{{ objLiquidacion.status_label }}<span v-if="!objLiquidacion.can_change" class="estado-documento__nota">· solo consulta</span>
        </span>
    </div>
    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" style="flex: 0 0 auto;" @click="irA(objVecinos.previous)" :style="{ visibility: objVecinos.previous ? 'visible' : 'hidden' }" title="Liquidación anterior">&lt;</button>
                <input type="text" class="text-center" style="min-width: 0;" v-model="strNumero" @keyup.enter="irA(strNumero)" @change="irA(strNumero)">
                <button type="button" class="btn btn-primary" style="flex: 0 0 auto;" @click="irA(objVecinos.next)" :style="{ visibility: objVecinos.next ? 'visible' : 'hidden' }" title="Liquidación siguiente">&gt;</button>
            </div>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha<span v-if="isEditable" class="text-danger fw-bolder">*</span>:</label>
            <input v-if="isEditable" type="date" class="text-center" v-model="strFecha">
            <input v-else type="text" class="text-center" :value="fechaCorta(objLiquidacion.date)" disabled>
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Causación contable<span v-if="isEditable" class="text-danger fw-bolder">*</span>:</label>
            <select v-if="isEditable" v-model="strCausacion">
                <option value="1">Sí</option>
                <option value="2">No</option>
            </select>
            <input v-else type="text" :value="objLiquidacion.accounted ? 'Sí' : 'No'" disabled>
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Medio de pago<span v-if="isEditable" class="text-danger fw-bolder">*</span>:</label>
            <select v-if="isEditable" v-model="strMedioPago">
                <option value="CSF">CSF</option>
                <option value="SSF">SSF</option>
            </select>
            <input v-else type="text" :value="objLiquidacion.payment" disabled>
        </div>
        <div class="form-control w-10">
            <label class="form-label">Estado:</label>
            <div class="d-flex align-items-center" style="height: 1.8rem;">
                <span class="badge" :class="claseEstado(objLiquidacion.status, objLiquidacion.collection)">{{ objLiquidacion.status_label }}</span>
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control w-fill">
            <label class="form-label">Tercero<span v-if="isEditable" class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input v-if="isEditable" type="text" class="w-25 me-1 colordobleclik" title="Doble clic para buscar el tercero" :value="objTercero.codigo" @dblclick="abrirModal('terceros')" autocomplete="off" readonly>
                <input v-else type="text" class="w-25 me-1" :value="objTercero.codigo" disabled>
                <input type="text" :value="objTercero.nombre" :title="objTercero.nombre" disabled>
            </div>
        </div>
        <div v-if="objLiquidacion.collection" class="form-control w-15">
            <label class="form-label text-nowrap">Recaudo transferencia:</label>
            <div class="cursor-pointer" title="Doble clic para ver el recaudo" @dblclick="verRecaudo()">
                <input type="text" class="text-center colordobleclik" style="pointer-events: none;" :value="objLiquidacion.collection" disabled>
            </div>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label">Concepto:</label>
        <textarea rows="3" :value="objLiquidacion.concept" disabled></textarea>
    </div>
    <?php require __DIR__.'/_detalle.php'; ?>
</template>
<p v-else-if="strError" class="text-center fw-normal">{{ strError }}</p>
<p v-else class="text-center fw-normal">Cargando…</p>
<?php footerAdmin($data); ?>
