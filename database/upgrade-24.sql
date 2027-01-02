-- Bloco 24: relatórios consultam as tabelas dos módulos existentes.
-- Não cria tabelas nem modifica dados operacionais.
INSERT INTO schema_migrations(version)
SELECT '24' FROM DUAL
WHERE (SELECT COUNT(*) FROM schema_migrations
       WHERE version IN ('09','10','11','12','13','14','15','16','17','17.1','18','19','20','21','22','23'))=16
ON DUPLICATE KEY UPDATE version=VALUES(version);
