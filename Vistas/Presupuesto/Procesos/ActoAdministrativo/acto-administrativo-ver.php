<?php headerAdmin($data);?>
<input type="hidden" value = "<?=$data['tipo_acto']?>" ref="actoTipo">
<input type="hidden" name="" ref="intVigencia" value="<?= $data['vigencia']?>">
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="">Consecutivo:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Estado:</label>
        <span :class="[strEstado == 'F'  ? 'badge-warning' : strEstado == 'S' ? 'badge-success' : 'badge-danger']" class="badge">
            {{ strEstado == 'F' ? 'Finalizado' : strEstado == 'S' ? 'Activo' : 'Anulado' }}
        </span>
    </div>
    <div class="form-control">
        <label class="form-label" for="">Fecha <span class="text-danger fw-bolder">*</span>:</label>
        <input  type="date" v-model="strFecha">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control" v-if="intTipoActoAdministrativo == 1">
        <label class="form-label">Tipo de acto <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="intTipoActo">
            <option value="">Seleccione</option>
            <option value="1">Por acuerdo</option>
            <option value="2">Por resolución</option>
            <option value="3">Por decreto</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tipo_acto" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label" for="">Número <span class="text-danger fw-bolder">*</span>:</label>
        <input  type="number" v-model="intNumero">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.numero" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control" v-if="strLink != ''">
        <label class="form-label">Documento actual:</label>
        <button type="button" class="btn btn-primary" @click="view()">Ver documento</button>
    </div>
    <div class="form-control" v-if="intTipoActoAdministrativo == 1">
        <label class="form-label">Documento:</label>
        <input type="file" @change="uploadFile($event)" accept="application/*">
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Tipo de acuerdo <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="intTipoAcuerdo">
            <option value="">Seleccione</option>
            <option value="I" v-if="intTipoActoAdministrativo == 1">Inicial</option>
            <option value="M">Modificación</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tipo_acuerdo" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control" v-if="intTipoAcuerdo == 'I' && intTipoActoAdministrativo == 1" >
        <label class="form-label" for="">Inicial:</label>
        <input  type="text" class="text-right" v-model="objValores.inicial.valor_formato" @input="formatInputNumber(objValores.inicial,'valor_formato','valor')" >
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.inicial" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control" v-if="intTipoAcuerdo == 'M'">
        <label class="form-label" for="">Adición:</label>
        <input  type="text" class="text-right" v-model="objValores.adicion.valor_formato" @input="formatInputNumber(objValores.adicion,'valor_formato','valor')" >
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.adicion" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control" v-if="intTipoAcuerdo == 'M'">
        <label class="form-label" for="">Reducción:</label>
        <input  type="text" class="text-right" v-model="objValores.reduccion.valor_formato" @input="formatInputNumber(objValores.reduccion,'valor_formato','valor')" >
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.reduccion" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control" v-if="intTipoAcuerdo == 'M'">
        <label class="form-label" for="">Traslados:</label>
        <input  type="text" class="text-right" v-model="objValores.traslado.valor_formato" @input="formatInputNumber(objValores.traslado,'valor_formato','valor')" >
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.traslado" :key="index">{{data}}</li></ul>
    </div>
</div>
<div class="form-control">
    <label class="form-label" for="">Descripcion <span class="text-danger fw-bolder">*</span>:</label>
    <textarea v-model="strDescripcion" rows="5"></textarea>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.descripcion" :key="index">{{data}}</li></ul>
</div>
<?php footerAdmin($data); ?>
