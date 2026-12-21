
function solonumeros(e)
{
	var key;
	if(window.event){key = e.keyCode;}// IE
	else if(e.which){key = e.which;}// Netscape/Firefox/Opera
	if ((key < 48 || key > 57) && key !=46){return false;}
	return true;
}
function solonumerossinpuntos(e)
{
	var key;
	if(window.event){key = e.keyCode;}// IE
	else if(e.which){key = e.which;}// Netscape/Firefox/Opera
	if (key < 48 || key > 57){return false;}
	return true;
}
function tabular(e,obj)
{
	tecla=(document.all) ? e.keyCode : e.which;
	if(tecla!=13) return;
	frm=obj.form;
	for(i=0;i<frm.elements.length;i++)
	{
		if(frm.elements[i]==obj)
		{
			if (i==frm.elements.length-1){i=-1;}
			break
		}
	}
	/*ACA ESTA EL CAMBIO disabled, Y PARA SALTEAR CAMPOS HIDDEN*/
	if ((frm.elements[i+1].disabled ==true) || (frm.elements[i+1].type=='hidden')){tabular(e,frm.elements[i+1]);}
	/*ACA ESTA EL CAMBIO readOnly */
	else if (frm.elements[i+1].readOnly ==true ){tabular(e,frm.elements[i+1]);}
	else
	{
		if (frm.elements[i+1].type=='text')	/*VALIDA SI EL CAMPO ES TEXTO*/
		{frm.elements[i+1].select();};		/* A�ADIR LOS CORCHETES Y ESTA INSTRUCCION */
		frm.elements[i+1].focus();
	}
	return false;
}
function codigover()//CODIGO DE VERIFICACION DIAN
{
	var vpri, x, y, z, i, nit1, dv1;
	nit1=document.form2.documento.value;
	if (isNaN(nit1)){document.form2.codver.value="";}
	else {
		if(document.form2.tipodoc.value=='31')
		{
			vpri = new Array(16);
			x=0;
			y=0;
			z=nit1.length;
			vpri[1]=3;
			vpri[2]=7;
			vpri[3]=13;
			vpri[4]=17;
			vpri[5]=19;
			vpri[6]=23;
			vpri[7]=29;
			vpri[8]=37;
			vpri[9]=41;
			vpri[10]=43;
			vpri[11]=47;
			vpri[12]=53;
			vpri[13]=59;
			vpri[14]=67;
			vpri[15]=71;
			for(i=0 ; i<z ; i++)
			{
				y=(nit1.substr(i,1));
				//document.write(y+"x"+ vpri[z-i] +":");
				x+=(y*vpri[z-i]);
				//document.write(x+"<br>");
			}
			y=x%11
			//document.write(y+"<br>");
			if (y > 1){dv1=11-y;}
			else {dv1=y;}
			document.form2.codver.value=dv1;
		}
		else{document.form2.codver.value="";}
	}

}
//VALIDADOR DE FECHAS

/**************************************************************
M�scara de entrada. Script creado por Tunait! (21/12/2004)
Si quieres usar este script en tu sitio eres libre de hacerlo con la condici�n de que permanezcan intactas estas l�neas, osea, los cr�ditos.
No autorizo a distribu�r el c�digo en sitios de script sin previa autorizaci�n
Si quieres distribu�rlo, por favor, contacta conmigo.
Ver condiciones de uso en http://javascript.tunait.com/
tunait@yahoo.com
****************************************************************/
var patron = new Array(2,2,4)
var patron2 = new Array(1,3,3,3,3)
function mascara(d,sep,pat,nums)
{
	if(d.valant != d.value)
	{
		val = d.value
		largo = val.length
		val = val.split(sep)
		val2 = ''
		for(r=0;r<val.length;r++){val2 += val[r]}
		if(nums)
		{
			for(z=0;z<val2.length;z++)
			{
				if(isNaN(val2.charAt(z)))
				{
					letra = new RegExp(val2.charAt(z),"g")
					val2 = val2.replace(letra,"")
				}
			}
		}
		val = ''
		val3 = new Array()
		for(s=0; s<pat.length; s++)
		{
			val3[s] = val2.substring(0,pat[s])
			val2 = val2.substr(pat[s])
		}
		for(q=0;q<val3.length; q++)
		{
			if(q ==0){val = val3[q]}
			else
			{
				if(val3[q] != ""){val += sep + val3[q]}
			}
		}
		d.value = val
		d.valant = val
	}
}

