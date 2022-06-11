var app = new Vue({
    el: '#myapp',
	data:{

        loading: false,
        numCierre: '',
        numBilletes: 0,
        numMonedas: 0,
        numConsignaciones: 0,
        numCheques: 0,
        totalConteo: 0,
    },

    mounted: function(){

        this.cargarFecha();
    },

    computed: {
        operacion() {
            this.totalConteo = parseInt(this.numBilletes) + parseInt(this.numMonedas) + parseInt(this.numConsignaciones) + parseInt(this.numCheques);
        }
    },

    methods: 
    {
        cargarFecha: function(){
            
            const fechaAct = new Date().toJSON().slice(0,10).replace(/-/g,'/');
            const fechaArr = fechaAct.split('/');
            const fechaV = fechaArr[2]+'/'+fechaArr[1]+'/'+fechaArr[0];
            document.getElementById('fecha').value = fechaV;
        },

        traerRecaudos: async function() {

            var fecha = document.getElementById('fecha').value;
            var fechaCierre = document.getElementById('diaCierre').value;

            if (fecha != '' && fechaCierre != '') {

                await axios.post('vue/servicios_publicos/serv-cierreDiarioDOCE.php?action=listadoRecaudos&diaCierre='+fechaCierre)
                .then((response) => {
                    
                }).catch((error) => {
                    this.error = true;
                    console.log(error)
                }).finally(() => {
                    this.loading =  false;
                }); 
            }
            else {
                Swal.fire({
                    icon: 'warning',
                    title: 'Falta infomación',
                    text: 'Debes seleccionar las dos fechas'
                })    
            }
        }
    }
});