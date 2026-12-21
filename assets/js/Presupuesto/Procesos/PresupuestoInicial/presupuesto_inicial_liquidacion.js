/**
 * Presupuesto > Captura de presupuesto inicial > Liquidación del presupuesto
 * inicial. Los datos y la finalización vienen de
 * app/Http/Controllers/Presupuesto/Procesos/PresupuestoInicial/LiquidacionPresupuestoController.php
 * (ver docs/es/presupuesto/liquidacion-presupuesto-inicial.md).
 */
const url = (ruta) => base_url + "/" + ruta;
const urlBase = url("presupuesto/procesos/presupuesto-inicial/liquidacion/");

/** Lo que se muestra del detalle; los nombres de los grupos son los de LiquidacionPresupuesto::NOMBRES_GRUPOS. */
const GRUPOS = { todos: "Todo", ingresos: "Ingresos", funcionamiento: "Funcionamiento y deuda", inversion: "Inversión" };
const NOMBRES_GRUPOS = {
    ingresos: "Ingresos",
    funcionamiento: "Gastos de funcionamiento y servicio de la deuda",
    inversion: "Gastos de inversión",
};

/** Como CierrePresupuestoInicialRecorder::LARGO_MINIMO_MOTIVO y LARGO_MAXIMO_MOTIVO. */
const MOTIVO = { minimo: 10, maximo: 300 };

const totalesVacios = () => ({ ingresos: 0, funcionamiento: 0, inversion: 0, gastos: 0, diferencia: 0 });

const alerta = (texto, icono = "warning") => Swal.fire({ icon: icono, title: icono == "error" ? "Error!" : "Atención!", text: texto, confirmButtonText: "Continuar" });

async function post(ruta, datos) {
    const formData = new FormData();
    Object.entries(datos).forEach(([clave, valor]) => formData.append(clave, valor ?? ""));
    try {
        const response = await fetch(urlBase + ruta, { method: "POST", body: formData });
        return await response.json();
    } catch (error) {
        return { status: false, msg: "No se pudo comunicar con el servidor." };
    }
}

