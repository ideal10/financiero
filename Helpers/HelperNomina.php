<?php
    class HelperNomina{

        public static function getParametrosNomina(){
            $con = getConexion();
            $sql = "SELECT * FROM humparametrosliquida";
            $request = $con->select($sql);
            return $request;
        }

        public static function getVariablesPago(){
            $con = getConexion();
			$sql = "SELECT * FROM ccpethumvariables WHERE estado = 'S'";
			$request = $con->select_all($sql);
			if(!empty($request)){
				foreach ($request as &$det) {
					$sql = "SELECT codigo2 as provision FROM ccpethumvariables_pro WHERE codigo1 = '$det[codigo]'";
					$det['provisiones'] = array_values(array_column($con->select_all($sql),"provision"));
					$det['nombre'] = ucfirst(strtolower($det['nombre']));
                    $det['detalle'] = [];
                    $det['is_checked_salud_empleado'] = 1;
                    $det['is_checked_salud_empresa'] = 1;
                    $det['is_checked_pension_empleado'] = 1;
                    $det['is_checked_pension_empresa'] = 1;
                    $det['is_checked_arl'] = 1;
                    $det['is_checked_ccf'] = 1;
                    $det['is_checked_icbf'] = 1;
                    $det['is_checked_sena'] = 1;
                    $det['is_checked_inst_tecnico'] = 1;
                    $det['is_checked_esap'] = 1;
                    $det['nombre'] = ucfirst(strtolower($det['nombre']));
				}
			}
			return $request;
		}

        public static function getVariablesParafiscales(){
            $con = getConexion();
			$sql = "SELECT codigo,funcionamiento,inversion,gastoscomerc as comercial,sector
			FROM humparafiscalesccpet_det WHERE estado = 'S'";
			$request = $con->select_all($sql);
			return $request;
		}

    }
?>