function llamarventana(e,posicion)//**********comprobantes actualizar detalle
{
	valoresp=document.getElementsByName('ddetalles[]');
	valoractual=valoresp.item(posicion).value;
	valor= prompt("Valor", ''+valoractual);
	valoresp.item(posicion).value=valor;
}
function llamarventanadeb(e,posicion)
{
	valoresp=document.getElementsByName('ddebitos[]');
	valoractual=valoresp.item(posicion).value;
	valor= prompt("Valor", ''+valoractual);
	valoresp.item(posicion).value=valor;
	recalcular();
}
function llamarventanacred(e,posicion)
{
	valoresp=document.getElementsByName('dcreditos[]');
	valoractual=valoresp.item(posicion).value;
	valor= prompt("Valor", ''+valoractual);
	valoresp.item(posicion).value=valor;
	recalcular();
}
function recalcular()
{
	debs=0;
	creds=0;
	difs=0;
	valoresp=document.getElementsByName('ddebitos[]');
	valorcred=document.getElementsByName('dcreditos[]');
	//  alert("qui");
	for (x=0;x<valoresp.length;x++)
	{
		debs=debs+parseFloat(valoresp.item(x).value);
		creds=creds+parseFloat(valorcred.item(x).value);
	}
	difs=debs-creds;
	document.form2.cuentadeb.value=debs;
	document.form2.cuentacred.value=creds;
	document.form2.diferencia.value=difs;
}
function redireccionar(pagina)
{
	//var pagina="http://www.yahoo.com"
	location.href=pagina
	setTimeout ("redireccionar()", 15000);
}
function redirpdf(pagina,pdf)
{
	//var pagina="http://www.yahoo.com"
	location.href=pagina
	setTimeout ("redireccionar()", 15000);
}
/* function llamarventanaegre(e,posicion)
{
	valoresp=document.getElementsByName('dvalores[]');
	valorocu=document.getElementsByName('dvaloresoc[]');
	//saldos=parseFloat(document.form2.saldorp.value);
	saldos=parseFloat(valorocu.item(posicion).value);
	valoractual=parseFloat(valoresp.item(posicion).value);
	valores= prompt("Ingrese el Valor: ", ''+valoractual);
	valores=parseFloat(valores);
	if(valores<=saldos && valores>=0)
	{
		totales=parseFloat(document.form2.totalc.value);
		ntotal=parseFloat(totales)-parseFloat(valoractual)+parseFloat(valores);
		//if(ntotal<=saldos  && ntotal>=0)
		if(ntotal>=0)
		{
			if(valores=='')
			{
				valoresp.item(posicion).value=0;
				recalcularegreso();
			}
			else
			{
				valoresp.item(posicion).value=valores;
				recalcularegreso();
			}
		}
		else {alert(ntotal+" El valor supera el saldo");}
	}
	else {alert("El valor es invalido "+valores+"  sa:"+saldos);}
} */
    function llamarventanaegre(e, posicion) {
        let valoresp = document.getElementsByName('dvalores[]');
        let valorocu = document.getElementsByName('dvaloresoc[]');

        // Convertir valores actuales a números correctos
        let valorActual;
        let saldos;
        if (typeof valorocu[posicion].value !== 'number' && isNaN(valorocu[posicion].value)) {
            saldos = parseFloat(valorocu[posicion].value.replace(/\./g, '').replace(',', '.')) || 0;
            valorActual = parseFloat(valoresp[posicion].value.replace(/\./g, '').replace(',', '.')) || 0;
        }else{
            saldos = parseFloat(valorocu[posicion].value) || 0;
            valorActual = parseFloat(valoresp[posicion].value) || 0;
        }


        console.log("🔹 Valor actual antes del prompt:", valorActual);
        console.log("🔹 Saldo disponible:", saldos);

        // Solicitar nuevo valor, mostrando el número correctamente formateado
        let nuevoValorStr = new Intl.NumberFormat('es-CO').format(valorActual);
        let nuevoValor = prompt("Ingrese el Valor:", nuevoValorStr);

        if (nuevoValor === null) return;

        console.log("🔹 Nuevo valor ingresado (crudo):", nuevoValor);

        // Limpiar separadores de miles y convertir a número decimal correcto
        nuevoValor = nuevoValor.replace(/\./g, '').replace(',', '.');
        nuevoValor = parseFloat(nuevoValor) || 0;

        console.log("✅ [Parseado correctamente] Nuevo valor:", nuevoValor);

        if (isNaN(nuevoValor) || nuevoValor < 0) {
            alert("❌ Error: Ingrese un número válido.");
            return;
        }

        if (nuevoValor <= saldos) {
            let totalActual = parseFloat(document.form2.totalc.value.replace(/\./g, '').replace(',', '.')) || 0;
            let nuevoTotal = totalActual - valorActual + nuevoValor;

            console.log("🔹 Total actual:", totalActual);
            console.log("🔹 Nuevo total calculado:", nuevoTotal);

            if (nuevoTotal >= 0) {
                valoresp[posicion].value = nuevoValor;
                console.log("✅ [Después de asignar] dvalores[" + posicion + "] =", valoresp[posicion].value);

                // Actualizar la base sin modificar su formato
                document.getElementById('base').value = nuevoValor;

                // ⚡ Recalcular sin modificar `dvalores[]`
                recalcularBases();
                recalcularegreso();
            } else {
                alert(`El nuevo total ${nuevoTotal} supera el saldo disponible.`);
            }
        } else {
            alert(`El valor ingresado (${nuevoValor}) es inválido. Debe estar entre 0 y ${saldos}.`);
        }
    }


function recalcularegreso()
{
	debs=0;
	creds=0;
	difs=0;
	bases=document.getElementById("base").value;
	regimenes=document.getElementById("regimen").value;
	//alert(regimenes);
	ivas=document.getElementById("iva").value;
	anteriores=document.getElementById("sumarbase").value;

	cuentas=document.getElementsByName('dcuentas[]');
	valoresp=document.getElementsByName('dvalores[]');
	checkb=document.getElementsByName('rubros[]');
	//  alert("qui"+valoresp.length);
	//for (y=0;y<checkb.length;y++)
	{
		for (x=0;x<valoresp.length;x++)
		{
			//   alert("bd: "+valoresp.item(x).value+"  cd:"+checkb.item(x).value)
			if(true==checkb.item(x).checked )
			{
				debs=debs+parseFloat(valoresp.item(x).value);
				//alert("debs: "+valoresp.item(x).value)
				//creds=creds+parseFloat(valorcred.item(x).value);
			}
		}
	}
	//difs=debs-creds;
	//alert("base: ".debs)
	/* if(regimenes==1)
	{
		document.getElementById("iva").value = Math.round(debs-(debs/(1.19)));
		iva2=anteriores-(anteriores/1.19);
		document.getElementById("iva").value=parseInt(document.getElementById("iva").value)+parseInt(iva2);
	}
	else {document.getElementById("iva").value=0;} */
	//alert("A: "+debs+" B: "+debs+" I: "+parseInt(document.getElementById("iva").value));
	if(document.getElementById("iva").value == ''){
		var ivaVer = 0;
	}else{
		var ivaVer = document.getElementById("iva").value;
	}
	document.getElementById("base").value=debs-parseInt(ivaVer)+parseInt(anteriores);
	//alert("qsssui"+debs);
	document.form2.totalcf.value=debs;
	document.form2.valor.value=debs;
	//document.form2.base.value=debs;
	document.form2.submit();
	//document.form2.cuentacred.value=creds;
	//document.form2.diferencia.value=difs;
}
//C�digo para colocar
//los indicadores de miles mientras se escribe
//script por tunait!
function puntitos(donde,caracter)
{
	pat = /[\*,\+,\(,\),\?,\,$,\[,\],\^]/;
	valor = donde.value;
	largo = valor.length;
	crtr = true
	if(isNaN(caracter) || pat.test(caracter) == true)
	 {
		if (pat.test(caracter)==true){caracter= "\\" +caracter;}
		caracter = new RegExp(caracter,"g");
		valor = valor.replace(caracter,"");
		donde.value = valor;
		crtr = false;
	}
	else
	{
		var nums = new Array();
		cont = 0;
		for(m=0;m<largo;m++)
		{
			if(valor.charAt(m) == "." || valor.charAt(m) == " "){continue;}
			else
			{
				nums[cont] = valor.charAt(m);
				cont++;
			}
		}
	}
	var cad1=""
	cad2=""
	tres=0
	if(largo > 3 && crtr == true)
	{
		for (k=nums.length-1;k>=0;k--)
		{
			cad1 = nums[k]
			cad2 = cad1 + cad2
			tres++
			if((tres%3) == 0)
			{
				if(k!=0){cad2 = "." + cad2}
			}
		}
		donde.value = cad2
	}
}
//**********quitar puntos cdp rp validaciones
function quitarpuntos(valorpuntos)
{
	//alert('v:'+valorpuntos);
	//valorpuntos=valorpuntos.replace(".","");
	largo=valorpuntos.length;
	//alert('L:'+largo);
	cont=0;
	//numero = valorpuntos.split(" ");
	//alert('L2:'+numero.charAt(2));
	//largo2=numero.length;
	//alert('L2:'+largo2);
	for(m=0;m<largo;m++)
	{
		if(valorpuntos.charAt(m)>=0)
		{
		//alert('C:'+valorpuntos.charAt(m));
		//definitivo[cont]=valorpuntos.charAt(m);
		//  cont+=1;
		}
		else{valorpuntos=valorpuntos.replace(".","");}
	}
	for(m=0;m<largo;m++)
	{
		if(valorpuntos.charAt(m)>=0)
		{
			//alert('C:'+valorpuntos.charAt(m));
			//definitivo[cont]=valorpuntos.charAt(m);
			//cont+=1;
		}
		else {valorpuntos=valorpuntos.replace(",",".");}
	}
	//	alert('v2:'+valorpuntos);
	//definitivo=numero.join("");
	//alert('N:'+definitivo);
	return valorpuntos;
}
/*****************************************************************************
C�digo para colocar los indicadores de miles  y decimales mientras se escribe
Script creado por Tunait!
Si quieres usar este script en tu sitio eres libre de hacerlo con la condici�n de que permanezcan intactas estas l�neas, osea, los cr�ditos.

http://javascript.tunait.com
tunait@yahoo.com  27/Julio/03
******************************************************************************/
function puntitos2(donde,caracter,campo)
{
	var decimales = true
	dec = campo
	pat = /[\*,\+,\(,\),\?,\\,\$,\[,\],\^]/
	valor = donde.value
	largo = valor.length
	crtr = true
	if(isNaN(caracter) || pat.test(caracter) == true)
	{
		if (pat.test(caracter)==true){caracter = "\\" + caracter}
		carcter = new RegExp(caracter,"g")
		valor = valor.replace(carcter,"")
		donde.value = valor
		crtr = false
	}
	else
	{
		var nums = new Array()
		cont = 0
		for(m=0;m<largo;m++)
		{
		if(valor.charAt(m) == "." || valor.charAt(m) == " " || valor.charAt(m) == ","){continue;}
		else
		{
			nums[cont] = valor.charAt(m)
			cont++
			}

		}
	}
	if(decimales == true)
	{
		ctdd = eval(1 + dec);
		nmrs = 1
	}
	else
	{
		ctdd = 1;
		nmrs = 3;
	}
	var cad1="",cad2="",cad3="",tres=0
	if(largo > nmrs && crtr == true)
	{
		for (k=nums.length-ctdd;k>=0;k--)
		{
			cad1 = nums[k]
			cad2 = cad1 + cad2
			tres++
			if((tres%3) == 0)
			{
				if(k!=0){cad2 = "." + cad2}
			}
		}
		for (dd = dec; dd > 0; dd--){cad3 += nums[nums.length-dd]}
		if(decimales == true){cad2 += "," + cad3}
		donde.value = cad2
	}
	donde.focus()
}
//Creo una función que imprimira en la hoja el valor del porcentanje asi como el relleno de la barra de progreso

