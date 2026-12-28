/**
 * Tesorería > Herramientas > Relación Fuente - Banco. Los datos vienen de
 * app/Http/Controllers/Tesoreria/Herramientas/FuentesBancosController.php (ver
 * docs/es/tesoreria/relacion-fuente-banco.md).
 *
 * Son pocos cientos de filas: llegan todas y se filtran aquí.
 */
const urlBase = base_url + "/tesoreria/herramientas/fuentes-bancos/";
const permisos = document.getElementById("permisos").dataset;

const sinTildes = (texto) => texto.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
const textoDe = (fila) => sinTildes([fila.code, fila.name, fila.number ?? "", fila.holder_name ?? ""].join(" "));

/** Los dos lados de la relación, con el nombre que les da el servidor (LadoRelacion). */
const LADOS = {
    fuente: { boton: "Por fuente", titulo: "Fuentes", nombre: "Fuente", otras: "Cuentas bancarias", inactiva: "Fuera del catálogo", vacia: "Sin cuentas: se paga desde cualquiera", ayuda: "Número, banco, nombre o cuenta contable" },
    banco: { boton: "Por cuenta", titulo: "Cuentas bancarias", nombre: "Cuenta bancaria", otras: "Fuentes", inactiva: "No disponible", vacia: "Sin fuentes", ayuda: "Código o nombre de la fuente" },
};

