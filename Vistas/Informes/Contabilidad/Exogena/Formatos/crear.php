<?php
/**
 * Información Exógena > Configurar formatos > Crear. Las pestañas están en
 * _formulario.php.
 */
headerAdmin(['seccion' => true] + $data);
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Escoja el formato, marque sus columnas y diga en cuál suma cada cuenta. Solo aparecen los formatos sin configurar.</p>
            <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
        </div>
        <div class="formulario-fila">
            <div class="form-control campo-xl">
                <label class="form-label" for="formato">Formato<span class="text-danger">*</span></label>
                <select id="formato" v-model="strFormato" @change="traerCuentas()">
                    <option value="">Seleccione</option>
                    <option v-for="formato in arrFormatos" :key="formato.code" :value="formato.code">{{ formato.code }} - {{ formato.name }}</option>
                </select>
            </div>
        </div>
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
