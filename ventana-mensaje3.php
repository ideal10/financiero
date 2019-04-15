<?php //V 1000 12/12/16 ?> 
<?php 
	require "comun.inc";
	require"funciones.inc";
	header("Cache-control: private"); // Arregla IE 6
	header("Content-Type: text/html;charset=iso-8859-1");
	date_default_timezone_set("America/Bogota");
	?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Spid</title>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
		<script>
			function continuar(){parent.despliegamodalm("hidden");}
			var tecla01 = 13;
			$(document).keydown(function(e){if (e.keyCode == tecla01){continuar();}})
        </script>
	</head>
	<?php 
        $frase = explode("TsaltoT", utf8_encode($_GET[titulos]));
        $nlineas=count($frase);
        if ($nlineas<=2){echo"<body style='overflow:hidden'></br></br>";}
        else{echo"<body style='overflow-x:hidden'>";}
        echo utf8_decode(" 
            <table id='ventanamensaje1' class='inicio'>
                <tr>
                    <td class='saludo1' style='text-align:center;'><img src='imagenes\alert.png' style='width:25px'>$frase[0]<img src='imagenes\alert.png' style='width:25px'></td>
            </tr>");
        if ($nlineas!=1) {for ($x=1;$x<$nlineas;$x++){echo"<tr><td style='text-align:center;font-size:8pt'>$frase[$x]</td></tr>";}}
        echo"
            </table>
            <table>
                <tr>
                    <td style='text-align:center'><input type='button' name='continuar' id='continuar' value='   Continuar   ' onClick='continuar()' ></td>
                </tr>
            </table>
        </body>";
    ?>
    	<script>document.getElementById('continuar').focus();</script>
</html>
