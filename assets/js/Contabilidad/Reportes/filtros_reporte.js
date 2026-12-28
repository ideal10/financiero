/**
 * What the filters of the trial balances, the ledgers and the official books
 * have in common, as a mixin: they fold, and a note above them says what comes
 * next, or that a filter changed after generating. The screen brings
 * filtros() (what it sends), objGenerado (the filters of the last Generar) and
 * the option `avisos`: { inicial, generado, exportaciones }.
 */
export const filtrosReporte = {
    data() {
        return { isFiltrosOcultos: false };
    },
    computed: {
        /** A filter changed since the report was generated: the table and the exports still use the old ones. */
        isDesactualizado() {
            return this.objGenerado !== null && Object.entries(this.filtros()).some(([clave, valor]) => this.objGenerado[clave] !== valor);
        },
        strAviso() {
            const { inicial, generado, exportaciones } = this.$options.avisos;
            if (this.isDesactualizado) {
                return `Cambió los filtros: la tabla${exportaciones} siguen con los anteriores. Pulse Generar para actualizarlos.`;
            }
            return this.objGenerado ? generado : inicial;
        },
    },
    watch: {
        /** Folding the filters makes the table taller, so a table drawn in batches may need more rows. */
        isFiltrosOcultos() {
            this.$nextTick(() => this.programarAjuste?.());
        },
    },
    methods: {
        /** d/m/Y of a Y-m-d date; blank stays blank. */
        fechaDmy: (fecha) => (fecha ? fecha.split("-").reverse().join("/") : ""),
    },
};
