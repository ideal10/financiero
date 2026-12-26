<?php headerAdmin($data);?>

<div>
    <p class="nota-ayuda"><?= $data['fecha_editable'] ? 'Solo se puede cambiar la fecha.' : ($data['botones']['anular']['mostrar'] ? 'Su fecha se cambia en Aprobar solicitudes.' : 'Está anulado: solo puede consultarlo.') ?> Los certificados nuevos se piden en Solicitudes.</p>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Código</label>
            <input type="text" class="text-center" v-model="codigo" readonly>
        </div> 

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Fecha certificado</label>
            <input type="date" class="text-center" v-model="fecha"<?= $data['fecha_editable'] ? '' : ' readonly' ?>>
        </div> 

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Código de PAA</label>
            <input type="text" class="text-center" v-model="codigoPaa" readonly>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Objeto</label>
            <input type="text" v-model="objeto" readonly>
        </div> 

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Estado</label>
            <span :class="estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                {{ estado == 'S' ? 'Activo' : 'Anulado' }}
            </span>
        </div> 
    </div>

    <div class="d-flex w-50">
        <div class="form-control w-50">
            <label class="form-label m-0" for="">Valor PAA</label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" v-model="valorVigenciaPaaFormat" readonly>
            </div>
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Valor certificado</label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" v-model="valorFormat" readonly>
            </div>
        </div>
    </div>

    <p class="m-0 mt-2"><strong>Solicitudes de CDP:</strong>
        <?php foreach ($data['solicitudes_cdp'] as $k => $solicitud) { ?><?= $k > 0 ? ', ' : '' ?><a href="<?= URL ?>/presupuesto/procesos/solicitud-cdp/ver/<?= $solicitud['number'] ?>?vigencia=<?= htmlspecialchars($solicitud['year'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"><?= $solicitud['number'] ?></a><?php } ?>
        <?= $data['solicitudes_cdp'] === [] ? 'Ninguna amarrada' : '' ?>
<?php if ($data['solicita_cdp']) { ?>
        · <a href="<?= URL ?>/presupuesto/procesos/solicitud-cdp/crear?certificado_paa=<?= (int) $data['consecutivo'] ?>">Solicitar CDP</a>
<?php } ?>
    </p>

    <div v-if="informacion" class="form-control">
        <label class="form-label m-0" for="certificado-informacion">Información complementaria</label>
        <textarea id="certificado-informacion" class="form-textarea" rows="2" readonly>{{ informacion }}</textarea>
    </div>

    <h2 class="titulos m-0 text-center">Detalle de productos</h2>
    
    <div class="overflow-auto">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Item</th>
                    <th>Código de producto</th>
                    <th>Nombre</th>
                    <th>Ingreso almacen</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrProductos" :key="index" class="text-center">
                    <td>{{ index + 1 }}</td>
                    <td>{{ item.codigo_aprobado }}</td>
                    <td class="text-left">{{ item.nombre }}</td>
                    <td>
                        <span :class="item.ingresa_almacen == '1' ? 'badge-success' : 'badge-danger'" class="badge">
                            {{ item.ingresa_almacen == '1' ? 'Ingresa almacen' : 'No ingresa almacen' }}
                        </span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php footerAdmin($data);?>