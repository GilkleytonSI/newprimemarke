-- Somente leitura: selecione o banco já existente da PrimeMarke.
SELECT COUNT(*) AS migracoes_aplicadas,17 AS esperado
FROM schema_migrations WHERE version IN ('09','10','11','12','13','14','15','16','17','17.1','18','19','20','21','22','23','24');
SELECT COUNT(*) AS total_tabelas,52 AS esperado FROM INFORMATION_SCHEMA.TABLES
WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE';
SELECT version,applied_at FROM schema_migrations WHERE version='24';
