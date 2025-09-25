<?php headerAdmin($data)?>
<!--TABS-->
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Presupuesto</div>
    <div class="nav-item" @click="showTab(2)">Control de fuentes</div>
</div>
<!--CONTENIDO TABS-->
<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
        <h2 class="titulos m-0">Información general</h2>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Fecha de ingreso <span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFecha">
            </div>
            <div class="form-control">
                <label class="form-label">Acto administrativo <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <select v-model="selectActo"></select>
                    <input type="text" :value="intValorActo" class="text-right" disabled>
                </div>
            </div>
            <div class="form-control w-25">
                <label for="labelCheckName3" class="me-2">Finalizar: </label>
                <div class="d-flex">
                    <label for="labelCheckName3" class="form-switch">
                        <input type="checkbox" id="labelCheckName3" v-model="isFinalizar">
                        <span></span>
                    </label>
                </div>
            </div>
        </div>
        <h2 class="titulos m-0">Cuenta CCPET y clasificadores complementarios</h2>
    </div>
    <div class="nav-content"></div>
</div>
<?php footerAdmin($data)?>