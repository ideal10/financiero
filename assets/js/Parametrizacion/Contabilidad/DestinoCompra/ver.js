/** Parametrización > Contabilidad > Destino de compra: Ver, y Editar para quien tiene permiso, en las dos listas (docs/es/contabilidad/parametros-destino-compra.md). */
import { montarVer } from "../../Nomina/comun/pantallas.js";
import { DESTINO } from "./destino.js";
import { FormularioDestino } from "./formulario.js";

montarVer(DESTINO, {
    Formulario: FormularioDestino,
    nota: DESTINO.conFecha
        ? "Rigen las cuentas de la última fecha que no pase de la del documento. Para cambiarlas desde un día, agregue filas con esa fecha y deje las anteriores."
        : "Al parametrizar con este destino se ofrecen las cuentas de cada fila, de la primera a la última. Lo ya parametrizado no cambia.",
    notaLectura: "Solo puede consultar el destino.",
    datos: ({ codigo, nombre }) => [{ label: "Código", value: codigo }, { label: "Nombre", value: nombre }],
    etiqueta: "Destino",
});