//INICIO CARGA BARRA DE IMAGENES
function barra_imagenes(modulo=""){

	var imgmodulo="";
	switch(modulo){
		case "plan":	imgmodulo="Planeacion estrategica";break;
		case "acti":	imgmodulo="Activos fijos";break;
		case "adm":		imgmodulo="Administración";break;
		case "cont":	imgmodulo="Contabilidad";break;
		case "contra":	imgmodulo="Contratación";break;
		case "hum":		imgmodulo="Gestion humana";break;
		case "presu":	imgmodulo="Presupuesto";break;
		case "inve":	imgmodulo="Almacen";break;
		case "meci":	imgmodulo="Herramientas MIPG";break;
		case "serv":	imgmodulo="Servicios publicos";break;
		case "teso":	imgmodulo="Tesoreria";break;
		case "ccpet":	imgmodulo="Presupuesto";break;
		case "info":	imgmodulo="Informes";break;
		case "para":	imgmodulo="Parametrización";break;
        case "trans":	imgmodulo="Area de movilidad";break;
		case "ayuda":	imgmodulo="Ayuda";break;
	}
    let url="./assets/img/logo_ideal.jpeg";
    if(typeof base_url != "undefined"){
        url = base_url+"/assets/img/logo_ideal.jpeg";
    }
	let title="IDEAL 10";
	if(imgmodulo!=""){
		title = `IDEAL 10 - ${imgmodulo}`;
	}
    document.title = title;
    let html =`
        <td class="header-content">
            <div class="d-flex align-items-center me-3 ms-3 pt-1 pb-1">
				<img  class="border-rounded p-2 me-3 header-logo" src="${url}" alt="" height="50">
                <div>
                    <h2 class="text-white fw-bold m-0">${title}</h2>
                    <p class="text-white m-0 fw-normal">Informacion Digital Estrategica Administrativa en Linea</p>
                </div>
            </div>
        </td>
    `;
	document.write(html);
}

//FIN CARGA BARRA DE IMAGENES

//INICIO CARGA BARRA DE BOTONES
var b1a;var b2a;var b3a;var b4a;
var imbot1;var imbot2;var imbot3;var imbot4;
var vin1;var vin2;var vin3;var vin4;
var instr1;var instr2;var instr3;var instr4;

function barra_imgbotones(modulo)
{
	b1a="compact";b2a="compact";b3a="compact";b4a="compact";b5a="none";
	imbot1="imagenes/add.png";
	imbot2="imagenes/guardad.png";
	imbot3="imagenes/buscad.png";
	imbot4="imagenes/nv.png";
	imbot5="imagenes/print_off.png";
	vin1="href=\"#\"";
	vin2="";
	vin3="";
	vin4="href=\"#\"";
	vin5="href=\"#\"";
	clase="mgbt";
	instr1="";
	instr2="";
	instr3="";
	instr4="mypop=window.open(pagini,'','');mypop.focus();";
	instr5="";
	switch(modulo)
	{
		case "inicio1":
			imbot3="imagenes/busca.png";
			vin3="href=\"plan-agendabusca.php\"";
			break;
		case "inicio2":
			instr1="cambiarwin(\"winguardar\");";
			imbot3="imagenes/busca.png";
			vin2="href=\"#\"";
			vin3="href=\"#\"";
			instr3="cambiarwin(\"winbuscar\");"
			break;
		case "inicio3":
			b5a="compact";
			instr1="cambiarwin(\"winguardar\");";
			imbot3="imagenes/busca.png";
			vin2="href=\"#\"";
			vin3="href=\"#\"";
			instr3="cambiarwin(\"winbuscar\");"
			break;
		case "informacion":
			imbot3="imagenes/busca.png";
			vin1="href=\"#\"";
			vin2="href=\"#\"";
			vin3="href=\"#\"";
			vin4="href=\"#\"";
			instr1="Mostrar_tabla('tablanuevo'); Ocultar_tabla('tablamodificar'); Ocultar_tabla('tablabuscar'); Ocultar_tabla('tablarebuscar');";
			instr3="listado_informacion();";
			break;
		case "eventos":
			instr1="Mostrar_tabla('tablanuevo'); Ocultar_tabla('tablabuscar'); Ocultar_tabla('tablarebuscar');";
			vin3="href=\"#\"";
			imbot3="imagenes/busca.png";
			instr3="document.formulario3.submit();";
			instr4="mypop=window.open('plan-principal.php','','');mypop.focus();";
			break;
		case "conta":
			break;
		case "contra":
			break;
		case "hum":
			break;
	}
	document.write('<tr><td colspan="3" class="cinta"><a id="bot1" '+vin1+' style="display:'+b1a+';margin-right:3px;" onClick='+instr1+' class="mgbt"><img id="imbot1" src='+imbot1+' alt="Nuevo" border="0"/></a><a id="bot2" '+vin2+' style="display:'+b2a+';margin-right:3px;" onClick='+instr2+' class="mgbt"><img id="imbot2" src='+imbot2+' alt="Guardar"/></a><a id="bot3" '+vin3+' style="display:'+b3a+';margin-right:3px;" onClick='+instr3+' class="mgbt"><img id="imbot3" src='+imbot3+' title="Buscar"/></a><a id="bot4" '+vin4+' style="display:'+b4a+';margin-right:3px;" onClick='+instr4+' class="mgbt"><img id="imbot4" src='+imbot4+' title="nueva ventana"></a><a id="bot5" '+vin5+' style="display:'+b5a+';margin-right:3px;" onClick='+instr5+' class="mgbt"><img id="imbot5" src='+imbot5+' title="nueva ventana"></a></td></tr>');
}

