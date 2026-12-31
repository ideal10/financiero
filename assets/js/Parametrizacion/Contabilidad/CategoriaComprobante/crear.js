/** Parametrización > Contabilidad > Categoria Comprobantes: Crear (docs/es/contabilidad/parametros-categorias-comprobantes.md). */
import { montarCrear } from "../../Nomina/comun/pantallas.js";
import { CATEGORIA } from "./categoria.js";
import { FormularioCategoria } from "./formulario.js";

montarCrear(CATEGORIA, { Formulario: FormularioCategoria, nota: "El código se asigna al guardar. La categoría de cada tipo de comprobante se escoge en Tipo Comprobantes." });
