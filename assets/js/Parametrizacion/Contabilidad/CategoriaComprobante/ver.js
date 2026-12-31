/** Parametrización > Contabilidad > Categoria Comprobantes: Ver, y Editar para quien tiene permiso (docs/es/contabilidad/parametros-categorias-comprobantes.md). */
import { montarVer } from "../../Nomina/comun/pantallas.js";
import { CATEGORIA } from "./categoria.js";
import { FormularioCategoria, TiposDeCategoria } from "./formulario.js";

montarVer(CATEGORIA, {
    Formulario: FormularioCategoria,
    Lateral: TiposDeCategoria,
    nota: "La categoría de cada tipo de comprobante se escoge en Tipo Comprobantes.",
    notaLectura: "Solo puede consultar la categoría.",
    datos: ({ codigo, nombre }) => [{ label: "Código", value: codigo }, { label: "Nombre", value: nombre }],
    etiqueta: "Categoría",
});