function boton_cerrar()
{document.write('<td width="5%" class="cerrar" ><a href='+pagini+'>Cerrar</a></td>');}

//FIN CARGA BARRA DE BOTONES

function despliegamodalmen(_valor)//Funcion para desplegar alertas y mensajes
{
	document.getElementById("bgmodalmensajes").style.visibility=_valor;
	if (_valor=="hidden"){document.getElementById('todastablas2').innerHTML=""}
}

function validateEnter(e)
{
	var key=e.keyCode || e.which;
	if (key==13){ return true; } else { return false; }
}
function abriratajo(cod)
{
	var direccion=document.URL;
	var pos1 = direccion.indexOf("codpag");
	var ultimochar=direccion.substr(direccion.length-1,direccion.length);
	if(ultimochar!= '#'){var ndireccion=direccion}
	else{var ndireccion = direccion.substring(0, direccion.length-1);}
	var pos2 = ndireccion.indexOf("?");
	if(pos2!= -1){var irnuevadir=ndireccion+"&codpag="+cod;}
	else {var irnuevadir =ndireccion+"?codpag="+cod;}
	document.location.href=irnuevadir;
}
function direccionacjs()
{
	var direcc="http://servidor/financiero/";
	return direcc;
}
function cambionum()
{
	document.getElementById('numres').value=document.getElementById('renumres').value;
	document.getElementById('nummul').value=0;
	document.getElementById('numpos').value=0;
	document.getElementById('oculto').value=2;
	document.form2.submit();
}
function numsiguiente()
{
	document.getElementById('nummul').value=parseInt(document.getElementById('nummul').value)+1;
	document.getElementById('numpos').value=parseInt(document.getElementById('numres').value)*parseInt(document.getElementById('nummul').value);
	document.getElementById('oculto').value=2;
	document.form2.submit();
}
function numanterior()
{
	document.getElementById('nummul').value = parseInt(document.getElementById('nummul').value)-1;
	document.getElementById('numpos').value = parseInt(document.getElementById('numres').value) * parseInt(document.getElementById('nummul').value);
	document.getElementById('oculto').value=2;
	document.form2.submit();
}
function saltocol(pag)
{
	document.getElementById('nummul').value = parseInt(pag)-1;
	document.getElementById('numpos').value = parseInt(document.getElementById('numres').value) * parseInt(document.getElementById('nummul').value);
	document.getElementById('oculto').value=2;
	document.form2.submit();
}
function limbusquedas()
{
	document.getElementById('numpos').value=0;
	document.getElementById('nummul').value=0;
	document.form2.submit();
}
function validate_fechaMayorQue(fechaInicial,fechaFinal)
{
	valuesStart = fechaInicial.split("/");
	valuesEnd = fechaFinal.split("/");
	var dateStart = new Date(valuesStart[2],(valuesStart[1]-1),valuesStart[0]);
	var dateEnd = new Date(valuesEnd[2],(valuesEnd[1]-1),valuesEnd[0]);
	if(dateStart >= dateEnd){return 0;}
	return 1;
}
var formatNumber =
{
	separador: ".", // separador para los miles
	sepDecimal: ',', // separador para los decimales
	formatear:function (num)
	{
		num +='';
		var splitStr = num.split('.');
		var splitLeft = splitStr[0];
		var splitRight = splitStr.length > 1 ? this.sepDecimal + splitStr[1] : '';
		var regx = /(\d+)(\d{3})/;
		while (regx.test(splitLeft))
		{
			splitLeft = splitLeft.replace(regx, '$1' + this.separador + '$2');
		}
		return this.simbol + splitLeft  +splitRight;
	},
	new:function(num, simbol)
	{
		this.simbol = simbol ||'';
		return this.formatear(num);
	}
}
function sinpuntitos(_val1,_val2)
{
	numeropc = document.getElementById(''+_val2).value.replace(/[$.]/g, '');
	document.getElementById(''+_val1).value = numeropc.replace(',', '.');
}
function sinpuntitos2(_val1,_val2)
{
	document.getElementById(''+_val1).value=document.getElementById(''+_val2).value.replace(/[$,]/g, '');
}
function sinpuntitos3(_val1,_val2,cadecimal)
{
	if(cadecimal=="."){document.getElementById(''+_val1).value = document.getElementById(''+_val2).value.replace(/[$,]/g, '');}
	else {document.getElementById(''+_val1).value = document.getElementById(''+_val2).value.replace(/[$.]/g, '');}
}
function cambiocheckbox(nomobj){if (document.getElementById(''+nomobj).checked){document.getElementById(''+nomobj).value="1"}}
function cambiocheckbox2(nomobj,nomdes)
{
	var divnomdes = nomdes.split("-");
	if (document.getElementById(''+nomobj).checked){document.getElementById(''+nomobj).value="1";}
	for (x=0;x<divnomdes.length;x++)
	{
		document.getElementById(''+divnomdes[x]).checked=false;
		document.getElementById(''+divnomdes[x]).value="0";
	}
 }
function detallesdocradi(id, radicado, tipor)
{
	if($('#detalle'+id).css('display')=='none')
	{
		$('#detalle'+id).css('display','block');
		$('#img'+id).attr('src','imagenes/minus.gif');
	}
	else
	{
		$('#detalle'+id).css('display','none');
		$('#img'+id).attr('src','imagenes/plus.gif');
	}
	var toLoad= 'plan-acdetallesdocradi.php';
	$.post(toLoad,{radicado:radicado,tipor:tipor},function (data){
		$('#detalle'+id).html(data.detalle);
		return false;
	},'json');
 }
