<?php headerAdmin($data);?>
<div class="bg p-3">
    <div style="width: 100%;">
        
        <iframe id="menuIframe" style="width: 100%; height: 70vh; border: none; background: transparent; overflow: hidden;"></iframe>

    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    var iframe = document.getElementById("menuIframe");
    var doc = iframe.contentWindow.document;

    // Aquí le decimos al iframe que cargue tu archivo CSS externo
    var rutaCss = "<?=URL?>/assets/css/menu_reflejar_estilos.css";

    // El HTML se queda igual, solo quitamos el <style> de aquí
    var html = `
        <link rel="stylesheet" href="${rutaCss}">
        <div class="acordeon">
            <!-- MENÚ 1: TESORERÍA -->
            <div class="acordeon-cabecera" onclick="toggle('g1', this)">
                <span>Tesorería</span><span class="flecha">▼</span>
            </div>
            <div class="acordeon-contenido" id="g1">
                
                <!-- Submenú: Recaudo -->
                <div class="submenu-cabecera" onclick="toggle('sub1', this)">
                    <span>Recaudo</span><span class="flecha">▼</span>
                </div>
                <div class="submenu-contenido" id="sub1">
                    <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/contabilidad/herramientas/reflejar/recibo-caja/ver'">Recibos de Caja</div>
                    <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/contabilidad/herramientas/liquidacion-transferencia/buscar'">Liquidar Recaudo Transferencia</div>
                    <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/contabilidad/herramientas/comprobante-transferencia/buscar'">Recaudo Transferencia</div>
                    <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/cont-recaudos-reflejar.php'">Liquidación otros tributos</div>
                    <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/contabilidad/herramientas/liquidacion-ingresos-internos/buscar'">Liquidación Ingresos Internos</div>
                    <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/contabilidad/herramientas/comprobante-ingresos-internos/buscar'">Recaudo Ingresos Internos</div>
                    <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/cont-recaudotransferenciasgr-reflejar.php'">Recaudo transferencia SGR</div>
                </div>

                <!-- Submenú: Pago -->
                <div class="submenu-cabecera" onclick="toggle('sub2', this)">
                    <span>Pago</span><span class="flecha">▼</span>
                </div>
                <div class="submenu-contenido" id="sub2">
                    <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/contabilidad/herramientas/pago-recaudo-terceros/buscar'">Pago recaudo a terceros</div>
                    <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/cont-pagotercerosvigant-reflejar.php'">Egresos no presupuestal</div>
                </div>

                <!-- Submenú: Industria y comercio -->
                <div class="submenu-cabecera" onclick="toggle('sub3', this)">
                    <span>Industria y comercio</span><span class="flecha">▼</span>
                </div>
                <div class="submenu-contenido" id="sub3">
                    <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/cont-industriaver-reflejar.php'">Liquidación Industria y Comercio</div>
                </div>
                <!-- Submenú: Industria y comercio -->
                <div class="submenu-cabecera" onclick="toggle('sub4', this)">
                    <span>Predial</span><span class="flecha">▼</span>
                </div>
                <div class="submenu-contenido" id="sub4">
                    <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/cont-abono-reflejar.php'">Abonos de predial</div>
                </div>

            </div>

            <!-- MENÚ 2: SERVICIOS PÚBLICOS -->
            <div class="acordeon-cabecera" onclick="toggle('g2', this)">
                <span>Servicios Públicos</span><span class="flecha">▼</span>
            </div>
            <div class="acordeon-contenido" id="g2">
                <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/serv-comparacion-cont-serv.php'">Reflejar recaudo completo</div>
            </div>

            <!-- MENÚ 3: ALMACÉN -->
            <div class="acordeon-cabecera" onclick="toggle('g3', this)">
                <span>Almacén e Inventario</span><span class="flecha">▼</span>
            </div>
            <div class="acordeon-contenido" id="g3">
                <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/cont-entradacompra-reflejar.php'">Entradas por compra</div>
                <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/cont-entradaDonacion-reflejar.php'">Entradas por donacion</div>
                <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/cont-ordenactivacion-reflejar.php'">Orden de Activación</div>
                <div class="acordeon-opcion" onclick="window.top.location.href='<?=URL?>/cont-salidadirecta-reflejar.php'">Salida directa de almacen</div>
            </div>

        </div>
    `;

        var script = `
        function toggle(id, el) {
            var content = document.getElementById(id);
            var isOpen = content.classList.contains('abierto');
            
            // Determinamos si es un menú principal o un submenú
            var isSubmenu = content.classList.contains('submenu-contenido');
            
            if (isSubmenu) {
                // SI ES SUBMENÚ: Cerramos solo los otros submenús hermanos
                var padre = content.parentElement;
                var submenusHermanos = padre.querySelectorAll('.submenu-contenido.abierto');
                submenusHermanos.forEach(function(menu) {
                    menu.classList.remove('abierto');
                    var cabecera = document.querySelector('[onclick*="' + menu.id + '"]');
                    if (cabecera) {
                        var flecha = cabecera.querySelector('.flecha');
                        if (flecha) flecha.classList.remove('girada');
                    }
                });
            } else {
                // SI ES MENÚ PRINCIPAL: Cerramos todos los demás menús principales y sus submenús
                var menusPrincipalesAbiertos = document.querySelectorAll('.acordeon-contenido.abierto');
                menusPrincipalesAbiertos.forEach(function(menu) {
                    menu.classList.remove('abierto');
                    var cabecera = document.querySelector('[onclick*="' + menu.id + '"]');
                    if (cabecera) {
                        var flecha = cabecera.querySelector('.flecha');
                        if (flecha) flecha.classList.remove('girada');
                    }
                    
                    // Cerramos también los submenús que estén dentro de este menú principal
                    var submenus = menu.querySelectorAll('.submenu-contenido.abierto');
                    submenus.forEach(function(sub) {
                        sub.classList.remove('abierto');
                        var cabeceraSub = document.querySelector('[onclick*="' + sub.id + '"]');
                        if (cabeceraSub) {
                            var flechaSub = cabeceraSub.querySelector('.flecha');
                            if (flechaSub) flechaSub.classList.remove('girada');
                        }
                    });
                });
            }

            // Si el menú que hicimos clic estaba cerrado, lo abrimos
            if (!isOpen) {
                content.classList.add('abierto');
                var flechaActual = el.querySelector('.flecha');
                if (flechaActual) flechaActual.classList.add('girada');
            }
        }
    `;

    doc.open();
    // Inyectamos el HTML (que ya incluye el <link> al CSS) y el script
    doc.write('<!DOCTYPE html><html><head></head><body>' + html + '<script>' + script + '<\/script></body></html>');
    doc.close();
});
</script>
<?php footerAdmin($data); ?>