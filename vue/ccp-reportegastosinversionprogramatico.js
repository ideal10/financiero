var app = new Vue({

    el: '#myapp',
    data: {
        mostrar_resultados_proyectos: false,
        proyectos: [],
        proyectos_det_indicador: [],
        sector: ''
    },

    mounted: function(){
        this.buscarProyectos();
    },

    methods: {

        buscarProyectos: async function(){
            await axios.post('vue/ccp-reportegastosinversionprogramatico.php')
            .then(function(response){
                app.proyectos = response.data.proyectos;
                //console.log(response.data);
            });
            this.proyectosDetalle();
        },

        proyectosDetalle: async function(){
            var formData = new FormData();

            for(i = 0; i < this.proyectos.length; i++){
                formData.append("proyectos[]", this.proyectos[i]);
            }
            //console.log(this.proyectos);
            await axios.post('vue/ccp-reportegastosinversionprogramatico.php?action=proyectoProgramatico', formData)
            .then(function(response){
                console.log(response.data);
                app.proyectos_det_indicador = response.data.proyectos_det_indicador;
                app.mostrar_resultados_proyectos = true;
                
            });
            console.log(this.proyectos_det_indicador);
            this.mostrarPantalla();
        }

    },
});