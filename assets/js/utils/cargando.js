/**
 * El loading "IDEAL 10" automático: se muestra mientras haya una consulta al
 * servidor (fetch) sin terminar, sin que la pantalla haga nada. Lo carga
 * Vistas/Templates/headerAdmin.php, antes que el script de la pantalla,
 * cuando App\Html::showsLoading() dice que sí; #cargando-ideal está en la
 * misma plantilla. No es un módulo: tiene que envolver fetch antes de que
 * los módulos corran.
 */
(function () {
    "use strict";

    /** Una respuesta más rápida que esto no alcanza a mostrarlo, para que no parpadee. */
    const ESPERA_MOSTRAR = 150;
    /** Lo que espera para quitarlo, por si la pantalla encadena otra consulta. */
    const ESPERA_QUITAR = 100;
    const LECTURAS = ["json", "text", "blob", "arrayBuffer", "formData"];

    let pendientes = 0;
    let reloj = null;

    function mostrar(visible) {
        const cargando = document.getElementById("cargando-ideal");
        if (cargando) {
            cargando.style.display = visible ? "" : "none";
        }
    }

    function actualizar() {
        clearTimeout(reloj);
        reloj = setTimeout(() => mostrar(pendientes > 0), pendientes > 0 ? ESPERA_MOSTRAR : ESPERA_QUITAR);
    }

    /** Cuenta una promesa como carga pendiente hasta que termine, bien o mal. */
    function seguir(promesa) {
        pendientes++;
        if (pendientes === 1) {
            actualizar();
        }
        const terminar = () => {
            pendientes--;
            if (pendientes === 0) {
                actualizar();
            }
        };
        promesa.then(terminar, terminar);
        return promesa;
    }

    const fetchOriginal = window.fetch;
    window.fetch = function (...args) {
        return seguir(
            fetchOriginal.apply(window, args).then((respuesta) => {
                /* El cuerpo (un Excel grande, muchas filas) llega después que la respuesta. */
                LECTURAS.forEach((lectura) => {
                    const leer = respuesta[lectura];
                    respuesta[lectura] = function () {
                        return seguir(leer.call(respuesta));
                    };
                });
                return respuesta;
            }),
        );
    };
})();
