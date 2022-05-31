var app = new Vue({
    el: '#myapp',
	data:{

        corte: '',
        servicio: '',
        serviciosDisponibles: [],
        ruta: '',
        rutas: [],
        usuariosLecturas: [],
        lecturaActual: [],
        consumo: [],
        estilos: [],
        novedad: [],
        showModal_novedades: false,
        listadoNovedades: [],
        posicionActual: '',
    },

    mounted: function(){

        this.valoresIniciales();
    },

    methods: 
    {
        valoresIniciales: function()
        {
            axios.post('vue/servicios_publicos/serv-lecturas.php')
            .then((response) => {
                app.corte = response.data.corte; 
                app.serviciosDisponibles = response.data.listadoServicios;  
                app.rutas = response.data.rutas;
            });
        },

        llenadoNovedad: function() {

            for (let i = 0; i < app.usuariosLecturas.length; i++) {
                            
                this.lecturaActual[i] = app.usuariosLecturas[i][8];
                this.consumo[i] = app.usuariosLecturas[i][9];
                this.novedad[i] = app.usuariosLecturas[i][10];
            }
        },

        buscaUsuarios: async function()
        {
            if (this.corte != '')
            {
                if (this.servicio != '')
                {
                    if (this.ruta != '')
                    {
                        await axios.post('vue/servicios_publicos/serv-lecturas.php?action=listausuarios&servicio='+this.servicio+'&ruta='+this.ruta+'&corte='+this.corte)
                        .then((response) => {

                            app.usuariosLecturas = response.data.datosUsuarios;
                            app.llenadoNovedad();
                        });       
    
                        
                    }
                    else
                    {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Falta infomación',
                            text: 'Seleccione una ruta'
                        })    
                    }
                }
                else
                {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Falta infomación',
                        text: 'Seleccione el servicio'
                    })
                }
            }
            else
            {
                let oops = "404 no encontre corte";
                throw new Error(oops);
            }
        },

        calcularConsumo: function(posicion)
        {
            var lecturaAnterior = this.usuariosLecturas[posicion][5];
            var lecturaActual = this.lecturaActual[posicion];
            var consumoActual = lecturaActual - lecturaAnterior;

            if (consumoActual < 0)
            {
                this.estilos[posicion] = "text-align: center; background: red;";
            }
            else
            {
                this.estilos[posicion] = "text-align: center;";
            }

            this.consumo[posicion] = consumoActual;
            this.consumo = Object.values(this.consumo);
        },

        guardar: function()
        {
            if (this.lecturaActual != '')
            {
                Swal.fire({
                    icon: 'question',
                    title: 'Seguro que quieres guardar?',
                    showDenyButton: true,
                    confirmButtonText: 'Guardar',
                    denyButtonText: 'Cancelar',
                    }).then((result) => {
                    if (result.isConfirmed) 
                    {
                        if (result.isConfirmed) {
                            var formData = new FormData();
    
                            for(let i=0; i <= this.usuariosLecturas.length-1; i++)
                            {
                                formData.append('lecturas[]', this.lecturaActual[i]);   
                                formData.append('consumos[]', this.consumo[i]);
                                formData.append('novedades[]', this.novedad[i]);
                                formData.append('clientes[]', this.usuariosLecturas[i][7]);
                            }

                            formData.append("corte", this.corte);
                            formData.append("servicio", this.servicio);
                            formData.append("ruta", this.ruta);
                            
                            axios.post('vue/servicios_publicos/serv-lecturas.php?action=guardar', formData)
                            .then((response) => {

                                console.log(response.data);
                                if(response.data.insertaBien){
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Se ha guardado con exito',
                                        showConfirmButton: false,
                                        timer: 1500
                                      }).then((response) => {
                                            app.redireccionar();
                                        });
                                }else{
                                    
                                    Swal.fire(
                                        'Error!',
                                        'No se pudo guardar.',
                                        'error'
                                    );
                                }
                            });
                            
                        }
                    } 
                    else if (result.isDenied) 
                    {
                        Swal.fire('Guardar cancelado', '', 'info')
                    }
                })   
            }
            else
            {
                Swal.fire({
                    icon: 'warning',
                    title: 'No se puede guardar',
                    text: 'Todas las lecturas estan vacias'
                })
            }
        },

        redireccionar: function()
        {
            location.href = "serv-lecturas.php";
        },

        ventanaCuenta: function(posicion){

            app.showModal_novedades = true;
            this.posicionActual = posicion;

            axios.post('vue/servicios_publicos/serv-lecturas.php?action=cargaNovedades')
            .then((response) => {

                app.listadoNovedades = response.data.listadoNovedades;
            });     
        },

        seleccionarNovedad: function(novedad) {

            this.novedad[this.posicionActual] = novedad[0];
            app.showModal_novedades = false;
        }
    }
});