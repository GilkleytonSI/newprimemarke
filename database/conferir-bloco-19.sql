-- Conferencia somente leitura: selecione o banco PrimeMarke de destino.
SELECT COUNT(*) AS migracoes_aplicadas, 12 AS esperado
FROM schema_migrations
WHERE version IN ('09','10','11','12','13','14','15','16','17','17.1','18','19');
SELECT TABLE_NAME, ENGINE
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA=DATABASE()
AND TABLE_NAME IN ('notification_reads','notification_preferences');
SELECT COUNT(*) AS total_tabelas FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE';
