-- CREATE TABLE trans_automotores (id INT NOT NULL AUTO_INCREMENT , placa VARCHAR(6) NOT NULL , dpto VARCHAR(2) NOT NULL , mnpio VARCHAR(3) NOT NULL , fecha_tramite DATE NOT NULL DEFAULT CURRENT_TIMESTAMP , propietario VARCHAR(20) NOT NULL , clase_id INT(11) NOT NULL , marca_id INT(11) NOT NULL , linea_id INT(11) NOT NULL , combustible_id INT(11) NOT NULL , color VARCHAR(30) NOT NULL , modelo VARCHAR(4) NOT NULL , cilindraje_id INT(11) NOT NULL , capacidad_carga FLOAT NOT NULL , cantidad_pasajeros INT(11) NOT NULL , potencia_hp FLOAT NOT NULL , publico_id INT(11) NOT NULL , carroceria_id INT(11) NOT NULL , vehiculo_antiguo CHAR(1) NOT NULL DEFAULT 'N' , blindaje CHAR(1) NOT NULL DEFAULT 'N' , fecha_blindaje DATE NOT NULL , desmonte_blindaje CHAR(1) NOT NULL DEFAULT 'N' , fecha_desmonte DATE NOT NULL , numero_motor VARCHAR(50) NOT NULL , numero_chasis VARCHAR(50) NOT NULL , numero_serie VARCHAR(50) NOT NULL , numero_vin VARCHAR(50) NOT NULL , tipo_servicio_id INT(11) NOT NULL , empresa_vinculadora VARCHAR(20) NOT NULL , importado CHAR(1) NOT NULL DEFAULT 'N' , fecha_actualizacion DATE NOT NULL DEFAULT CURRENT_TIMESTAMP , estado CHAR(1) NOT NULL , PRIMARY KEY (id) , UNIQUE (placa)) ENGINE = InnoDB;

CREATE TABLE trans_automotores_historial (id INT NOT NULL AUTO_INCREMENT , placa VARCHAR(6) NOT NULL , tipo_tramite_id INT(11) NOT NULL DEFAULT '1' , dpto VARCHAR(2) NOT NULL , mnpio VARCHAR(3) NOT NULL , fecha_tramite DATE NOT NULL DEFAULT CURRENT_TIMESTAMP , propietario VARCHAR(20) NOT NULL , clase_id INT(11) NOT NULL , marca_id INT(11) NOT NULL , linea_id INT(11) NOT NULL , combustible_id INT(11) NOT NULL , color VARCHAR(30) NOT NULL , modelo VARCHAR(4) NOT NULL , cilindraje_id INT(11) NOT NULL , capacidad_carga FLOAT NOT NULL , cantidad_pasajeros INT(11) NOT NULL , potencia_hp FLOAT NOT NULL , publico_id INT(11) NOT NULL , carroceria_id INT(11) NOT NULL , vehiculo_antiguo CHAR(1) NOT NULL DEFAULT 'N' , blindaje CHAR(1) NOT NULL DEFAULT 'N' , fecha_blindaje DATE NOT NULL , desmonte_blindaje CHAR(1) NOT NULL DEFAULT 'N' , fecha_desmonte DATE NOT NULL , numero_motor VARCHAR(50) NOT NULL , numero_chasis VARCHAR(50) NOT NULL , numero_serie VARCHAR(50) NOT NULL , numero_vin VARCHAR(50) NOT NULL , tipo_servicio_id INT(11) NOT NULL , empresa_vinculadora VARCHAR(20) NOT NULL , importado CHAR(1) NOT NULL DEFAULT 'N' , fecha_actualizacion DATE NOT NULL DEFAULT CURRENT_TIMESTAMP , fecha_cambio DATE NOT NULL DEFAULT CURRENT_TIMESTAMP , estado CHAR(1) NOT NULL , PRIMARY KEY (id) , INDEX (placa)) ENGINE = InnoDB;

-- INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, niv_opcion, est_opcion, orden, modulo, especial, comando, menu_principal, vinculado_menu, orden_sub_menu) VALUES (NULL, 'Registro automotor', 'trans-registro-automotor-buscar', '2', '1', '1', '14', '', 'TRA', '0', '0', '0')

CREATE TABLE trans_cargue_inicial_automotor (id INT NOT NULL AUTO_INCREMENT , placa VARCHAR(6) NOT NULL , dpto VARCHAR(3) NOT NULL , mnpio VARCHAR(3) NOT NULL , fecha_tramite DATE NOT NULL , propietario VARCHAR(20) NOT NULL , clase VARCHAR(200) NOT NULL , marca VARCHAR(200) NOT NULL , linea VARCHAR(200) NOT NULL , color VARCHAR(200) NOT NULL , modelo VARCHAR(4) NOT NULL , cilindraje VARCHAR(200) NOT NULL , num_motor VARCHAR(200) NOT NULL , carroceria VARCHAR(200) NOT NULL , capacidad_carga INT(11) NOT NULL , pasajeros INT(11) NOT NULL , PRIMARY KEY (id)) ENGINE = InnoDB;

