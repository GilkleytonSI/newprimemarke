-- Somente leitura. Selecione o banco PrimeMarke de destino.
SELECT COUNT(*) AS migracoes_aplicadas, 15 AS esperado
FROM schema_migrations
WHERE version IN ('09','10','11','12','13','14','15','16','17','17.1','18','19','20','21','22');
SELECT COUNT(*) AS tabelas_bloco_22, 4 AS esperado
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('commercial_categories','commercial_catalog','commercial_catalog_history','proposal_catalog_links');
SELECT TABLE_NAME,COLUMN_NAME,EXTRA
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('commercial_categories','commercial_catalog','commercial_catalog_history','proposal_catalog_links') AND COLUMN_NAME='id';
SELECT COUNT(*) AS total_tabelas, 51 AS esperado
FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE';
