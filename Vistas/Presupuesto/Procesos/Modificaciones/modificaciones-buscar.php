<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Tipo de modificación:</label>
        <select v-model="selectModificacionBuscar">
            <option value="1">Adición</option>
            <option value="2">Reducción</option>
            <option value="3">Traslado</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Acto administrativo:</label>
        <select v-model="selectActoBuscar"></select>
    </div>
</div>

<div class="overflow-auto" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr>
                <th>Indicador</th>
                <th>Meta</th>
                <th>BPIN</th>
                <th>CCPET</th>
                <th>Fuente</th>
                <th>Dependencia</th>
                <th>Vigencia del gasto</th>
                <th>Medio de pago</th>
                <th>{{selectModificacionBuscar==3 ? 'Crédito' : 'Ingreso'}}</th>
                <th>{{selectModificacionBuscar==3 ? 'Contracrédito' : 'Gasto'}}</th>
            </tr>
        </thead>
        <tbody>
            <tr > 
                
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>