-- ALTER TABLE trans_automotores ADD tipo_tramite_id INT(11) NOT NULL DEFAULT '1' AFTER placa;


-- CREATE TABLE trans_recaudo_impuesto (id INT NOT NULL AUTO_INCREMENT , fecha DATE NOT NULL , liquidacion_id INT(11) NOT NULL , medio_pago VARCHAR(20) NOT NULL , cuenta_bancaria VARCHAR(20) NOT NULL , cuenta_contable VARCHAR(20) NOT NULL , valor_recaudo FLOAT NOT NULL , detalle TEXT NOT NULL , estado CHAR(1) NOT NULL , PRIMARY KEY (id), INDEX (liquidacion_id)) ENGINE = InnoDB;


-- INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, niv_opcion, est_opcion, orden, modulo, especial, comando, menu_principal, vinculado_menu, orden_sub_menu) VALUES (NULL, 'Recaudo impuesto vehicular', 'trans-declaracion-impuesto-crear', '4', '1', '4', '14', '', 'TTTD', '0', '0', '0')


-- ALTER TABLE trans_automotores_historial ADD tipo_id INT NOT NULL AFTER fecha_tramite;

-- ALTER TABLE trans_automotores ADD tipo_id INT NOT NULL AFTER propietario;

-- INSERT INTO opciones (id_opcion, nom_opcion, ruta_opcion, niv_opcion, est_opcion, orden, modulo, especial, comando, menu_principal, vinculado_menu, orden_sub_menu) VALUES (NULL, 'Informe movimientos', 'inve-informe-movimientos', '4', '1', '4', '5', '', 'AID', '0', '0', '0')

-- ALTER TABLE trans_automotores ADD factura_compra VARCHAR(100) NOT NULL AFTER avaluo;

-- CREATE TABLE teso_devolucion_comision (id INT NOT NULL AUTO_INCREMENT , fecha DATE NOT NULL , cod_obligacion INT(11) NOT NULL , valor_obligacion FLOAT NOT NULL , valor_devolucion FLOAT NOT NULL , cuenta_bancaria VARCHAR(20) NOT NULL , cuenta_contable VARCHAR(20) NOT NULL , detalle TEXT NOT NULL , estado CHAR(1) NOT NULL , PRIMARY KEY (id), INDEX (cod_obligacion)) ENGINE = MyISAM;

-- CREATE TABLE gobernacion_vichada.alm_registro_no_contable (id INT NOT NULL AUTO_INCREMENT , tipo_mov INT(1) NOT NULL COMMENT '1.Entrada, 2.Salida' , consecutivo INT(11) NOT NULL , fecha DATE NOT NULL , rp INT(11) NOT NULL , vig_rp TEXT NOT NULL , valor_total FLOAT NOT NULL , observaciones TEXT NOT NULL , estado CHAR(1) NOT NULL , PRIMARY KEY (id), INDEX (tipo_mov), INDEX (consecutivo), INDEX (rp)) ENGINE = MyISAM;


-- CREATE TABLE gobernacion_vichada.alm_registro_no_contable_det (id INT NOT NULL AUTO_INCREMENT , registro_id INT(11) NOT NULL , cod_articulo VARCHAR(9) NOT NULL , bodega TEXT NOT NULL , marca VARCHAR(200) NOT NULL , modelo VARCHAR(200) NOT NULL , serie TEXT NOT NULL , cantidad_entrada INT(11) NOT NULL , cantidad_salida INT(11) NOT NULL , valor_unitario FLOAT NOT NULL , valor_total FLOAT NOT NULL , PRIMARY KEY (id), INDEX (registro_id), INDEX (cod_articulo)) ENGINE = MyISAM;

-- ALTER TABLE comprobante_det CHANGE cantarticulo cantarticulo DOUBLE NOT NULL;
-- ALTER TABLE almginventario_det CHANGE cantidad_entrada cantidad_entrada DOUBLE NOT NULL DEFAULT '0';
-- ALTER TABLE almginventario_det CHANGE cantidad_salida cantidad_salida DOUBLE NOT NULL DEFAULT '0';

ALTER TABLE alm_entrada_servicio_articulos CHANGE nom_articulo nom_articulo TEXT NOT NULL;

SELECT 
    det.tipo_comp, 
    det.numerotipo, 
    cab.fecha, 
    det.detalle,  
    det.valdebito, 
    FORMAT(det.valdebito, 2, 'de_DE') AS valor_debito,
    det.valcredito,
    FORMAT(det.valcredito, 2, 'de_DE') AS valor_credito
FROM comprobante_cab cab 
JOIN comprobante_det det ON cab.tipo_comp = det.tipo_comp AND cab.numerotipo = det.numerotipo 
WHERE det.cuenta = '110501001' AND cab.fecha BETWEEN '2024-01-01' AND '2024-01-31';
