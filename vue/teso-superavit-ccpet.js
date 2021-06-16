var app = new Vue({
    el: '#myapp',
    data:{
        acuerdos: [],
        ingresos: [],
        acuerdo: '',
    },
    mounted:
        function(){
            this.cargaAcuerdos();
    },
    methods:{
        cargaAcuerdos: async function()
		{
			await axios.post('vue/presupuesto_ccp/teso-superavit-ccpet.php')
			.then(
				(response)=>
				{
					app.acuerdos = response.data.acuerdos;
				}
			);
		},

        mostrarIngresos: async function()
        {
            await axios.post('vue/presupuesto_ccp/teso-superavit-ccpet.php?buscar=buscarAcuerdos&acuerdo='+this.acuerdo)
			.then(
				(response)=>
				{
                    console.log(response.data.codigos);
					app.ingresos = response.data.codigos;
				}
			);
            var clasificador;
            for(i = 0; i > this.ingresos.length; i++){
                switch(this.ingresos[i][3])
                {
                    case 0:
                    
                        break;
                    case 1:
                        
                        break;
                    case 2:
                        //t = subproducto
                        break;
                    case 3:
                        //t = subclase
                        break;
                }
            } 
        },
        
    },
});
