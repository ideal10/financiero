<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Rango de consumo <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectRangoConsumo">
                <option value="">Seleccione</option>
                <option value="unico">Unico</option>
                <option value="multiple">Multiple</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.rango_consumo" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Periodo de facturación <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectPeriodoFacturacion">
                <option value="">Seleccione</option>
                <option value="mensual">Mensual</option>
                <option value="bimestral">Bimestral</option>
                <option value="trimestral">Trimestral</option>
                <option value="semestral">Semestral</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.periodo_facturacion" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="labelCheckInteres">Cobro de intereses</label>
                <div class="d-flex align-items-center" style="justify-content: center;">
                <label for="labelCheckInteres" class="form-switch">
                    <input type="checkbox" id="labelCheckInteres" v-model="checkCobroInterses">
                    <span></span>
                </label>
            </div>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Porcentaje intereses <span class="text-danger fw-bolder">*</span></label>
            <input type="number" v-model="floatPorcentajeInteres" class="text-center" :disabled="checkCobroInterses == false">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.porcentaje_interes" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Porcentaje acuerdo de pago <span class="text-danger fw-bolder">*</span></label>
            <input type="number" v-model="floatPorcentajeAcuerdo" class="text-center">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.porcentaje_acuerdo" :key="index">{{data}}</li></ul>
        </div> 
    </div>
</div>
<?php footerAdmin($data);?>