function cambio_paginas(dir) {window.location.replace(dir)}
function existeFecha(fecha)
{
	var fechaf = fecha.split("/");
	var day = fechaf[0];
	var month = fechaf[1];
	var year = fechaf[2];
	var date = new Date(year,month,'0');
	if((day-0)>(date.getDate()-0)){return false;}
	return true;
}
function comparar_dos_fechas(fechai, fechaf)
{
	var DiaInicial = fechai.substring(0, 2);
	var MesInicial = fechai.substring(3, 5);
	var YearInicial = fechai.substring(6,10);
	var DiaFinal = fechaf.substring(0, 2);
	var MesFinal = fechaf.substring(3, 5);
	var YearFinal = fechaf.substring(6,10);
	if (YearInicial > YearFinal){return(true)}
	else
	{
		if (YearInicial == YearFinal)
		{
			if (MesInicial > MesFinal){return(true)}
			else
			{
				if (MesInicial == MesFinal)
				{
					if (DiaInicial> DiaFinal){return(true);}
					else {return(false);}
				}
				else {return(false);}
			}
		}
		else {return(false);}
	}
}
async function getNavInfo(){
    const vueFlag = typeof Vue !== 'undefined' ? true : false;
    const arrNavInfo = [];
    const arrHtml = Array.from(document.querySelectorAll(".cinta img"));
    if(arrHtml.length>0){
        arrHtml.forEach(function(e){
            arrNavInfo.push({parent:e.parentElement,child:e});
        });
        let navTable ="";
        const navElement = document.createElement("div");
        navElement.classList.add("bg-white" ,"group-btn" ,"p-1");
        if(document.querySelector("body nav table")){
            navTable = document.querySelector("body nav table");
        }else if(document.querySelector("body table")){
            navTable = document.querySelector("body table");
        }
        arrNavInfo.forEach(function(e){
            const parent = e.parent;
            const child = e.child;
            const parentType = parent.tagName;

            let btnType = child.getAttribute("src").split("/")[1].split(".")[0];
            let link ="";
            let eventBtn ="";

            if(!vueFlag){
                if(parentType == "A"){
                    link = parent.getAttribute("href");
                    eventBtn = parent.getAttribute("onClick");
                    let eventChild = child.getAttribute("onClick");
                    if(eventChild != null){
                        eventBtn = eventChild;
                    }
                }else{
                    eventBtn = child.getAttribute("onClick");
                }
                const objBtn = setNewButtons(btnType,link,eventBtn);
                if(objBtn.type != ""){
                    navElement.appendChild(objBtn.html);
                }
            }else{
                const vueInstance = document.getElementById('myapp').__vue__;
            }
        });
        if(!vueFlag){
            navTable.parentNode.insertBefore(navElement,navTable.nextElementSibling);
            document.querySelector(".cinta").remove();
        }
    }
}
function setNewButtons(btnType,link,event,flag=true){
    const newButton = document.createElement("button");
    newButton.type="button";
    if(event == null){
        newButton.setAttribute("onclick","window.location.href='"+link+"'");
    }else if(event !=null){
        newButton.setAttribute("onclick",event);
    }
    if(btnType == "add"){
        newButton.classList.add("btn", "btn-white" ,"btn-primary-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Nuevo</span>
            <svg  xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"/></svg>
        `;
    }else if(btnType == "guarda"){
        newButton.classList.add("btn", "btn-white" ,"btn-primary-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Guardar</span>
            <svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"/></svg>
        `;

    }else if(btnType == "busca"){
        newButton.classList.add("btn", "btn-white" ,"btn-primary-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Buscar</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"/></svg>
        `;
    }else if(btnType == "nv"){
        newButton.classList.add("btn", "btn-white" ,"btn-primary-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Nueva ventana</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"/></svg>
        `;
    }else if(btnType == "agenda1"){
        newButton.classList.add("btn", "btn-white" ,"btn-primary-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span class="group-hover:text-white">Agenda</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"/></svg>
        `;
    }else if(btnType=="duplicar_pantalla"){
        newButton.classList.add("btn", "btn-white" ,"btn-primary-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span class="group-hover:text-white">Duplicar pantalla</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"/></svg>
        `;
    }else if(btnType == "iratras"){
        newButton.classList.add("btn", "btn-success" ,"btn-success-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Atras</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"/></svg>
        `;
    }else if(btnType.includes("reflejar")){
        newButton.classList.add("btn", "btn-white" ,"btn-primary-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Reflejar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z"/></svg>
        `;
    }else if(btnType=="print"){
        newButton.classList.add("btn", "btn-danger" ,"btn-danger-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Exportar PDF</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!-- !Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. --><path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"/></svg>
        `;
    }else if(btnType=="excel"){
        newButton.classList.add("btn", "btn-success" ,"btn-success-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Exportar Excel</span>
            <svg class="fill-black group-hover:fill-white w-4 h-4" xmlns="http://www.w3.org/2000/svg"  viewBox="0 0 384 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. --><path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"/></svg>
        `;
    }else if(btnType=="csv"){
        newButton.classList.add("btn", "btn-success" ,"btn-success-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Exportar CSV</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"/></svg>
        `;
    }else if(btnType.includes("reload")){
        newButton.classList.add("btn", "btn-white" ,"btn-primary-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Refrescar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M480-160q-134 0-227-93t-93-227q0-134 93-227t227-93q69 0 132 28.5T720-690v-110h80v280H520v-80h168q-32-56-87.5-88T480-720q-100 0-170 70t-70 170q0 100 70 170t170 70q77 0 139-44t87-116h84q-28 106-114 173t-196 67Z"/></svg>
        `;
    }else if(btnType.includes("factura")){
        newButton.classList.add("btn", "btn-white" ,"btn-primary-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Imprimir factura</span>
            <svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960"><path d="M240-80q-50 0-85-35t-35-85v-120h120v-560l60 60 60-60 60 60 60-60 60 60 60-60 60 60 60-60 60 60 60-60v680q0 50-35 85t-85 35H240Zm480-80q17 0 28.5-11.5T760-200v-560H320v440h360v120q0 17 11.5 28.5T720-160ZM360-600v-80h240v80H360Zm0 120v-80h240v80H360Zm320-120q-17 0-28.5-11.5T640-640q0-17 11.5-28.5T680-680q17 0 28.5 11.5T720-640q0 17-11.5 28.5T680-600Zm0 120q-17 0-28.5-11.5T640-520q0-17 11.5-28.5T680-560q17 0 28.5 11.5T720-520q0 17-11.5 28.5T680-480ZM240-160h360v-80H200v40q0 17 11.5 28.5T240-160Zm-40 0v-80 80Z"/></svg>
        `;
    }else if(btnType.includes("reversado")){
        newButton.classList.add("btn", "btn-white" ,"btn-danger-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Reversar</span>
            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#5f6368"><path d="M160-160v-80h110l-16-14q-52-46-73-105t-21-119q0-111 66.5-197.5T400-790v84q-72 26-116 88.5T240-478q0 45 17 87.5t53 78.5l10 10v-98h80v240H160Zm400-10v-84q72-26 116-88.5T720-482q0-45-17-87.5T650-648l-10-10v98h-80v-240h240v80H690l16 14q49 49 71.5 106.5T800-482q0 111-66.5 197.5T560-170Z"/></svg>
        `;
    }else if(btnType.includes("anular")){
        newButton.classList.add("btn", "btn-white" ,"btn-danger-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Anular</span>
            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#5f6368"><path d="M480-80q-83 0-156-31.5T197-197q-54-54-85.5-127T80-480q0-83 31.5-156T197-763q54-54 127-85.5T480-880q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 83-31.5 156T763-197q-54 54-127 85.5T480-80Zm0-80q54 0 104-17.5t92-50.5L228-676q-33 42-50.5 92T160-480q0 134 93 227t227 93Zm252-124q33-42 50.5-92T800-480q0-134-93-227t-227-93q-54 0-104 17.5T284-732l448 448Z"/></svg>
        `;
    }else if(btnType.includes("contraloria")){
        newButton.classList.add("btn", "btn-white" ,"btn-primary-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Exportar txt</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512" height="24px" width="24px" fill="#5f6368"><!--!Font Awesome Free 6.6.0 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M288 248v28c0 6.6-5.4 12-12 12H108c-6.6 0-12-5.4-12-12v-28c0-6.6 5.4-12 12-12h168c6.6 0 12 5.4 12 12zm-12 72H108c-6.6 0-12 5.4-12 12v28c0 6.6 5.4 12 12 12h168c6.6 0 12-5.4 12-12v-28c0-6.6-5.4-12-12-12zm108-188.1V464c0 26.5-21.5 48-48 48H48c-26.5 0-48-21.5-48-48V48C0 21.5 21.5 0 48 0h204.1C264.8 0 277 5.1 286 14.1L369.9 98c9 8.9 14.1 21.2 14.1 33.9zm-128-80V128h76.1L256 51.9zM336 464V176H232c-13.3 0-24-10.7-24-24V48H48v416h288z"/></svg>
        `;
    }else if(btnType.includes("cgn")){
        newButton.classList.add("btn", "btn-white" ,"btn-primary-hover" ,"d-flex" ,"justify-between" ,"align-items-center");
        newButton.innerHTML =`
            <span>Exportar txt</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512" height="24px" width="24px" fill="#5f6368"><!--!Font Awesome Free 6.6.0 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc.--><path d="M288 248v28c0 6.6-5.4 12-12 12H108c-6.6 0-12-5.4-12-12v-28c0-6.6 5.4-12 12-12h168c6.6 0 12 5.4 12 12zm-12 72H108c-6.6 0-12 5.4-12 12v28c0 6.6 5.4 12 12 12h168c6.6 0 12-5.4 12-12v-28c0-6.6-5.4-12-12-12zm108-188.1V464c0 26.5-21.5 48-48 48H48c-26.5 0-48-21.5-48-48V48C0 21.5 21.5 0 48 0h204.1C264.8 0 277 5.1 286 14.1L369.9 98c9 8.9 14.1 21.2 14.1 33.9zm-128-80V128h76.1L256 51.9zM336 464V176H232c-13.3 0-24-10.7-24-24V48H48v416h288z"/></svg>
        `;
    }else{
        btnType ="";
    }
    return {html:newButton,type:btnType};
}
function setNewStyleFile(){
	const links = ["style","normalize"] 
	links.forEach(e => {
		const link = document.createElement("link");
		link.setAttribute("href",`css/${e}.css?v=`+Math.random());
		link.setAttribute("rel","stylesheet");
		document.head.appendChild(link);
	});
}

function showDropdown(element){
    let maxOptionsDropdown = 10;
    const nextElement = element.nextElementSibling;
    if(nextElement.classList.contains("d-none")){

        nextElement.classList.remove("d-none");
        const contentList = nextElement.children[0];
        const contentListChildren = Array.from(contentList.children)
        const listLength = contentListChildren.length;

        if(listLength>maxOptionsDropdown && !contentList.classList.contains("no-column")){
            let columns = Math.ceil(listLength/maxOptionsDropdown);
            contentList.style.columnCount = columns;
        }

        const windowWidth = window.innerWidth;
        const dropContentBounding = nextElement.getBoundingClientRect();

        if(dropContentBounding.right > windowWidth && !contentList.classList.contains("no-column")){
            nextElement.style.right = '25%';
        }

        if(dropContentBounding.left > windowWidth && !contentList.classList.contains("no-column")){
            nextElement.style.left = '25%';
        }

        contentListChildren.forEach(e => {
            if( e.children[0].children.length > 0 ){
                const currentSpan = e.children[0].children[0];
				if(e.children[0].nodeName != "BUTTON" && !e.children[0].classList.contains("exclude")){
					const span = currentSpan.innerHTML;
					currentSpan.remove();
					const link = e.innerHTML;
					e.innerHTML=link+span;
					e.classList.add("d-flex","justify-between");
				}
            }
        });

    }else{
        nextElement.classList.add("d-none")
    }
}
function showMultipleSelect(element){
    const nextElement = element.nextElementSibling;
    if(nextElement.classList.contains("d-none")){
        nextElement.classList.remove("d-none");
		const listChildren = Array.from(nextElement.getElementsByTagName("li"));
		let inputSearch = Array.from(nextElement.getElementsByTagName("input")).filter(function(e){
			return e.getAttribute("data-type") && e.getAttribute("data-type")=="search";
		});
		if(inputSearch.length > 0){
			inputSearch = inputSearch[0];
			inputSearch.addEventListener("keyup",function(){
				const valor = inputSearch.value;
				listChildren.forEach(function(e){
					const input = e.children[0].children[0];
					if(input.value != "all"){
						if(input.value.includes(valor.toLowerCase())){
							e.classList.remove("d-none");
						}else{
							e.classList.add("d-none");
						}
					}
				});
			});
		}
    }else{
        nextElement.classList.add("d-none");
    }
}
function getCheckMultipleSelect(element,flag){
    const arrCheckBoxes = [];
    const listParent = element.parentElement.parentElement.parentElement;
    const selectHeader = listParent.previousElementSibling;
    const listChildren = Array.from(listParent.getElementsByTagName("li"));
	
    const checkAll = listChildren[0].children[0].children[0];
    if(flag){
        listChildren.forEach(li => {
			const checkBox = li.children[0].children[0];
			if(checkBox.value != "all" && checkAll.checked && !li.classList.contains("d-none")){
				checkBox.checked = true;
				arrCheckBoxes.push(checkBox.value);
			}else if(checkBox.value != "all" && !checkAll.checked && !li.classList.contains("d-none")){
				checkBox.checked = false;
			}
        });
    }else{
        listChildren.forEach(li => {
            const checkBox = li.children[0].children[0];
            if(checkBox.value != "all" && checkBox.checked){
                arrCheckBoxes.push(checkBox.value);
            }
        });
    }
    if(arrCheckBoxes.length > 0 ){
        const selectedItems = arrCheckBoxes.join();
        selectHeader.setAttribute("data-values",selectedItems);
        selectHeader.innerHTML = selectedItems;
    }else{
        selectHeader.setAttribute("data-values","");
        selectHeader.innerHTML = "Seleccione";
    }
}

async function shortcut(event){
    if(event.pointerType == "mouse" || event.keyCode == 13){
		let url = getUrl();
        const shortcut = document.querySelector("#strShortcut").value;
        const formData = new FormData();
        formData.append("shortcut",shortcut);
        const response = await fetch(url+"/General/Inicio/atajo",{method:"POST",body:formData});
        const objData = await response.json();
        if(objData.login){
            if(objData.status){
                window.location.href=objData.route;
            }else{
				alert(objData.msg);
			}
        }else{
            window.location.href=url;
        }
    }
}
/**
 * Folds or unfolds the module sidebar of the new interface. A fold is
 * remembered for the next pages of the same module only (restored by
 * Vistas/Templates/Components/sidebarState.php).
 */
function toggleMenu(){
	const sidebar = document.querySelector(".menu-sidebar");
	const isCollapsed = sidebar.classList.toggle("toggle");
	try {
		if (isCollapsed && sidebar.dataset.module) {
			localStorage.setItem("menuSidebarCollapsedModule", sidebar.dataset.module);
		} else {
			localStorage.removeItem("menuSidebarCollapsedModule");
		}
	} catch (e) {}
}
/*
 * Toolbar search (Vistas/Templates/Components/menuShortcuts.php): shows the
 * options whose name or module holds every word typed, ignoring case and
 * accents, marks the first word in each name, and says so when nothing
 * matches. The arrow keys pick a result, Enter opens it (the first one when
 * none is picked) and Escape closes the list, as a click outside does.
 */
function menuSearchText(text){
	return String(text ?? "").normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
}
function menuSearchResults(container){
	return container.querySelectorAll("li:not(.menu-search-empty)");
}
function searchUserOption(){
	const input = document.querySelector("#searchInputOption");
	const container = document.querySelector(".menu-search-container");
	const words = menuSearchText(input.value).split(/\s+/).filter(Boolean);
	container.classList.toggle("d-none", words.length === 0);
	let shown = 0;
	menuSearchResults(container).forEach(function(item){
		if (item.dataset.search === undefined) {
			item.dataset.search = menuSearchText(item.querySelector("a").textContent);
		}
		const matches = words.length > 0 && words.every((word) => item.dataset.search.includes(word));
		item.classList.toggle("d-none", !matches);
		item.classList.remove("is-selected");
		if (matches) {
			shown++;
			markMenuSearchName(item.querySelector(".menu-search-name"), words[0]);
		}
	});
	container.querySelector(".menu-search-empty")?.classList.toggle("d-none", shown > 0);
}
/* Wraps the first match of the word in the name in a <mark>; each letter
   folds to one letter without its accent, so the positions line up. */
function markMenuSearchName(name, word){
	if (!name) {
		return;
	}
	if (name.dataset.name === undefined) {
		name.dataset.name = name.textContent;
	}
	const letters = [...name.dataset.name];
	const at = letters.map(menuSearchText).join("").indexOf(word);
	if (at < 0) {
		name.textContent = name.dataset.name;
		return;
	}
	const mark = document.createElement("mark");
	mark.textContent = letters.slice(at, at + word.length).join("");
	name.replaceChildren(letters.slice(0, at).join(""), mark, letters.slice(at + word.length).join(""));
}
document.addEventListener("keydown", function(event){
	if (event.target.id !== "searchInputOption") {
		return;
	}
	const container = document.querySelector(".menu-search-container");
	const visible = [...menuSearchResults(container)].filter((item) => !item.classList.contains("d-none"));
	const selected = visible.findIndex((item) => item.classList.contains("is-selected"));
	if (event.key === "ArrowDown" || event.key === "ArrowUp") {
		event.preventDefault();
		if (!visible.length) {
			return;
		}
		const next = event.key === "ArrowDown"
			? (selected + 1) % visible.length
			: (selected <= 0 ? visible.length : selected) - 1;
		visible.forEach((item, index) => item.classList.toggle("is-selected", index === next));
		visible[next].scrollIntoView({block: "nearest"});
	} else if (event.key === "Enter") {
		const target = visible[Math.max(selected, 0)];
		if (target) {
			event.preventDefault();
			window.location.href = target.querySelector("a").href;
		}
	} else if (event.key === "Escape") {
		event.target.value = "";
		container.classList.add("d-none");
	}
});

/*
 * Favourite options: the star of a toolbar search result pins or unpins it
 * through Inicio::favorito(). The answer, the favourites the toolbar lists
 * now, is announced as an "option-favorites" event, which redraws the
 * favourites list of the toolbar and lights the stars of the search
 * (Vistas/Templates/Components/menuShortcuts.php).
 */
async function setOptionFavorite(optionId, favorite){
	const appUrl = typeof base_url !== "undefined" ? base_url : getUrl();
	const formData = new FormData();
	formData.append("optionId", optionId);
	formData.append("favorite", favorite ? "1" : "0");
	let result;
	try {
		const response = await fetch(appUrl + "/General/Inicio/favorito", {method: "POST", body: formData});
		result = await response.json();
	} catch (error) {
		result = {status: false, msg: "No se pudo guardar el favorito. Intente de nuevo."};
	}
	if (result.status) {
		document.dispatchEvent(new CustomEvent("option-favorites", {detail: result.favorites}));
	} else if (window.Swal) {
		Swal.fire("Favoritos", result.msg, "warning");
	} else {
		alert(result.msg);
	}
	return result;
}
function toggleOptionFavorite(button){
	setOptionFavorite(button.dataset.optionId, !button.classList.contains("is-on"));
}
document.addEventListener("option-favorites", function(event){
	const favorites = event.detail;
	const pinned = new Set(favorites.map((option) => String(option.id)));
	document.querySelectorAll(".menu-favorites-panel").forEach(function(panel){
		const star = panel.parentElement.querySelector(":scope > button svg");
		panel.querySelector(".menu-favorites-list").replaceChildren(...favorites.map(function(option){
			const name = document.createElement("span");
			name.className = "menu-favorites-name";
			name.textContent = option.name;
			const module = document.createElement("span");
			module.className = "menu-favorites-module";
			module.textContent = option.module;
			const link = document.createElement("a");
			link.href = option.url;
			link.append(name, module);
			const button = document.createElement("button");
			button.type = "button";
			button.className = "menu-search-star";
			button.dataset.optionId = option.id;
			button.setAttribute("onclick", "toggleOptionFavorite(this)");
			button.append(star.cloneNode(true));
			const item = document.createElement("li");
			item.append(link, button);
			return item;
		}));
		panel.querySelector(".menu-favorites-count").textContent = favorites.length;
		panel.querySelector(".menu-favorites-empty").classList.toggle("d-none", favorites.length > 0);
	});
	document.querySelectorAll(".menu-search-star").forEach(function(star){
		const isOn = pinned.has(star.dataset.optionId);
		star.classList.toggle("is-on", isOn);
		star.setAttribute("aria-pressed", isOn ? "true" : "false");
		star.title = isOn ? "Quitar de favoritos" : "Agregar a favoritos";
	});
});

async function validRutaPermiso(){
	const response = await fetch(getUrl()+"/General/Inicio/validarPermisos");
    const flag = await response.json();
	if(!flag){
		window.location.href=getUrl()+"/principal/inicio";
	}
}

function getUrl(){
	const protocol = window.location.protocol; // "http:" or "https:"
	const host = window.location.host;         // e.g., "example.com:8080"
	const path = window.location.pathname;     // e.g., "/folder/script.js"
	const dir = path.substring(0, path.lastIndexOf('/'));
	let url = `${protocol}//${host}${dir}`;
	//if(typeof base_url !== "undefined"){ url = base_url; }
	return url;
}

function toggleWorkstation(element){
	const htmlSidebar = element.parentElement.children[0];
	htmlSidebar.classList.toggle("toggle");
}

/*
 * A click outside a dropdown closes it. The module sidebar's groups and
 * sections are left alone: they stay as the user opened them, and
 * Vistas/Templates/Components/sidebarState.php carries them across pages.
 */
document.addEventListener("click",function(event){
    const dropdowns = document.querySelectorAll(".dropdown-container:not(.menu-sidebar .dropdown-container)");
    const multiSelects = document.querySelectorAll(".select-wrapper");
    dropdowns.forEach(e => {if(!e.contains(event.target)){
		if(!e.children[1].classList.contains("no-hide")){
			e.children[1].classList.add("d-none")
		}
	}});
    multiSelects.forEach(e => {if(!e.contains(event.target)){e.children[1].classList.add("d-none")}});
})

window.addEventListener("load", function(){
    getNavInfo();
});

/*
 * The top bar's "?" (Vistas/Templates/Components/topBar.php) opens the help
 * of the page's module. Its articles are asked for the first time the panel
 * opens (/principal/ayuda-rapida, JSON from AyudaController::rapida()); a
 * failed answer is asked again on the next opening. A click outside closes
 * the panel like any other dropdown. Every text goes in with textContent.
 */
function toggleTopBarHelp(button){
    const panel = button.nextElementSibling;
    const opening = panel.classList.contains("d-none");
    panel.classList.toggle("d-none", !opening);
    button.setAttribute("aria-expanded", opening ? "true" : "false");
    if (!opening || panel.dataset.loaded === "true") {
        return;
    }
    panel.dataset.loaded = "true";
    const unavailable = {
        status: false,
        message: "La ayuda no está disponible en este momento. Intente de nuevo más tarde.",
        url: button.dataset.homeUrl
    };
    fetch(button.dataset.url, { headers: { Accept: "application/json" }, credentials: "same-origin" })
        .then(function (response) { return response.ok ? response.json() : unavailable; })
        .catch(function () { return unavailable; })
        .then(function (help) {
            if (!help || help.status !== true) {
                panel.dataset.loaded = "";
            }
            renderTopBarHelp(panel, help && help.status === true ? help : unavailable);
        });
}

function renderTopBarHelp(panel, help){
    const element = function (tag, className, text) {
        const node = document.createElement(tag);
        node.className = className;
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    };
    const link = function (url, className) {
        const anchor = element("a", className);
        anchor.href = url;
        anchor.target = "_blank";
        anchor.rel = "noopener";
        return anchor;
    };
    panel.replaceChildren(element("div", "top-bar-panel-title", help.status ? help.title : "Ayuda"));
    if (!help.status) {
        panel.append(element("p", "top-bar-panel-note", help.message));
    } else if (help.articles.length === 0) {
        panel.append(element("p", "top-bar-panel-note", "Todavía no hay artículos de ayuda para este módulo."));
    } else {
        const list = element("ul", "top-bar-panel-list");
        help.articles.forEach(function (article) {
            const item = document.createElement("li");
            const anchor = link(article.url, "top-bar-panel-item");
            anchor.textContent = article.title;
            item.append(anchor);
            list.append(item);
        });
        panel.append(list);
    }
    const more = link(help.url, "top-bar-panel-more");
    more.append(element("span", "", "Abrir el centro de ayuda"), element("span", "", "→"));
    more.lastChild.setAttribute("aria-hidden", "true");
    panel.append(more);
}

/*
 * The toolbar search results close on a click outside the search (Escape
 * closes them too, see searchUserOption()) and open again when the search
 * box, still holding text, is clicked or focused.
 */
document.addEventListener("click", function(event){
	const search = document.querySelector(".menu-search");
	if (search && !search.contains(event.target)) {
		search.querySelector(".menu-search-container")?.classList.add("d-none");
	}
});
document.addEventListener("focusin", function(event){
	if (event.target.id === "searchInputOption" && event.target.value.trim() !== "") {
		searchUserOption();
	}
});
document.addEventListener("click", function(event){
	if (event.target.id === "searchInputOption" && event.target.value.trim() !== "") {
		searchUserOption();
	}
});


/*
 * Legacy pages of the new interface print the top bar (#app-top-bar, in
 * Vistas/Templates/legacyHeader.php) after the sidebar, so the browser could
 * paint the page without it and then add it. While the parser is still in
 * the head, ask it to hold the first paint until the bar is parsed, with a
 * render-blocking <link rel="expect">. A page uses the new interface when it
 * loads css/style.css, which some pages link after this script, so it is
 * also watched for. Pages with the bar open their body with the layout
 * wrapper and the sidebar; when the body starts with anything else the page
 * has no bar, and the link is removed so its first paint does not wait. The
 * MVC screens (which define base_url) print the link in headerAdmin.php, and
 * windows opened inside an iframe have no bar.
 */
(function () {
	if (document.body !== null || typeof base_url !== 'undefined' || window.self !== window.top) {
		return;
	}
	let link = null;
	const usesNewInterface = function () {
		return document.querySelector('link[href*="css/style.css"]') !== null;
	};
	const expectTopBar = function () {
		if (document.querySelector('link[rel="expect"]') !== null) {
			return false;
		}
		link = document.createElement('link');
		link.rel = 'expect';
		link.href = '#app-top-bar';
		link.setAttribute('blocking', 'render');
		document.head.appendChild(link);
		return true;
	};
	const ignored = ['SCRIPT', 'STYLE', 'LINK', 'META', 'NOSCRIPT', 'TEMPLATE'];
	const bodyStartsWithoutSidebar = function () {
		const wrapper = Array.from(document.body.children).find(function (element) {
			return !ignored.includes(element.tagName);
		});
		if (wrapper === undefined) {
			return null;
		}
		if (!wrapper.matches('div.d-flex')) {
			return true;
		}
		const first = Array.from(wrapper.children).find(function (element) {
			return !ignored.includes(element.tagName);
		});
		return first === undefined ? null : !first.matches('.menu-sidebar');
	};
	const observer = new MutationObserver(function () {
		if (link === null) {
			if (document.body !== null) {
				observer.disconnect();
			} else if (usesNewInterface() && !expectTopBar()) {
				observer.disconnect();
			}
			return;
		}
		if (document.body === null) {
			return;
		}
		const withoutSidebar = bodyStartsWithoutSidebar();
		if (withoutSidebar === null) {
			return;
		}
		observer.disconnect();
		if (withoutSidebar) {
			link.remove();
		}
	});
	if (usesNewInterface() && !expectTopBar()) {
		return;
	}
	observer.observe(document.documentElement, { childList: true, subtree: true });
})();
