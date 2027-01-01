/** Almacén > Movimientos > Kardex (docs/es/almacen/kardex.md): todas sus opciones. */
import { page } from "../../../stylebook/index.js";
import { enlace, montarMenu } from "../../../Contabilidad/Reportes/comun/menu_reportes.js";

const opcion = (ruta, ...tarjeta) => enlace(`almacen/movimientos/kardex/${ruta}`, ...tarjeta);

montarMenu("Kardex de Almacén (prueba)", [
    {
        titulo: "Movimientos",
        reportes: [
            ...(page.screen.puede_crear ? [
                opcion("documentos/crear?naturaleza=entrada", "Registrar entrada", "download", "Compra, donación, devolución, ajuste o inventario inicial."),
                opcion("documentos/crear?naturaleza=salida", "Registrar salida", "upload", "Consumo, venta, devolución a proveedor, ajuste o baja."),
                opcion("documentos/crear?naturaleza=traslado", "Trasladar entre bodegas", "truck", "Sale de una bodega y entra a otra al mismo costo."),
            ] : []),
            opcion("documentos/buscar", "Buscar, revertir o anular", "search", "Los documentos registrados. Abra uno para corregirlo."),
        ],
    },
    {
        titulo: "Reportes",
        reportes: [
            opcion("reportes/existencias", "Existencias", "box", "Cuánto hay y cuánto vale, a una fecha."),
            opcion("reportes/kardex", "Kardex de un artículo", "book", "Cada entrada y salida, con el saldo que dejó."),
            opcion("reportes/movimientos", "Movimientos", "list", "Todo lo que entró y salió en un periodo."),
            opcion("reportes/correcciones", "Reversiones y anulaciones", "history", "Qué se corrigió, por qué y quién lo hizo."),
        ],
    },
    {
        titulo: "Configuración",
        reportes: [
            opcion("catalogos/bodegas/buscar", "Bodegas", "store", "Cada una con su método de valuación."),
            opcion("catalogos/articulos/buscar", "Artículos", "grid", "Con su categoría y su unidad de medida."),
            opcion("catalogos/categorias/buscar", "Categorías", "folder", "Los grupos de artículos."),
            opcion("catalogos/unidades/buscar", "Unidades de medida", "calculator", "Cuáles admiten decimales."),
            opcion("catalogos/tipos/buscar", "Tipos de documento", "document", "Las clases de entrada, salida y traslado."),
            opcion("parametros", "Parámetros", "settings", "Métodos, impuesto, existencias negativas y cierre."),
        ],
    },
], "box");
