<?php
/**
 * Información Exógena > Configurar formatos > Ver. Quien puede actualizar lo
 * edita aquí mismo (_formulario.php).
 *
 * @var array{editable: bool} $data
 */
$numeroIdentidad = 'strFormato';
$nombreNumero = 'Formato';
$estadoIdentidad = [
    'texto' => "arrAnomaliasFormato.some((anomalia) => anomalia.error) ? 'Con error' : arrAnomaliasFormato.length ? 'Por revisar' : 'Completo'",
    'clase' => "arrAnomaliasFormato.some((anomalia) => anomalia.error) ? 'badge-danger' : arrAnomaliasFormato.length ? 'badge-warning' : 'badge-success'",
];
$datosIdentidad = ['Nombre' => "strNombre || 'Ya no está en el catálogo'"];
require dirname(__DIR__).'/_ver_encabezado.php';
?>
    <template v-if="isCargado">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">{{ isEditable ? 'Lo que guarde se usa la próxima vez que genere el informe.' : 'Solo consulta: no tiene permiso para actualizar.' }}</p>
            <estado-formulario v-if="isEditable" modo="edicion" :cambios="hayCambios"></estado-formulario>
        </div>
        <p v-if="arrAnomaliasFormato.length" class="nota-ayuda nota-ayuda--alerta"><strong>Revise:</strong> {{ arrAnomaliasFormato.map((anomalia) => anomalia.message).join(' ') }}</p>
<?php require __DIR__.'/_formulario.php'; ?>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