const app = {
    data() {
        return {
            grupos: GRUPOS,
            arrVigencias: [],
            strVigencia: "",
            arrBases: [],
            blnRed: false,
            arrDependencias: [],
            objTotales: totalesVacios(),
            intDescuadradas: 0,
            arrSinLeer: [],
            arrActos: [],
            objCierre: null,
            blnHayTablaCierre: true,
            blnPuedeFinalizar: false,
            intActo: 0,
            strBuscar: "",
            strDependencia: "",
            strGrupo: "todos",
            blnCargando: false,
            blnGuardando: false,
        };
    },
    computed: {
        arrActosActivos() {
            return this.arrActos.filter((acto) => acto.estado == "S");
        },
        objActo() {
            return this.arrActosActivos.find((acto) => acto.id == this.intActo) ?? null;
        },
        actoCuadra() {
            return this.objActo !== null && Math.abs(this.objActo.valor - this.objTotales.ingresos) < 0.005;
        },
        /** Lo que exige CierrePresupuestoInicialRecorder::finalizar(), para verlo antes de intentarlo. */
        requisitos() {
            const descuadradas = this.intDescuadradas;
            return [
                { clave: "captura", texto: "Hay presupuesto de ingresos capturado", cumple: this.objTotales.ingresos > 0 },
                {
                    clave: "iguales",
                    texto: Math.abs(this.objTotales.diferencia) < 0.005 ? "Los ingresos y los gastos son iguales" : "Los ingresos y los gastos difieren en $" + this.formato(this.objTotales.diferencia),
                    cumple: Math.abs(this.objTotales.diferencia) < 0.005,
                },
                {
                    clave: "fuentes",
                    texto: descuadradas ? descuadradas + (descuadradas == 1 ? " fuente no cuadra" : " fuentes no cuadran") : "Cada fuente cuadra",
                    cumple: descuadradas == 0,
                    enlace: url("presupuesto/procesos/presupuesto-inicial/diferencia-fuentes/buscar"),
                    textoEnlace: "Revisar las fuentes",
                },
                { clave: "bases", texto: "Se leyeron todas las bases de la red", cumple: this.arrSinLeer.length == 0 },
                {
                    clave: "acto",
                    texto: this.objActo ? (this.actoCuadra ? "El acto elegido tiene el valor del presupuesto" : "El valor del acto no es el total del presupuesto") : "Elija el acto administrativo de presupuesto inicial",
                    cumple: this.actoCuadra,
                },
            ];
        },
        puedeFinalizar() {
            return this.blnHayTablaCierre && this.requisitos.every((requisito) => requisito.cumple);
        },
        /** Crear un acto de presupuesto inicial por el total, en otra pestaña (ver acto_administrativo_crear.js). */
        urlCrearActo() {
            return url("presupuesto/procesos/acto-administrativo/crear") + "?" + new URLSearchParams({ tipo: "I", valor: String(this.objTotales.ingresos || 0) }).toString();
        },
        /** Las filas del detalle con los filtros: los encabezados (base, dependencia, grupo) solo si algo de ellos se ve. */
        filasVisibles() {
            const texto = this.strBuscar.trim().toLowerCase();
            const filas = [];
            for (const base of this.arrBases) {
                const deBase = [];
                for (const dependencia of base.dependencias) {
                    const llave = base.nombre + "|" + dependencia.codigo;
                    if (this.strDependencia && this.strDependencia != llave) {
                        continue;
                    }
                    const deDependencia = [];
                    for (const grupo of dependencia.grupos) {
                        if (this.strGrupo != "todos" && this.strGrupo != grupo.tipo) {
                            continue;
                        }
                        const esIngreso = grupo.tipo == "ingresos";
                        const lineas = grupo.filas.filter((fila) => !texto || (fila.rubro + " " + fila.nombre).toLowerCase().includes(texto));
                        if (!lineas.length) {
                            continue;
                        }
                        const total = grupo.filas.reduce((suma, fila) => suma + (fila.tipo == "rubro" ? Number(fila.valor) : 0), 0);
                        deDependencia.push({ tipo: "grupo", rubro: "", nombre: NOMBRES_GRUPOS[grupo.tipo], ingresos: esIngreso ? total : null, gastos: esIngreso ? null : total });
                        lineas.forEach((fila) => deDependencia.push({ tipo: fila.tipo, rubro: fila.rubro, nombre: fila.nombre, ingresos: esIngreso ? fila.valor : null, gastos: esIngreso ? null : fila.valor, profundidad: fila.profundidad ?? 0 }));
                    }
                    if (deDependencia.length) {
                        const totales = this.arrDependencias.find((d) => this.llave(d) == llave) ?? { ingresos: 0, gastos: 0 };
                        deBase.push({ tipo: "dependencia", rubro: dependencia.codigo, nombre: dependencia.nombre || "Dependencia " + dependencia.codigo, ingresos: totales.ingresos, gastos: totales.gastos }, ...deDependencia);
                    }
                }
                if (deBase.length) {
                    if (this.blnRed) {
                        filas.push({ tipo: "base", rubro: base.codigo, nombre: base.nombre, ingresos: null, gastos: null });
                    }
                    filas.push(...deBase);
                }
            }
            return filas;
        },
    },
    mounted() {
        this.cargar();
    },
    methods: {
        formato(valor) {
            return Number(valor || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        },
        fecha(ymd) {
            const partes = String(ymd || "").slice(0, 10).split("-");
            return partes.length == 3 ? partes[2] + "/" + partes[1] + "/" + partes[0] : ymd;
        },
        fechaHora(valor) {
            return this.fecha(valor) + " " + String(valor || "").slice(11, 16);
        },
        recortar(texto, largo = 70) {
            return texto.length > largo ? texto.slice(0, largo - 1) + "…" : texto;
        },
        llave(dependencia) {
            return dependencia.base + "|" + dependencia.codigo;
        },

        async cargar() {
            this.blnCargando = true;
            const respuesta = await post("datos", { vigencia: this.strVigencia });
            this.blnCargando = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            this.arrVigencias = respuesta.vigencias;
            this.strVigencia = respuesta.vigencia;
            this.arrBases = respuesta.bases;
            this.blnRed = respuesta.red;
            this.arrDependencias = respuesta.dependencias;
            this.objTotales = respuesta.totales;
            this.intDescuadradas = respuesta.fuentes_descuadradas;
            this.arrSinLeer = respuesta.sin_leer;
            this.arrActos = respuesta.actos;
            this.objCierre = respuesta.cierre;
            this.blnHayTablaCierre = respuesta.hay_tabla_cierre;
            this.blnPuedeFinalizar = respuesta.puede_finalizar;
            if (!this.arrDependencias.some((d) => this.llave(d) == this.strDependencia)) {
                this.strDependencia = "";
            }
            if (!this.arrActosActivos.some((acto) => acto.id == this.intActo)) {
                const conElTotal = this.arrActosActivos.filter((acto) => Math.abs(acto.valor - this.objTotales.ingresos) < 0.005);
                this.intActo = conElTotal.length == 1 ? conElTotal[0].id : 0;
            }
        },

        async finalizar() {
            if (this.blnGuardando || !this.puedeFinalizar) {
                return;
            }
            const confirmacion = await Swal.fire({
                icon: "question",
                title: "¿Finalizar el presupuesto inicial de " + this.strVigencia + "?",
                text: "Queda amarrado al acto N° " + this.objActo.consecutivo + " del " + this.fecha(this.objActo.fecha) + ", que pasa a Finalizado. Las capturas de ingresos, gastos e inversión de la vigencia ya no se podrán cambiar.",
                showCancelButton: true,
                confirmButtonText: "Sí, finalizar",
                cancelButtonText: "Cancelar",
            });
            if (!confirmacion.isConfirmed) {
                return;
            }
            this.blnGuardando = true;
            const respuesta = await post("finalizar", { vigencia: this.strVigencia, acto: this.intActo });
            this.blnGuardando = false;
            if (!respuesta.status) {
                alerta(respuesta.msg, "error");
                return;
            }
            await Swal.fire({ icon: "success", title: "Listo", text: respuesta.msg, timer: 1800, showConfirmButton: false });
            await this.cargar();
        },

        async quitarFinalizado() {
            if (this.blnGuardando) {
                return;
            }
            const respuesta = await Swal.fire({
                icon: "question",
                title: "Quitar el finalizado",
                text: "El acto vuelve a quedar activo y las capturas de " + this.strVigencia + " se podrán cambiar. Escriba por qué; quedará en la auditoría.",
                input: "textarea",
                inputPlaceholder: "Motivo para quitar el finalizado",
                inputAttributes: { maxlength: String(MOTIVO.maximo) },
                showCancelButton: true,
                confirmButtonText: "Quitar el finalizado",
                cancelButtonText: "Cancelar",
                inputValidator: (valor) => {
                    const largo = (valor ?? "").trim().length;
                    if (largo < MOTIVO.minimo) {
                        return "Escriba al menos " + MOTIVO.minimo + " caracteres.";
                    }
                    return largo > MOTIVO.maximo ? "Máximo " + MOTIVO.maximo + " caracteres." : undefined;
                },
            });
            if (!respuesta.isConfirmed) {
                return;
            }
            this.blnGuardando = true;
            const resultado = await post("reabrir", { vigencia: this.strVigencia, motivo: respuesta.value.trim() });
            this.blnGuardando = false;
            if (!resultado.status) {
                alerta(resultado.msg, "error");
                return;
            }
            await Swal.fire({ icon: "success", title: "Listo", text: resultado.msg, timer: 1800, showConfirmButton: false });
            await this.cargar();
        },

        exportar(formatoArchivo) {
            if (!this.strVigencia) {
                alerta("Seleccione una vigencia.");
                return;
            }
            window.open(urlBase + formatoArchivo + "?" + new URLSearchParams({ vigencia: this.strVigencia }).toString(), "_blank");
        },
    },
};

const App = Vue.createApp(app);
App.mount("#myapp");
