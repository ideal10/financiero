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
        observaciones: [],
        consumo: [],
        estilos: []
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

        buscaUsuarios: async function()
        {
            var fecha = document.getElementById('fecha').value;

            if (this.corte != '')
            {
                if (this.servicio != '')
                {
                    if (this.ruta != '')
                    {
                        if (fecha != '')
                        {
                            axios.post('vue/servicios_publicos/serv-lecturas.php?action=listausuarios&servicio='+this.servicio+'&ruta='+this.ruta+'&corte='+this.corte)
                            .then((response) => {
                                
                                app.usuariosLecturas = response.data.datosUsuariosLecturas;
                                app.lecturaActual = response.data.lecturasActuales;

                                for (let i = 0; i <= app.lecturaActual.length-1; i++) 
                                {
                                    var lecturaAnterior = this.usuariosLecturas[i][5];
                                    var lecturaActual = this.lecturaActual[i];
                                    var consumoActual = lecturaActual - lecturaAnterior;

                                    this.consumo[i] = consumoActual;
                                    this.consumo = Object.values(this.consumo);
                                    
                                    if (this.consumo[i] < 0)
                                    {
                                        this.estilos[i] = "text-align: center; background: red;";
                                    }
                                    else
                                    {
                                        this.estilos[i] = "text-align: center;";
                                    }
                                }
                            });                            
                        }
                        else
                        {
                            Swal.fire({
                                icon: 'warning',
                                title: 'Falta infomación',
                                text: 'Digite la fecha con la que se guardara la lectura'
                            })        
                        }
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
    
                            var lecturas = [];
                            var observaciones = [];
                            var idClientes = []; 
                            var consumo = [];

                            for(let i=0; i <= this.lecturaActual.length-1; i++)
                            {
                                if (this.observaciones[i] == undefined)
                                {
                                    this.observaciones[i] = '';
                                }

                                if (this.consumo[i] == undefined)
                                {
                                    this.observaciones[i] = '';
                                }

                                lecturas[i] = this.lecturaActual[i];
                                formData.append('lecturas[]', lecturas[i]);   
                                
                                consumo[i] = this.consumo[i];
                                formData.append('consumo[]', consumo[i]);

                                observaciones[i] = this.observaciones[i];
                                formData.append('observaciones[]', observaciones[i]);

                                idClientes[i] = this.usuariosLecturas[i][4];
                                formData.append('idClientes[]', idClientes[i]);
                            }
                            
                            var fecha = document.getElementById('fecha').value;

                            formData.append("corte", this.corte);
                            formData.append("servicio", this.servicio);
                            formData.append("ruta", this.ruta);
                            formData.append("fecha", fecha);
                            
                            axios.post('vue/servicios_publicos/serv-lecturas.php?action=guardar', formData)
                            .then((response) => {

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
        }

    }
});