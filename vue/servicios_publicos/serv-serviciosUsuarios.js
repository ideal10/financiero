var app = new Vue({
    el: '#myapp',
	data:{
        cod_usuario: '',
        idCliente: '',
        showModalUsuarios: false,
        usuarios: [],
    },

    mounted: function(){

        this.usuariosDisponibles();
        //console.log(this.usuarios);
    },

    methods: 
    {
        modalUsuarios: function()
        {
            app.showModalUsuarios = true;
        },

        usuariosDisponibles: async function()
        {
            await axios.post('vue/servicios_publicos/serv-serviciosUsuarios.php')
            .then((response) => {

                console.log(response.data.usuarios22);
                //app.usuarios = response.data.usuarios;   
            });

            // console.log(this.usuarios);
        },
    }
});