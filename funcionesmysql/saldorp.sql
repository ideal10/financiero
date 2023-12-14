DELIMITER $$
	CREATE FUNCTION saldorp(codrp double, vigencia varchar(4)) 
	RETURNS double
	BEGIN
		declare fechaini varchar(10);
		declare fechafin varchar(10);
		declare entact double;
		declare entsig double;
		declare entsig1 double;
		declare valorReversado double;
		declare valorReversado3 double;
		declare totalrp double;
		
		set fechaini = concat(vigencia,'-01-01');
		set fechafin = concat(vigencia,'-12-31');
		SELECT SUM(RD.valor) into entact FROM ccpetrp AS R 
		INNER JOIN ccpetrp_detalle AS RD 
		ON RD.consvigencia = R.consvigencia AND RD.vigencia = R.vigencia AND RD.tipo_mov = R.tipo_mov
		WHERE R.consvigencia = codrp AND R.vigencia = vigencia AND R.tipo_mov = '201' AND NOT(R.estado = 'N') AND RD.valor > 0 AND R.fecha BETWEEN fechaini AND fechafin;
		IF entact is null THEN
			set entact = 0;
		END IF;

		SELECT SUM(TD.valor) into entsig FROM tesoordenpago AS T
		INNER JOIN tesoordenpago_det AS TD 
		ON T.id_orden = TD.id_orden AND TD.tipo_mov = T.tipo_mov 
		WHERE T.id_rp = codrp AND T.vigencia = vigencia AND T.tipo_mov = '201' AND T.fecha BETWEEN fechaini AND fechafin;
		IF entsig is null THEN
			set entsig = 0;
		END IF;
		
		SELECT SUM(HNP.valor) into entsig1 FROM humnom_presupuestal AS HNP 
		INNER JOIN hum_nom_cdp_rp AS HNR
		ON HNR.nomina = HNP.id_nom
		WHERE HNR.rp = codrp AND HNR.vigencia = vigencia AND NOT(HNR.estado = 'N' OR HNR.estado = 'R');
		IF entsig1 is null THEN
			set entsig1 = 0;
		END IF;
		
		SELECT SUM(TD.valor) into valorReversado FROM tesoordenpago AS T
		INNER JOIN tesoordenpago_det AS TD 
		ON TD.id_orden = T.id_orden AND TD.tipo_mov = T.tipo_mov
		WHERE T.id_rp = codrp AND T.vigencia = vigencia AND (T.tipo_mov = '401' OR T.tipo_mov = '402') AND T.fecha BETWEEN fechaini AND fechafin;
		IF valorReversado is null THEN
			set valorReversado = 0;
		END IF;
		
		SELECT SUM(RD.valor) into valorReversado3 FROM ccpetrp AS R
		INNER JOIN ccpetrp_detalle AS RD
		ON RD.consvigencia = R.consvigencia AND RD.vigencia = R.vigencia AND RD.tipo_mov = R.tipo_mov
		WHERE  R.consvigencia = codrp AND R.vigencia = vigencia AND (R.tipo_mov = '401' OR R.tipo_mov = '402') AND NOT(R.estado = 'N') AND RD.valor>0 AND R.fecha BETWEEN fechaini AND fechafin;
		IF valorReversado3 is null THEN
			set valorReversado3 = 0;
		END IF;

		set totalrp = entact - (entsig + entsig1) + valorReversado - valorReversado3;

		RETURN totalrp;
	END$$
DELIMITER ;
COMMIT;



