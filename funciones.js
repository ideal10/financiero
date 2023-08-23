

/* Funcion para ordenar un arbol con las rubros mayores y auxiliares de funcionamiento, servicios a la deuda o ingresos
// @params 
// accounts: Cuentas mayores o agregadoras.
// rubrosJoin: cuentas auxiliares utilizadas.
*/
function ordenarArbol(accountsMayor, rubrosJoin){
    
    const filterAccounts = accountsMayor.map((element) => {
        let largeAccount = element[0].length;
        let a = (rubrosJoin.find((e) => e[0].substring(0, largeAccount) == element[0]));
        return a != undefined ? element : ''
    });

    const shortenAccount = filterAccounts.filter((element) => element != '');
    const completeAccounts = rubrosJoin.concat(shortenAccount);

    const ord = completeAccounts.map(e => Object.values(e));
    
    return ord.sort();
}

/* Buesca nombre de cuentas ccpet y fuentes, 
// arrRubros => es el array de rubros (ccpet-fuente), sin nombre.
//arrNombresRubro => nombre de cuentas ccpet.
//arrNombresFuentes => nombre de las fuentes cuipo.
*/
function buscaNombreRubros(arrRubros = [], arrNombresRubro = [], arrNombresFuente = []){
    
    const rubrosConNombre = arrRubros.map((element) => {
        let partesRubro = element[0].split('-');
        let rubro = [];
        let fuente = [];
        if(arrNombresRubro.length > 0){
            rubro = arrNombresRubro.find( e => e[0] == partesRubro[0]);
        }
        if(arrNombresFuente.length > 0){
            fuente = arrNombresFuente.find( e => e[0] == partesRubro[1]);
        }
        rubro = rubro == undefined ? 'NO EXISTE' : rubro
        fuente = fuente == undefined ? 'NO EXISTE' : fuente
        return  { 
                    0: element[0], 
                    1: rubro[1]+'-'+fuente[1],
                    2: rubro[2]
                }
    })
    
    return rubrosConNombre;
}

export {ordenarArbol, buscaNombreRubros};