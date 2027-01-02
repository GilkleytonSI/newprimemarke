-- Somente leitura. Selecione o banco PrimeMarke de destino.
SELECT COUNT(*) AS migracoes_aplicadas, 14 AS esperado
FROM schema_migrations
WHERE version IN ('09','10','11','12','13','14','15','16','17','17.1','18','19','20','21');
SELECT TABLE_NAME, ENGINE
FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('recurring_services','service_renewals','service_history');
SELECT TABLE_NAME, COLUMN_NAME, EXTRA
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('recurring_services','service_renewals','service_history') AND COLUMN_NAME='id';
SELECT COLUMN_TYPE AS modalidades_financeiras
FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='finance_plans' AND COLUMN_NAME='kind';
SELECT COUNT(*) AS total_tabelas, 47 AS esperado
FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE';
