const URL = 'servicios_publicos/facturas/controllers/imprimirFacturas_controller.php';

var app = new Vue({
    el:"#myapp",
    data() {
        return {
            isLoading: false,
            txtSearch: '',
            txtResultados: 0,
            modalPeriodo: false,
            periodos: [],
            periodos_copy: [],
            rutas: [],
            periodoId: 0,
            periodo: '',
            rutaId: 0,
            namePdf: '',

            data: [],
        }
    },
    mounted() {
        this.getData();
    },
    methods: {
        //trae datos del crear
        async getData() {
            const formData = new FormData();
            formData.append("action","get_data");
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            if (objData.status) {
                this.periodos_copy = this.periodos = objData.periodos;
                this.txtResultados = this.periodos_copy.length;
                this.rutas = objData.rutas;
                this.namePdf = objData.namePdf;
            }
        },

        async searchInfo() {
            if (this.periodoId == 0) {
                Swal.fire("Atención!","Debe selecc1ionar un periodo facturado","warning");
                return 
            }

            const formData = new FormData();
            formData.append("action","search_facturas");
            formData.append("periodoId",this.periodoId);
            formData.append("rutaId",this.rutaId);
            this.isLoading = true;
            const response = await fetch(URL,{method:"POST",body:formData});
            const objData = await response.json();
            this.isLoading = false;
            this.data = objData.data;
        },

        searchData(option) {
            let search = "";

            switch (option) {
                case "modalPeriodo":
                    search = this.txtSearch.toLowerCase();
                    this.periodos_copy = [...this.periodos.filter(e=>e.numero_corte.toLowerCase().includes(search) || e.periodoName.toLowerCase().includes(search))];
                    this.txtResultados = this.periodos_copy.length;
                    break;

                    default:
                        console.log("Error, opción no encontrada");
                        break;

            }
        },

        selectItemModal(item, type) {
            switch (type) {
                case "periodoModel":
                    this.periodoId = item.numero_corte;
                    this.periodo = item.periodoName;
                    this.txtSearch = "";
                    this.periodos_copy = this.periodos;
                    this.modalPeriodo = false;
                    break;

                default:
                    console.log("Error tipo de selección no encontrada");
                    break;
            }
        },

        formatFecha: function(fecha) {
            // Separar la fecha en componentes
            const parts = fecha.split('-');
            if (parts.length !== 3) {
                throw new Error('Formato de fecha inválido. Use Y-m-d.');
            }
            const year = parts[0];
            const month = parts[1];
            const day = parts[2];
        
            // Retornar la fecha en el formato deseado
            return `${day}/${month}/${year}`;
        },

        pdf: function () {    
            if (this.data.length == 0) {
                Swal.fire("Atención!", "Debe seleccionar un periodo facturado y generar la información", "warning");
                return false;
            }

            // 1. Bloquear la pantalla con un loader profesional para que el usuario sepa qué pasa
            Swal.fire({
                title: 'Generando PDF consolidado...',
                text: 'Estamos procesando el lote de facturas. Esto puede tardar un momento, por favor no cierre la página.',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading(); // Muestra el spinner de carga
                }
            });

            // 2. Preparar los datos tal como lo hacías
            const facturas = [];
            for (let index = 0; index < this.data.length; index++) {
                facturas.push(this.data[index].numeroFactura);
            }

            const formData = new FormData();
            formData.append("facturas", JSON.stringify(facturas));
            formData.append("idCorte", this.periodoId);
            formData.append("grupo", 1);

            // 3. Enviar la petición de forma asíncrona mediante Fetch
            fetch(this.namePdf, {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Error en el servidor al procesar el PDF');
                }
                return response.json(); // Esperamos una respuesta JSON desde PHP
            })
            .then(res => {
                Swal.close(); // Cerramos el loader

                if (res.success && res.url) {
                    const downloadLink = document.createElement('a');
                    downloadLink.href = res.url;
                    downloadLink.target = '_blank';
                    downloadLink.download = res.nombreArchivo || 'Lote_Facturas.pdf';
                    document.body.appendChild(downloadLink);
                    downloadLink.click();
                    document.body.removeChild(downloadLink);
                } else {
                    Swal.fire("Error", res.message || "No se pudo generar el archivo.", "error");
                }
            })
            .catch(error => {
                Swal.close();
                Swal.fire(
                    "Tiempo de espera agotado", 
                    "El proceso es muy pesado y el navegador perdió la conexión directa, pero es probable que se siga generando en el servidor. Intenta descargarlo de nuevo en unos instantes.", 
                    "error"
                );
                console.error(error);
            });
        },
    },
    computed:{

    }
})
