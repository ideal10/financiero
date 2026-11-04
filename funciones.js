

/* Funcion para ordenar un arbol con las rubros mayores y auxiliares de funcionamiento, servicios a la deuda o ingresos
// @params 
// accounts: Cuentas mayores o agregadoras.
// rubrosJoin: cuentas auxiliares utilizadas.
*/
function ordenarArbol(arrCuentas, arrRubrosSeleccionados){
    let arrCuentasOrdenadas = [];

    arrRubrosSeleccionados.forEach(rubro => {
        let cuenta = arrCuentas.find(
            item => item.codigo === rubro.codigo
        );

        if (!cuenta) {
            cuenta = rubro;
        }

        while (cuenta) {
            let cuentaEncontrada = false;

            for (let i = 0; i < arrCuentasOrdenadas.length; i++) {
                if (arrCuentasOrdenadas[i].codigo === cuenta.codigo) {
                    cuentaEncontrada = true;
                    break;
                }
            }

            if (!cuentaEncontrada) {
                arrCuentasOrdenadas.push(cuenta);
            }

            if (!cuenta.padre) {
                break;
            }

            let codigoPadre = cuenta.padre;

            cuenta = arrCuentas.find(
                item => item.codigo === codigoPadre
            );
        }
    });

    arrCuentasOrdenadas.sort((a, b) => {
        return Number(a.nivel) - Number(b.nivel);
    });

    return arrCuentasOrdenadas;
    
}

/* Buesca nombre de cuentas ccpet y fuentes, 
// arrRubros => es el array de rubros (ccpet-fuente), sin nombre.
//arrNombresRubro => nombre de cuentas.
*/

function buscaNombreRubros(arrRubros = [], arrNombres = []){
    
    const rubrosConNombre = arrRubros.map((element) => {
        let partesRubro = typeof element == 'string' ? element.split('-') : element[0].split('-');
        let rubro = [];
        /* let fuente = []; */
        let nombreRubro = '';
        let tamPartes = partesRubro.length;
        for(let i = 0; i < tamPartes; i++){
            if(arrNombres.length > 0){
                rubro = arrNombres.find( e => e[0] == partesRubro[i]);
            }
            rubro = rubro == undefined ? ['0','NO EXISTE'] : rubro

            nombreRubro += i == tamPartes-1 ? rubro[1] : rubro[1]+'-' 
        }
        
        /* if(arrNombresFuente.length > 0){
            fuente = arrNombresFuente.find( e => e[0] == partesRubro[1]);
        } */
        /* rubro = rubro == undefined ? 'NO EXISTE' : rubro
        fuente = fuente == undefined ? 'NO EXISTE' : fuente */
        let elementRubro = typeof element == 'string' ? element : element[0];
        return  { 
                    0: elementRubro, 
                    1: nombreRubro,
                    2: 'C'
                }
    })
    
    return rubrosConNombre;
}

/* Buesca nombre de cuentas ccpet y fuentes, 
// arrRubros => es el array de rubros (ccpet-fuente), sin nombre.
//arrNombresRubro => nombre de cuentas.
*/

function buscaNombreRubrosIng(arrRubros = [], arrNombres = []){
    
    const rubrosConNombre = arrRubros.map((element) => {
        let partesRubro = typeof element == 'string' ? element.split('_') : element[0].split('_');
        let rubro = [];
        /* let fuente = []; */
        let nombreRubro = '';
        let tamPartes = partesRubro.length;
        for(let i = 0; i < tamPartes; i++){
            if(arrNombres.length > 0){
                rubro = arrNombres.find( e => e[0] == partesRubro[i]);
            }
            rubro = rubro == undefined ? ['0','NO EXISTE'] : rubro

            nombreRubro += i == tamPartes-1 ? rubro[1] : rubro[1]+'-' 
        }
        
        /* if(arrNombresFuente.length > 0){
            fuente = arrNombresFuente.find( e => e[0] == partesRubro[1]);
        } */
        /* rubro = rubro == undefined ? 'NO EXISTE' : rubro
        fuente = fuente == undefined ? 'NO EXISTE' : fuente */
        let elementRubro = typeof element == 'string' ? element : element[0];
        return  { 
                    0: elementRubro, 
                    1: nombreRubro,
                    2: 'C'
                }
    })
    
    return rubrosConNombre;
}


//funcion para filtrar en un array de objetos (BUSCADORES)
function filtroEnArrayDeObjetos({data: data, text: text}){

    const newData = data.filter(function(item){
        item = Object.values(item);
        let tamPartes = item.length;
        let campo = '';
        for(let i = 0; i < tamPartes; i++){
            campo += i == tamPartes-1 ? item[i].toString().toUpperCase() : item[i].toString().toUpperCase()+" " 
        }
        const textData = text.toUpperCase();
        return campo.indexOf(textData) > -1
    });
    
    return newData;
}

//funcion para buscar variables enviados por url

function traeParametros(name){
    //Captura parametros
    name = name.replace(/[\[]/, "\\[").replace(/[\]]/, "\\]");
    var regex = new RegExp("[\\?&]" + name + "=([^&#]*)"),
    results = regex.exec(location.search);
    return results === null ? "" : decodeURIComponent(results[1].replace(/\+/g, " "));
}

//Funcion que recibe un rubro presupuestal, se divide en partes y devuelve un objeto con el nombre de cada parte

function divideRubro(rubro){

    let partes = rubro.replace(/\s+/g, '').split('-');
    let objeto = {};

    let esFuncionamiento = partes[0].includes('.');

    if(esFuncionamiento){

        const opcionesRubro = {
            '2.1': 'funcionamiento',
            '2.2': 'deuda',
            '2.4': 'comercializacion',
            '1.1': 'ingresos',
            '1.2': 'ingresos'
        };

        const InicioRubro = partes[0].toString().substring(0, 3);

        objeto['tipoObjeto'] = opcionesRubro[InicioRubro];

        const opciones = ['cuenta', 'fuente', 'seccion_presupuestal', 'vigencia_gasto', 'medio_pago'];

        for(let i = 0; i < partes.length; i++){
            objeto[opciones[i]] = partes[i].trim();
        }

    }else{

        const opciones = ['programatico', 'bpim', 'fuente', 'seccion_presupuestal', 'vigencia_gasto', 'medio_pago'];
        objeto['tipoObjeto'] = 'inversion';

        for(let i = 0; i < partes.length; i++){
            objeto[opciones[i]] = partes[i].trim();
        }
    }

    return objeto;
}


export {ordenarArbol, buscaNombreRubros, buscaNombreRubrosIng, filtroEnArrayDeObjetos, traeParametros, divideRubro};