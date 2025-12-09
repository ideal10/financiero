<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Dependencia</label>
            <select>
                <option value="">Seleccione</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Situación/Fondo</label>
            <select>
                <option value="CSF">Con situación de fondos</option>
                <option value="SSF">Sin situación de fondos</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Vigencia del gasto</label>
            <select>
                <option value="">Seleccione</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Vigencia</label>
            <select>
                <option value="">Seleccione</option>
            </select>
        </div>

        <div class="form-control justify-between text-center w-25">
            <label class="form-label m-0" for=""></label>
                <button type="button" class="btn btn-primary">Generar información</button>
            </div>
        </div>  
    </div>

    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>CCPET</th>
                <th>Nombre</th>
                <th>Tipo</th>
                <th>Asignar presupuesto</th>
            </tr>
        </thead>
        <tbody>
            
        </tbody>
    </table>
</div>
<?php footerAdmin($data);?>