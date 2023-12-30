
const URL = 'presupuesto_ccpet/clasificadores/ccp-generarclasificadorgastos.php';
import { ordenarArbol, buscaNombreRubros, filtroEnArrayDeObjetos, traeParametros} from './../../funciones.js'

const app = Vue.createApp({
    data() {
      return {
        results: [],
        results_seleccionados: [],
        results_seleccionadosOrd: [],
        show_table_search: false,
        show_resultados: true,
        show_resultados_seleccionados: false,
        get_code: [],
        get_code_1: [],
        myStyle: {
            backgroundColor: '#12DB67',
            color: 'white'
        },
        myStyleMayor: {
            'font-weight': 'bold',
        },
        name_clasificador: '',

        loading: false,
        rubrosInicial: [],
        rubrosAd: [],
        rubrosJoin: [],
        rubrosTrasladosCred: [],
        accounts: [],
        accountsAux: [],
        accountsMayor: [],
        fuentes: [],
        arbol: [],
        arbolInv: [],
        rubrosInv: [],
        rubrosAdInv: [],
        rubrosTrasladosCredInv: [],
        nombreRubrosInv: [],
        buscar_rubro: '',
        resultsBuscar: [],
        arbolGeneral:[],
        vigencia: 0,
        years: [],
        rubrosClasificador: [],
        idClasificador: 0,
        checkTodo: false,
      }
    },

    async mounted() {
        this.loading = false;
        await this.cargayears();
        await this.cargarParametros();
        await this.cargarClasificador();
    },

    computed: {
        mostrarCheck(){
            return this.buscar_rubro.length > 2 ? true : false
        },
    },

    methods: {

        cargayears: async function(){
			await axios.post('vue/presupuesto_ccp/ccp-bancoproyectos.php?buscar=years')
			.then(
				(response)=>
				{
					this.years=response.data.anio;
					var idanio=response.data.anio.length -1;
					if (idanio>=0){this.vigencia = response.data.anio[idanio][0];}
					else{this.vigencia ='';}
				}
            );
            
		},

        async cargarClasificador(){
            this.loading = true;

            let nameClasificador = traeParametros('name_clasificador');
            this.name_clasificador = nameClasificador == undefined ? '' : nameClasificador;

            let formData = new FormData();
            this.idClasificador = traeParametros('id_clasificador');
            formData.append("id_clasificador", this.idClasificador);

            await axios.post(URL + '?action=buscaRubrosClasificador', formData)
            .then((response) => {
                this.rubrosClasificador = response.data.clasificadorSelDet;
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                this.loading = false;
                this.organizarClasificador(this.rubrosClasificador);
            });
            
        },

        organizarClasificador(data){
            const res = data.map( element => {
                return { 0: element[0], 1: element[1], 2: element[2] }
            });
            res.map((element) => {
                this.seleccionaCodigosCheck(element);
            });
            
            this.ordenarArbolCheck();
            
        },

        seleccionaCodigosCheck(codigos){

            const parsedobj = JSON.stringify(this.results_seleccionados);

            if(parsedobj.includes(codigos[0])){
                this.removeItemFromArr(codigos);
            }else{
                this.results_seleccionados.push(codigos);
            }
        },

        async ordenarArbolCheck(){
            this.results_seleccionadosOrd = await ordenarArbol(this.arbolGeneral, this.results_seleccionados);
            
            this.show_resultados_seleccionados = this.results_seleccionados.length > 0 ? true : false;
        },

        async cargarParametros(){

            this.loading = true;

            let formData = new FormData();
            formData.append("vigencia", this.vigencia);

            await axios.post(URL, formData)
            .then((response) => {
                this.rubrosInicial = response.data.rubrosInicial;
                this.rubrosAd = response.data.rubrosAd;
                this.rubrosTrasladosCred = response.data.rubrosTrasladosCred;
                this.accounts = response.data.accounts;
                this.fuentes = response.data.fuentes;
                this.rubrosInv = response.data.rubrosInv;
                this.rubrosAdInv = response.data.rubrosAdInv;
                this.rubrosTrasladosCredInv = response.data.rubrosTrasladosCredInv;
                this.nombreRubrosInv = response.data.nombreRubrosInv;
            }).catch((error) => {
                this.error = true;
                console.log(error)
            }).finally(() => {
                this.loading = false;
                this.auxiliarMayor();
                this.orderAccounts();
            });
        },


        async orderAccounts(){

            //concatenar y filtrar los rubros que se utilizaron en el presupuesto inicial, adicion y traslados cred.
            const rubros = this.rubrosInicial.concat(this.rubrosAd, this.rubrosTrasladosCred);
            const arrPuro = rubros.map((e) => {
                return e[0]
            });

            const dataArrSet = new Set(arrPuro);
            const dataArr = Array.from(dataArrSet);

            const nombresRubros = this.accountsAux.concat(this.fuentes);

            //this.rubrosJoin = buscaNombreRubros([...dataArr], this.accountsAux, this.fuentes);
            this.rubrosJoin = buscaNombreRubros(dataArr, nombresRubros);
            console.log(this.rubrosJoin);
            /* this.arbol = await ordenarArbol(this.accountsMayor, this.rubrosJoin); */

            const rubrosInv = this.rubrosInv.concat(this.rubrosAdInv, this.rubrosTrasladosCredInv);
            const arrPuroInv = rubrosInv.map((e) => {
                return e[0]
            });

            const dataArrInvSet = new Set(arrPuroInv);
            const dataArrInv = Array.from(dataArrInvSet);

            const nombresRubrosInv = this.nombreRubrosInv.concat(this.fuentes);

            this.rubrosJoinInv = buscaNombreRubros(dataArrInv, nombresRubrosInv);

            this.arbolGeneral = this.accountsMayor.concat(this.nombreRubrosInv);

            this.results = this.rubrosJoin.concat(this.rubrosJoinInv);
            this.resultsBuscar = [...this.results];

        },

        auxiliarMayor(){
            this.accountsAux = this.accounts.filter(element => element[2] == 'C');
            this.accountsMayor = this.accounts.filter(element => element[2] == 'A');
        },

        estaEnArray(codigos){
            const parsedobj = JSON.stringify(this.results_seleccionados);
            return parsedobj.includes(codigos[0])
        },

        removeItemFromArr(item){
            let i = this.results_seleccionados.findIndex(element => element[0] === item[0]);
            if ( i !== -1 ) {
                this.results_seleccionados.splice( i, 1 );
            }
        }, 

        async seleccionaCodigos(codigos){
            const parsedobj = JSON.stringify(this.results_seleccionados);
            if(parsedobj.includes(codigos[0])){
                this.removeItemFromArr(codigos);
            }else{
                this.results_seleccionados.push(codigos);
            }

            this.results_seleccionadosOrd = await ordenarArbol(this.arbolGeneral, this.results_seleccionados);
            
            this.show_resultados_seleccionados = this.results_seleccionados.length > 0 ? true : false;
        },

        async buscarRubro(){

            this.results = [];
            var text = this.buscar_rubro;
            const data = this.resultsBuscar;
            this.results = await filtroEnArrayDeObjetos({'data': data, 'text': text});

        },

        async editClasificador(){

            if(this.name_clasificador != ''){
                if(this.results_seleccionadosOrd.length > 0){
                    
                    Swal.fire({
                        title: 'Esta seguro de editar?',
                        text: "editar clasificador presupuestal de gastos, confirmar campos!",
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: 'Si, editar!'
                    }).then((result) => {
                        if (result.isConfirmed) {

                            this.loading = true;

                            var formData = new FormData();
                            formData.append("nombre_clasificador", this.name_clasificador);
                            formData.append("id_clasificador", this.idClasificador);
                            
                            axios.post(URL+'?action=editarCab', formData)
                            .then((response) => {
                                
                                if(response.data.id_cab != ''){
                                    var formData1 = new FormData();

                                    for(let i=0; i <= this.results_seleccionadosOrd.length-1; i++){
                                        const val = Object.values(this.results_seleccionadosOrd[i]).length;
                                        
                                        for(let x = 0; x <= val; x++){
                                            formData1.append("detallesAd["+i+"][]", Object.values(this.results_seleccionadosOrd[i])[x]);
                                        }
                                        
                                    }

                                    formData1.append("id_clasificador", this.idClasificador);

                                    axios.post(URL+'?action=editarDet', formData1)
                                    .then((response) => {
                                        if(response.data.insertaBien){
                                            Swal.fire({
                                                position: 'top-end',
                                                icon: 'success',
                                                title: 'El clasificador se edit&oacute; con Exito',
                                                showConfirmButton: false,
                                                timer: 1500
                                            }).then((response) => {
                                                    /* this.redireccionar(); */
                                                });
                                        }else{
                                            
                                            Swal.fire(
                                                'Error!',
                                                'No se pudo editar.',
                                                'error'
                                            );
                                        }
                                    })

                                }

                            }).catch((error) => {
                                this.error = true;
                                console.log(error)
                            }).finally(() => {
                                this.loading = false;
                            });
                        }
                    })

                }else{
                    Swal.fire(
                        'Falta seleccionar rubros.',
                        'Seleccione los rubros con los que desea crear el clasificador dando clic en el listado.',
                        'warning'
                    )
                }
            }else{
                Swal.fire(
                    'Falta digitar el nombre del clasificador.',
                    'Digite el nombre del clasificador en la casilla correspondiente.',
                    'warning'
                )
            }            
           
        },
        //metodos par aeste archivo

        redireccionar(){
            location.href ="ccp-generarclasificadorgastos.php";
        },

        toFormData(obj){
            var form_data = new FormData();
            for(var key in obj){
                form_data.append(key, obj[key]);
            }
            return form_data;
        },

        selTodo(){
            let timerInterval
            Swal.fire({
                title: 'Buscando y organizando mayores de los rubros seleccionados!',
                html: '<b></b>',
                timer: 6000,
                timerProgressBar: true,
                didOpen: () => {
                    Swal.showLoading()
                    const b = Swal.getHtmlContainer().querySelector('b')
                    timerInterval = setInterval(() => {
                    b.textContent = Swal.getTimerLeft()
                    }, 100)
                },
                willClose: () => {
                    clearInterval(timerInterval)
                }
            }).then((result) => {
                this.checkTodo = !this.checkTodo;
                this.results.map(element => {
                    this.seleccionaCodigosCheck(element);
                })
                this.ordenarArbolCheck();
                /* Read more about handling dismissals below */
                if (result.dismiss === Swal.DismissReason.timer) {
                    /* console.log('I was closed by the timer') */
                }
            })

        },
    }
})

app.mount('#myapp')