var app = new Vue({
    el: '#myapp',
	data:{
        cod_usuario: '',
        idCliente: '',
        showModalUsuarios: false,
        usuarios: []
    },

    mounted: function(){
        
    },

    methods: 
    {
        modalUsuarios: function()
        {
            app.showModalUsuarios = true;
        },

        usuariosDisponibles: function()
        {
            axios.post('vue/servicios_publicos/serv-serviciosUsuarios.php')
            .then((response) => {
                
            });
        }
    }
});