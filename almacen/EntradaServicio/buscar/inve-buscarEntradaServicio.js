var app = new Vue({
    el: '#myapp',
	data:{

        error: '',
        loading: false,
        tabgroup1:'1',

        codigoEntrada: '',
        datos: [],
        estilos: [],
        existeInformacion: true,
    },

    mounted: function(){

    },

    computed: {
  
    },

    methods: 
    {
        formatonumero: function(valor){
            return new Intl.NumberFormat("en-US", {style: "currency", currency: "USD"}).format(valor);
        },

        buscar: async function() {

            var fechaIni = document.getElementById('fechaInicial').value;
            var fechaFin = document.getElementById('fechaFinal').value;

            if (this.codigoEntrada != '' || (fechaIni != '' && fechaFin != '')) { 
                
                if (fechaIni <= fechaFin) {
                     
                    await axios.post('almacen/EntradaServicio/buscar/inve-buscarEntradaServicio.php?action=buscar&consecutivo='+this.codigoEntrada+'&fechaIni='+fechaIni+'&fechaFin='+fechaFin)
                    .then((response) => {
                        
                        app.datos = response.data.datos;
                    }).catch((error) => {
                        this.error = true;
                        console.log(error)
                    }).finally(() => {

                        if (this.datos.length >= 1) {
                            this.existeInformacion = false;
                        }
                        else {
                            this.existeInformacion = true;
                        }
                    });     
                }
                else {
                    Swal.fire("Error", "Fecha inicial debe ser menor a fecha final", "warning");
                }
            }
            else {
                Swal.fire("Error", "Cantidad mayor de articulos debe ser mayor a cero", "warning");
            }
        },

        comprobarEstado: function(estado) {
            switch(estado){
                case 'S':
                    return 'Activo'
                break;

                case 'N':
                    return 'Anulado'
                break;

                case 'F':
                  return 'Finalizado'
                break;
            }
        },

        seleccionaEntrada: function(entrada) {

            //location.href="inve-visualizarEntradaServicio.php?cod="+entrada[0];
            var x = "inve-visualizarEntradaServicio.php?cod="+entrada[0];
            window.open(x, '_blank');
            window.focus();
        },
    }
});