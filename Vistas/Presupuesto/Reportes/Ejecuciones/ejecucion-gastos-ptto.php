<?php headerAdmin($data); ?>
    <div>
        <div class="d-flex">
            <div class="w-50 d-flex">
                <div class="form-control">
                    <label class="form-label mb-0" for="">Fecha inicial:</label>
                    <input type="date" v-model="strFechaInicial">
                </div>
                <div class="form-control">
                    <label class="form-label mb-0" for="">Fecha final:</label>
                    <input type="date" v-model="strFechaFinal">
                </div>
                <div class="form-control">
                    <label class="form-label mb-0" for="">Situación:</label>
                    <select v-model="selectSituacion">
                        <option value="">Todo</option>
                        <option value="CSF">CSF</option>
                        <option value="SSF">SSF</option>
                    </select>
                </div>
            </div>
            <div class="w-50 d-flex">
                <multiselect tag="secciones"  title="Secciones"  format="-"  :values="['codigo']"  :showup="['codigo','nombre']" 
                    :options="arrSecciones"  v-model="selectSecciones">
                    <template v-slot="{options}">
                        <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'secciones'+index" :data="data">
                            {{data.codigo+'-'+data.nombre}}
                        </multiselect-option>
                    </template>
                </multiselect>
                <multiselect tag="dependencias"  title="Dependencias"  format="-" :values="['codigo']"  :showup="['codigo','nombre']" 
                    :options="filterDependencias"  v-model="selectDependencias">
                    <template v-slot="{options}">
                        <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'dependencias'+index" :data="data">
                            {{data.codigo+'-'+data.nombre}}
                        </multiselect-option>
                    </template>
                </multiselect>
            </div>
        </div>
        <div class="d-flex">
            <div class="w-50 d-flex">
                <multiselect tag="vigencia"  title="Vigencia del gasto"  format="-"  :values="['id']"  :showup="['id','nombre']" 
                    :options="arrVigencias"  v-model="selectVigencias">
                    <template v-slot="{options}">
                        <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'vigencia'+index" :data="data">
                            {{data.id+'-'+data.nombre}}
                        </multiselect-option>
                    </template>
                </multiselect>
                <multiselect tag="fuentes"  title="Fuentes"  format="-" search="true" :values="['codigo']"  :showup="['codigo','nombre']" 
                    :options="arrFuentes"  v-model="selectFuentes">
                    <template v-slot="{options}">
                        <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'fuentes'+index" :data="data">
                            {{data.codigo+'-'+data.nombre}}
                        </multiselect-option>
                    </template>
                </multiselect>
            </div>
            <div class="w-50 d-flex">
                <multiselect tag="tipos"  title="Tipo"  format="-" :values="['codigo']"  :showup="['codigo','nombre']" 
                    :options="arrTipos"  v-model="selectTipos">
                    <template v-slot="{options}">
                        <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'tipos'+index" :data="data">
                            {{data.codigo+'-'+data.nombre}}
                        </multiselect-option>
                    </template>
                </multiselect>
                <div class="form-control justify-between">
                    <div></div>
                    <button type="button"  @click="generar" class="btn btn-primary">Generar</button>
                </div>
            </div>
        </div>
    </div>
    <div class="table-responsive" style="height:60vh" ref="tablaDatos"></div>
<?php footerAdmin($data); ?>
