<?php
	require '../../comun.inc';
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$out = array('error' => false);

	$action="show";

    if(isset($_GET['action'])){
        $action=$_GET['action'];
    }

    if($action == "show")
    {
        $sqlr = "SELECT id_acuerdo, numero_acuerdo FROM ccpetacuerdos WHERE estado = 'S' AND valoradicion > 0";  
        $res = mysqli_query($linkbd,$sqlr);
        $acuerdos = array();    
        while($row=mysqli_fetch_row($res))
        {
            array_push($acuerdos, $row);
        }
        $out['acuerdos'] = $acuerdos;
    }
    
    if(isset($_GET['buscar']))
	{
		$buscar=$_GET['buscar'];

		switch ($buscar)
		{
			case 'buscarAcuerdos':
            {
                $id_acuerdo=$_GET['acuerdo'];
                $codigos = array();

                $sqlAdicion = "SELECT id FROM ccpetadicion_inversion WHERE id_acuerdo = $id_acuerdo ";    
                $resAdicion = mysqli_query($linkbd,$sqlAdicion);
                while($rowAdicion = mysqli_fetch_row($resAdicion))//2
                {
                    $sqlDetalles = "SELECT rubro,id_fuente,vigencia_gasto,clasificacion,subclase,subproducto,codigo_cuin FROM ccpetadicion_inversion_detalles WHERE codproyecto = $rowAdicion[0] AND rubro LIKE '%1%' ";
                    $resDetalles = mysqli_query($linkbd,$sqlDetalles);
                    while($rowDetalles = mysqli_fetch_row($resDetalles))
                    {
                        array_push($codigos,$rowDetalles);
                    }
                }

                $out['codigos'] = $codigos;

            }
		}
	}


header("Content-type: application/json");
echo json_encode($out);
die();

?>
