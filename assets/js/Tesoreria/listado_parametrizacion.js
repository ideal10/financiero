/**
 * El Buscar de Recaudo Impuestos, Venta de bienes y servicios y Retenciones
 * Pagos: trae toda la lista una vez y la filtra al escribir, por situación y
 * por tipo de anomalía. Va como mixin junto a ingresoComun, que pone `post`,
 * `alerta` y `confirmar`. La vista común es
 * Vistas/Tesoreria/_listado_filtros.php; el Excel repite estos filtros en
 * Modules\Tesoreria\Parametrizacion\FiltroListado.
 */
const SITUACIONES = [
    { codigo: "", nombre: "Todos" },
    { codigo: "error", nombre: "Con error" },
    { codigo: "aviso", nombre: "Por revisar" },
    { codigo: "completa", nombre: "Completos" },
    { codigo: "inactiva", nombre: "Inactivos" },
];

const plano = (texto) =>
    texto
        .toLowerCase()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "");

/** La misma regla de Situacion::de(): un inactivo no cuenta como error. */
const situacionDe = (fila) => {
    if (!fila.active) {
        return "inactiva";
    }
    if (!fila.anomalies.length) {
        return "completa";
    }
    return fila.anomalies.some((anomalia) => anomalia.error) ? "error" : "aviso";
};

/**
 * @param {string} urlBase la URL de la pantalla, terminada en "/"
 * @param {string[]} propios los datos de la fila por los que además filtra la
 *     pantalla, por su valor exacto; su vista los une a objPropios
 */
export const listadoParametrizacion = (urlBase, propios = []) => ({
    data() {
        return {
            strTexto: "",
            strSituacion: "",
            strAnomalia: "",
            objPropios: Object.fromEntries(propios.map((dato) => [dato, ""])),
            strMarcado: "",
            arrData: [],
            isBuscado: false,
            isEscritura: false,
        };
    },
    computed: {
        arrPorTexto() {
            const texto = plano(this.strTexto.trim());
            const elegidos = Object.entries(this.objPropios).filter(([, valor]) => valor !== "");
            return this.arrData.filter((fila) => elegidos.every(([dato, valor]) => fila[dato] === valor) && plano(fila.code + " " + (fila.search ?? fila.name)).includes(texto));
        },
        arrPorSituacion() {
            return this.strSituacion === "" ? this.arrPorTexto : this.arrPorTexto.filter((fila) => situacionDe(fila) === this.strSituacion);
        },
        arrVisibles() {
            return this.strAnomalia === "" ? this.arrPorSituacion : this.arrPorSituacion.filter((fila) => fila.anomalies.some((anomalia) => anomalia.type === this.strAnomalia));
        },
        /** Cuántos hay en cada situación; los inactivos solo se muestran si hay. */
        arrSituaciones() {
            return SITUACIONES.map((situacion) => ({
                ...situacion,
                cantidad: situacion.codigo === "" ? this.arrPorTexto.length : this.arrPorTexto.filter((fila) => situacionDe(fila) === situacion.codigo).length,
            })).filter((situacion) => situacion.codigo !== "inactiva" || situacion.cantidad > 0 || this.strSituacion === "inactiva");
        },
        /** Las anomalías de la situación elegida: primero los errores y, en cada grupo, la más repetida. */
        arrAnomalias() {
            const tipos = new Map();
            this.arrPorSituacion
                .filter((fila) => fila.active || this.strSituacion === "inactiva")
                .forEach((fila) => {
                    new Map(fila.anomalies.map((anomalia) => [anomalia.type, anomalia.error])).forEach((isError, tipo) => {
                        const actual = tipos.get(tipo) ?? { tipo, isError, cantidad: 0 };
                        actual.cantidad++;
                        tipos.set(tipo, actual);
                    });
                });
            return [...tipos.values()].sort((a, b) => b.isError - a.isError || b.cantidad - a.cantidad || a.tipo.localeCompare(b.tipo));
        },
        hayFiltros() {
            return this.strTexto.trim() !== "" || this.strSituacion !== "" || this.strAnomalia !== "" || Object.values(this.objPropios).some((valor) => valor !== "");
        },
    },
    methods: {
        async iniciarBusqueda() {
            this.strMarcado = this.$refs.strMarcado.value;
            this.strTexto = this.$refs.strFiltro.value;
            if (this.strMarcado !== "" && this.strTexto === "") {
                this.recuperarFiltros();
            }
            this.isLoading = true;
            const objData = await this.post("busqueda");
            this.isLoading = false;
            this.isBuscado = true;
            if (!objData.status) {
                this.alerta(objData.msg);
                return;
            }
            this.arrData = objData.data;
            this.isEscritura = Boolean(objData.puede_escribir);
            this.quitarAnomaliaAusente();
            this.mostrarMarcado();
        },

        elegirSituacion(codigo) {
            this.strSituacion = codigo;
            this.quitarAnomaliaAusente();
        },

        /** Un segundo clic la quita. */
        elegirAnomalia(tipo) {
            this.strAnomalia = this.strAnomalia === tipo ? "" : tipo;
        },

        /** Al corregir la última, o al cambiar de situación, la anomalía elegida deja de estar. */
        quitarAnomaliaAusente() {
            if (!this.arrAnomalias.some((anomalia) => anomalia.tipo === this.strAnomalia)) {
                this.strAnomalia = "";
            }
        },

        limpiarFiltros() {
            this.strTexto = "";
            this.strSituacion = "";
            this.strAnomalia = "";
            propios.forEach((dato) => (this.objPropios[dato] = ""));
        },

        situacionDe,

        /** Los filtros se guardan al abrir uno, para seguir corrigiendo en la misma lista al volver. */
        abrirFila(codigo) {
            try {
                sessionStorage.setItem("listado:" + urlBase, JSON.stringify([this.strTexto, this.strSituacion, this.strAnomalia, ...Object.values(this.objPropios)]));
            } catch {
                // Sin almacenamiento se vuelve a la lista completa.
            }
            this.abrir(codigo);
        },

        recuperarFiltros() {
            try {
                const guardados = JSON.parse(sessionStorage.getItem("listado:" + urlBase));
                if (Array.isArray(guardados)) {
                    const [texto, situacion, anomalia, ...valores] = guardados.map(String);
                    [this.strTexto, this.strSituacion, this.strAnomalia] = [texto, situacion, anomalia];
                    propios.forEach((dato, i) => (this.objPropios[dato] = valores[i] ?? ""));
                }
            } catch {
                // Igual que al guardar.
            }
        },

        /** El código del que se vuelve, marcado y a la vista. */
        mostrarMarcado() {
            if (this.strMarcado === "") {
                return;
            }
            this.$nextTick(() => {
                const fila = this.$refs["fila-" + this.strMarcado];
                (Array.isArray(fila) ? fila[0] : fila)?.scrollIntoView({ block: "center" });
            });
        },

        excel() {
            if (!this.arrVisibles.length) {
                this.alerta("No puede exportar sin datos.", "warning");
                return;
            }
            this.enviarFormulario("excel", { texto: this.strTexto, situacion: this.strSituacion, anomalia: this.strAnomalia, ...this.objPropios });
        },

        /** Un POST que abre el archivo en otra pestaña. */
        enviarFormulario(metodo, datos) {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + metodo;
            Object.entries(datos).forEach(([clave, valor]) => {
                const input = document.createElement("input");
                input.type = "hidden";
                input.name = clave;
                input.value = valor;
                form.appendChild(input);
            });
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
});
