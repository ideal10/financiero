<?php
/**
 * Los campos Plan de desarrollo y Vigencia, de los dos seguimientos al PDT.
 */
use Modules\Planeacion\SeguimientoPdt\SeguimientoSearch;
?>
            <div class="form-control campo-lg">
                <label class="form-label" for="pdt-plan">Plan de desarrollo</label>
                <select id="pdt-plan" v-model="objFiltros.plan" @change="cambiarPlan()">
                    <option v-for="plan in arrPlanes" :key="plan.id" :value="plan.id">{{ plan.nombre }}</option>
                </select>
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="pdt-vigencia">Vigencia</label>
                <select id="pdt-vigencia" v-model="objFiltros.vigencia" @change="cambiarVigencia()">
                    <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
                    <option value="<?= SeguimientoSearch::CUATRIENIO ?>">Todo el cuatrienio</option>
                </select>
            </div>
