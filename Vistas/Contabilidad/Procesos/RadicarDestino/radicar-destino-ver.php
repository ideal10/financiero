<?php
/**
 * Contabilidad > Procesos > Radicar destino de compra > Ver: el radicado y, si
 * está activo y con permiso de actualizar, el cambio de sus pestañas
 * (_detalle.php). Anular está en la barra de botones. Datos y métodos:
 * assets/js/Contabilidad/Procesos/radicar_destino.js.
 *
 * @var array{titulo_pagina: string, consecutivo: int, puede_editar: bool} $data
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => '',
    'listo' => 'informacionRp.id',
    'numero' => ['nombre' => 'Radicado', 'texto' => 'informacionRp.id', 'ir' => 'irRadicado', 'anterior' => 'idAnterior', 'siguiente' => 'idSiguiente'],
    'estado' => ['texto' => "informacionRp.estado === 'S' ? 'Activo' : 'Anulado'", 'clase' => "informacionRp.estado === 'S' ? 'badge-success' : 'badge-danger'"],
    'datos' => ['RP' => 'informacionRp.rp', 'Vigencia' => 'informacionRp.vigencia', 'Fecha RP' => 'formatFecha(informacionRp.fecha)', 'Valor RP' => 'informacionRp.valor'],
];
?>
<input type="hidden" value="2" ref="pageType">
<input type="hidden" value="<?= (int) $data['consecutivo'] ?>" ref="consecutivo">
<input type="hidden" value="<?= $data['puede_editar'] ? '1' : '0' ?>" ref="puedeEditar">
<?php require dirname(__DIR__, 3).'/Templates/identidad.php'; ?>
<div v-if="informacionRp.id" class="d-flex align-items-center barra-estado">
    <p class="nota-ayuda nota-ayuda--en-linea">{{ strAyuda }}</p>
    <estado-formulario v-if="isEditable" modo="edicion" :cambios="hayCambios"></estado-formulario>
</div>
<section v-if="informacionRp.id" v-show="!isCabeceraOculta" class="panel-formulario">
    <div class="formulario-fila m-0">
        <div class="form-control campo-xl">
            <span class="form-label">Tercero</span>
            <div class="campo-lectura">{{ strTercero }}</div>
        </div>
        <div class="form-control campo-md">
            <span class="form-label">Número de contrato</span>
            <div class="campo-lectura">{{ informacionRp.numeroContrato || '—' }}</div>
        </div>
        <div class="form-control campo-md">
            <span class="form-label">Número de CDP</span>
            <div class="campo-lectura">{{ informacionRp.numeroCdp || '—' }}</div>
        </div>
        <div class="form-control campo-accion">
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-md btn-white text-nowrap" title="Abrir el registro del contrato en otra pestaña" @click="viewContrato(1)">Ver contrato</button>
                <button type="button" class="btn btn-md btn-white text-nowrap" title="Abrir el proceso del SECOP en otra pestaña" @click="viewContrato(2)">Ver SECOP</button>
            </div>
        </div>
    </div>
    <dl class="datos-rubro datos-rubro--fondo">
        <div class="datos-rubro__completo"><dt>Objeto</dt><dd>{{ informacionRp.objeto || '—' }}</dd></div>
    </dl>
</section>
<div v-if="informacionRp.id" class="filters-edge" :class="{ 'filters-edge-folded': isCabeceraOculta }">
    <button type="button" class="filters-handle" @click="isCabeceraOculta = !isCabeceraOculta" :title="isCabeceraOculta ? 'Mostrar los datos del RP' : 'Recoger los datos del RP'" :aria-label="isCabeceraOculta ? 'Mostrar los datos del RP' : 'Recoger los datos del RP'" :aria-expanded="String(!isCabeceraOculta)">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
    </button>
</div>
<?php require __DIR__.'/_detalle.php'; ?>
<?php footerAdmin($data); ?>
