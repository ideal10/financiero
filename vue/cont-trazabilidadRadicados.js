/**
 * RETIRED: the endpoint of the legacy Trazabilidad documentos radicados stock
 * de almacén and Trazabilidad entradas almacén pages
 * (cont-trazabilidadRadicados.php and cont-trazabilidadEntradasAlmacen.php),
 * which now forward to
 * contabilidad/herramientas/estado-comprobantes/trazabilidad-radicados and
 * trazabilidad-entradas-almacen
 * (app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/TrazabilidadAlmacenController.php,
 * Modules\Contabilidad\TrazabilidadAlmacen). Nothing else calls it. The code
 * below is kept only as a record.
 * See docs/es/contabilidad/trazabilidad-almacen.md.
 */
var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        destinosCompra: [],
        ordenPagos: [],
        entradas: [],
        almacen: [],
        datosDestinoCompra: [],
    },

    mounted: function(){

    },

    methods: 
    {
        buscarInformacion: async function() {

            var fechaIni = document.getElementById('fechaIni').value;
            var fechaFin = document.getElementById('fechaFin').value;

            if (fechaIni != '' && fechaFin != '') {

                await axios.post('vue/cont-trazabilidadRadicados.php?action=informeTrazabilidad&fechaIni='+fechaIni+'&fechaFin='+fechaFin)
                .then((response) => {
                    console.log(response.data);
                    app.destinosCompra = response.data.destinoCompra;
                    app.ordenPagos = response.data.ordenPagos;
                    app.entradas = response.data.entradas;
                }).catch((error) => {
                    this.error = true;
                    console.log(error)
                }).finally(() => {
                    
                });    
            }
            else {

                Swal.fire("Error", "Ingrese las fechas", "error");
            }
        },

        buscarEntradas: async function() {

            var fechaIni = document.getElementById('fechaIni').value;
            var fechaFin = document.getElementById('fechaFin').value;

            if (fechaIni != '' && fechaFin != '') {

                await axios.post('vue/cont-trazabilidadRadicados.php?action=buscarEntradas&fechaIni='+fechaIni+'&fechaFin='+fechaFin)
                .then((response) => {
                    console.log(response.data);
                    app.almacen = response.data.almacen;
                    app.datosDestinoCompra = response.data.datosDestinoCompra;
                }).catch((error) => {
                    this.error = true;
                    console.log(error)
                }).finally(() => {
                    
                });    
            }
            else {

                Swal.fire("Error", "Ingrese las fechas", "error");
            }
        }
    }
});