const app = {
    data() {
        return {
            isLoading: false,
            isCargado: false,
            lados: LADOS,
            strLado: "fuente",
            strBuscar: "",
            strEstado: "con",
            arrFuentes: [],
            arrCuentas: [],
            arrRelacion: [],
            arrGiros: [],
            intVigencia: "",

            /** La fila que se edita, o null, y los códigos marcados del otro lado. */
            objEditar: null,
            arrElegidos: [],
            strBuscarOpciones: "",
        };
    },
    computed: {
        lado() {
            return LADOS[this.strLado];
        },
        claveOtro() {
            return this.strLado === "fuente" ? "banco" : "fuente";
        },
        otroLado() {
            return LADOS[this.claveOtro];
        },
        estados() {
            return { con: this.strLado === "fuente" ? "Con cuentas" : "Con fuentes", sin: this.strLado === "fuente" ? "Sin cuentas" : "Sin fuentes", revisar: "Por revisar", todas: "Todas" };
        },
        arrOtras() {
            return this.strLado === "fuente" ? this.arrCuentas : this.arrFuentes;
        },

        /** Las filas del lado elegido, con lo que tienen al otro y sus giros del año. */
        arrFilas() {
            const [propia, otra] = this.strLado === "fuente" ? ["source", "account"] : ["account", "source"];
            const otras = new Map(this.arrOtras.map((fila) => [fila.code, fila]));
            const relacion = Map.groupBy(this.arrRelacion, (par) => par[propia]);
            const giros = Map.groupBy(this.arrGiros, (giro) => giro[propia]);
            return (this.strLado === "fuente" ? this.arrFuentes : this.arrCuentas).map((fila) => {
                const relacionadas = (relacion.get(fila.code) ?? []).map((par) => otras.get(par[otra]));
                return {
                    ...fila,
                    relacionadas,
                    giros: (giros.get(fila.code) ?? []).reduce((total, giro) => total + giro.count, 0),
                    isBloqueada: this.strLado === "fuente" && relacionadas.length > 0 && relacionadas.every((cuenta) => !cuenta.active),
                    buscar: [fila, ...relacionadas].map(textoDe).join(" "),
                };
            });
        },
        filasPorEstado() {
            const textos = sinTildes(this.strBuscar).split(/\s+/);
            const filas = this.arrFilas.filter((fila) => textos.every((texto) => fila.buscar.includes(texto)));
            return {
                con: filas.filter((fila) => fila.relacionadas.length),
                // Primero las que más se giran: son las que falta relacionar.
                sin: filas.filter((fila) => !fila.relacionadas.length && fila.active).sort((a, b) => b.giros - a.giros),
                revisar: filas.filter((fila) => fila.relacionadas.length && (!fila.active || fila.relacionadas.some((otra) => !otra.active))),
                todas: filas,
            };
        },
        filas() {
            return this.filasPorEstado[this.strEstado];
        },
        textoVacio() {
            if (!this.isCargado) {
                return this.isLoading ? "Cargando…" : "No se pudo cargar la relación. Recargue la página.";
            }
            return this.strEstado === "revisar" && this.strBuscar === "" ? "No hay nada por revisar." : "Nada coincide con la búsqueda.";
        },

        arrVistos() {
            return this.objEditar.relacionadas.map((otra) => otra.code);
        },
        isCambiado() {
            return this.objEditar !== null && [...this.arrElegidos].sort().join() !== [...this.arrVistos].sort().join();
        },
        /** Las que ya tenía van primero. Las inactivas solo salen si las tenía. */
        opciones() {
            const textos = sinTildes(this.strBuscarOpciones).split(/\s+/);
            const tenia = (opcion) => this.arrVistos.includes(opcion.code);
            return this.arrOtras
                .filter((opcion) => (opcion.active || tenia(opcion)) && textos.every((texto) => textoDe(opcion).includes(texto)))
                .sort((a, b) => tenia(b) - tenia(a) || this.girosEntre(this.objEditar, b) - this.girosEntre(this.objEditar, a));
        },
    },
    mounted() {
        this.cargar();
    },
    methods: {
        async pedir(ruta, datos = new FormData()) {
            this.isLoading = true;
            try {
                const response = await fetch(urlBase + ruta, { method: "POST", body: datos });
                const objData = await response.json();
                if (!objData.status) {
                    Swal.fire("Atención!", objData.msg, "warning");
                    return null;
                }
                return objData;
            } catch (error) {
                Swal.fire("Error", "No se pudo completar la acción. Intente de nuevo.", "error");
                return null;
            } finally {
                this.isLoading = false;
            }
        },

        async cargar() {
            const objData = await this.pedir("datos");
            if (objData === null) {
                return;
            }
            this.arrFuentes = objData.fuentes;
            this.arrCuentas = objData.cuentas;
            this.arrRelacion = objData.relacion;
            this.arrGiros = objData.giros;
            this.intVigencia = objData.vigencia;
            this.isCargado = true;
        },

        elegirLado(lado) {
            this.strLado = lado;
        },

        /** Una cuenta se conoce por su número; una fuente, por su código. */
        titulo(fila) {
            return fila.number || fila.code;
        },
        detalle(fila) {
            return fila.number === undefined ? fila.name : [fila.holder_name, fila.type, fila.code, fila.name].filter(Boolean).join(" · ");
        },

        girosEntre(fila, opcion) {
            const [fuente, cuenta] = this.strLado === "fuente" ? [fila.code, opcion.code] : [opcion.code, fila.code];
            return this.arrGiros.find((giro) => giro.source === fuente && giro.account === cuenta)?.count ?? 0;
        },

        editar(fila) {
            this.objEditar = fila;
            this.arrElegidos = fila.relacionadas.map((otra) => otra.code);
            this.strBuscarOpciones = "";
            this.$nextTick(() => this.$refs.buscarOpciones?.focus());
        },

        async cerrar() {
            if (this.isCambiado) {
                const { isConfirmed } = await Swal.fire({ icon: "question", title: "¿Salir sin guardar?", text: "Los cambios que hizo se pierden.", showCancelButton: true, confirmButtonText: "Salir sin guardar", cancelButtonText: "Seguir editando" });
                if (!isConfirmed) {
                    return;
                }
            }
            this.objEditar = null;
        },

        /** Se quita solo con permiso de eliminar y se agrega solo con el de crear; una fuente o cuenta que ya no sirve no recibe nuevas. */
        sePuedeMarcar(opcion) {
            return this.arrVistos.includes(opcion.code) ? permisos.quitar === "1" : permisos.agregar === "1" && this.objEditar.active;
        },

        /** Las fuentes que con este cambio empiezan a tener cuentas fijas y las que dejan de tenerlas. */
        efecto() {
            const cuentas = new Map();
            this.arrRelacion.forEach((par) => cuentas.set(par.source, (cuentas.get(par.source) ?? 0) + 1));
            const cambio = (antes, despues, fuente) => ({ fuente, limita: antes === 0 && despues > 0, libera: antes > 0 && despues === 0 });
            const agregadas = this.arrElegidos.filter((codigo) => !this.arrVistos.includes(codigo));
            const quitadas = this.arrVistos.filter((codigo) => !this.arrElegidos.includes(codigo));
            const cambios = this.strLado === "fuente"
                ? [cambio(this.arrVistos.length, this.arrElegidos.length, this.objEditar.code)]
                : [...agregadas.map((fuente) => [fuente, 1]), ...quitadas.map((fuente) => [fuente, -1])].map(([fuente, suma]) => cambio(cuentas.get(fuente) ?? 0, (cuentas.get(fuente) ?? 0) + suma, fuente));
            return {
                limita: cambios.filter((uno) => uno.limita).map((uno) => uno.fuente),
                libera: cambios.filter((uno) => uno.libera).map((uno) => uno.fuente),
            };
        },

        async guardar() {
            const { limita, libera } = this.efecto();
            const textos = [];
            if (limita.length) {
                textos.push(`Hoy se paga desde cualquier cuenta y, por transferencia, pasará a pagarse solo desde sus cuentas relacionadas: fuente ${limita.join(", ")}.`);
            }
            if (libera.length) {
                textos.push(`Queda sin cuentas y se podrá pagar desde cualquiera: fuente ${libera.join(", ")}.`);
            }
            if (textos.length) {
                const { isConfirmed } = await Swal.fire({ icon: "question", title: "Cambia desde dónde se paga", text: textos.join(" "), showCancelButton: true, confirmButtonText: "Guardar", cancelButtonText: "Seguir editando" });
                if (!isConfirmed) {
                    return;
                }
            }
            const formData = new FormData();
            formData.append("lado", this.strLado);
            formData.append("codigo", this.objEditar.code);
            this.arrElegidos.forEach((codigo) => formData.append("elegidos[]", codigo));
            this.arrVistos.forEach((codigo) => formData.append("vistos[]", codigo));
            const objData = await this.pedir("guardar", formData);
            if (objData === null) {
                return;
            }
            this.objEditar = null;
            await this.cargar();
            Swal.fire("Guardado", objData.msg, "success");
        },

        excel() {
            const form = document.createElement("form");
            form.method = "post";
            form.target = "_blank";
            form.action = urlBase + "excel";
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);
        },
    },
};

Vue.createApp(app).mount("#myapp");
