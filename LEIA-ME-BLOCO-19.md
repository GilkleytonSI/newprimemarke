# PrimeMarke — Bloco 19 | Central de Notificações e Alertas

Atualização incremental do Bloco 18. As entregas XAMPP e Hostinger têm a mesma funcionalidade, com pontos de entrada apropriados para cada ambiente. **Não importe um banco completo nem execute scripts antigos de limpeza.**

## Antes de atualizar

1. Faça backup do banco MySQL e de toda a instalação, inclusive configurações privadas e uploads.
2. Confirme que as migrações 09 a 18 (inclusive 17.1) estão registradas em `schema_migrations`. São 11 marcadores anteriores. O projeto precisa estar funcional.
3. Pause temporariamente as operações durante a instalação. Mantenha o backup fora da pasta pública.
4. Extraia o pacote de atualização em uma pasta temporária no computador. Não apague nem substitua a pasta inteira da instalação.

## Ordem recomendada — XAMPP

1. No phpMyAdmin local, selecione o banco existente da PrimeMarke e importe somente `database/upgrade-19.sql` do ZIP. Alternativamente, copie primeiro apenas `database/upgrade-19.sql` e `scripts/upgrade-19.php` para a instalação e execute:
   
   ```bat
   cd C:\xampp\htdocs\newprimemarke
   C:\xampp\php\php.exe scripts/upgrade-19.php
   ```
   
   O caminho é ilustrativo; adapte ao nome da sua pasta local.
2. Execute `database/conferir-bloco-19.sql` para conferir o resultado: **12 migrações necessárias e as duas tabelas de notificações**. O esquema original completo agora possui 42 tabelas.
3. Mescle os arquivos de atualização na raiz do projeto existente, respeitando os caminhos `app/`, `public/assets/`, `database/`, `scripts/` e `index.php`. Não substitua o diretório inteiro.
4. Faça login e acesse `/admin/notificacoes` usando a URL base local. Valide todos os testes indicados abaixo.

## Ordem recomendada — Hostinger

1. Faça backup pelo hPanel. No phpMyAdmin da Hostinger, selecione o banco já utilizado em produção, e importe somente `primemarke_app/database/upgrade-19.sql`.
2. Confira com `primemarke_app/database/conferir-bloco-19.sql`. O resultado esperado é 12 migrações e as duas novas tabelas. Se houver erro, não prossiga com a substituição do index.php.
3. Pelo gerenciador de arquivos, acesse todos os arquivos da hospedagem e navegue ao diretório do domínio, por exemplo `domains/primemarke.com/`. Mescle os arquivos do ZIP nas duas pastas irmãs `primemarke_app/` e `public_html/` existentes, conservando suas posições.
4. NÃO copie a versão XAMPP para a hospedagem. O index.php privado deste pacote conserva a raiz pública separada e os cookies HTTPS. O arquivo `primemarke_app/config/database.local.php`, o arquivo público `public_html/index.php`, os uploads, os documentos privados e o .htaccess existentes não são substituídos.
5. Acesse `https://primemarke.com/admin/notificacoes` e `https://primemarke.com/portal/notificacoes` com contas válidas.

O Bloco 18 permanece acessível após a migração SQL isolada, porque seu verificador considera apenas versões anteriores. Substitua os arquivos do Bloco 19 somente após confirmar a migração.

## O que foi implementado

- Sininho com contador de não lidas no cabeçalho administrativo e do Portal do Cliente;
- Menu administrativo Notificações; Portal com acesso em Alertas;
- Central responsiva, prioridade alta/normal/baixa, filtro por módulo, situação e prioridade, paginação, abrir registro (marca como lida), marcar individualmente, marcar como não lida e marcar todas as disponíveis;
- Preferências pessoais por módulo, inicialmente habilitadas;
- Eventos de leads, propostas, clientes, contratos, projetos, entregas, portal, solicitações, contas a pagar e receber, avaliações e módulos de conteúdo (artigos, portfólio não publicado, categorias, mídias, configurações e usuários);
- Portal limitado aos próprios projetos/arquivos publicados, cobranças e pagamentos, solicitações visíveis e avaliação. Não há acesso a leads, despesas, histórico interno ou notas privadas de outros usuários;
- Datas de referência de alertas em America/Fortaleza. Avisos de prazo com até 7 dias (contratos: até 30 dias), vencimento hoje e em atraso. Cobranças pagas/canceladas e despesas quitadas/canceladas deixam de gerar alerta de vencimento. Estornos podem reabrir o alerta;
- Preferências e leituras guardadas em duas tabelas novas com chave composta: `notification_reads` e `notification_preferences`. Não precisam de AUTO_INCREMENT. Permissões e escopo são reavaliados ao listar, contar e abrir notificações; ações de leitura/preferência têm CSRF.

A central consulta registros oficiais existentes, sem copiar mensagens/anexos privados para outra tabela. Eventos históricos aparecem nos últimos 90 dias, por fonte até 250 ocorrências, e alertas ativos podem ser mais antigos. Ao resolver um prazo ou revogar uma publicação, o alerta sai da central. O histórico detalhado continua no módulo de origem. O portfólio não possui data de atualização no esquema anterior: seus rascunhos são alertas de estado desde a ativação do bloco, não eventos datados de criação. A central não gera mensagens externas, e-mails, WhatsApp ou push; não exige cron. O contador é consultado ao carregar a página e a cada dois minutos enquanto visível, sem prolongar a sessão do Portal por polling.

## Correções anteriores incorporadas

`app/Core/Database.php` — ou `primemarke_app/app/Core/Database.php` na Hostinger — mantém a configuração confirmada no ambiente de produção:
```php
self::$pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
```
O ponto de entrada registra SQLSTATE, código MySQL, nome do arquivo e linha no log privado. Não mostra credenciais nem mensagens SQL ao público. A configuração MySQL local/Hostinger já existente não está no ZIP de atualização.

## Homologação antes de publicar a atualização

- [ ] Importação reporta 12 migrações, 42 tabelas no esquema completo e duas tabelas de notificações.
- [ ] Login administrativo e cadastro de cliente continuam funcionando.
- [ ] Gere um lead novo, proposta ou atendimento e veja a notificação administrativa.
- [ ] Confira alerta de contrato com vencimento em até 30 dias e cobrança/despesa em até 7 dias. Registre pagamento e confira que o alerta de vencimento some quando o saldo zera.
- [ ] Abra uma notificação; ela será lida. Marque como não lida, filtre, marque todas e teste as preferências com dois administradores diferentes.
- [ ] Entre com editor: não deve receber informações de gestão comercial, financeiro ou usuários.
- [ ] No Portal de Cliente A, publique um projeto, compartilhe entrega e envie resposta da equipe. Acesse o Portal de Cliente B: não deve ver nenhuma dessas notificações de A.
- [ ] Oculte um projeto ou revogue arquivo compartilhado; o alerta correspondente não deve aparecer ao cliente. Notas internas de solicitações não geram alertas para o cliente.
- [ ] Confira a avaliação pendente no admin; publique e confira o aviso de moderação no Portal.
- [ ] Teste 320/375px e desktop, menus e botões, e que o contador atualiza.
- [ ] Confirme os módulos do site, blog, portfólio e financeiro anteriores.

Teste opcional, somente leitura, a partir da pasta privada do projeto:
```bash
php scripts/test-notifications.php
```
No Windows: `C:\xampp\php\php.exe scripts/test-notifications.php`. Na Hostinger, se houver SSH, execute em primemarke_app. A distribuição também contém a consulta SQL de conferência; a versão Hostinger atualiza o verificador completo de hospedagem. Se aparecer erro 503, confira SQLSTATE/código MySQL e linha do log privado `primemarke_app/storage/logs/php-error.log`. Não habilite display_errors no site público.

## Validação e reversão

A estrutura foi conferida contra o Bloco 18 e as consultas foram verificadas em uma base espelho de teste (SQLite), incluindo fixtures de isolamento de clientes, invisibilidade de projetos, notas internas, pagamentos e estornos. O JavaScript passou por checagem de sintaxe. A execução PHP/MySQL e os testes de navegação precisam ser realizados no XAMPP e, depois, na Hostinger de destino; não houve acesso ao seu servidor/banco. Em caso de problema, restaure os arquivos anteriores do backup (mantenha as duas novas tabelas e o marcador 19, que não interferem no verificador 18), e investigue. Não restaure um banco antigo por cima de registros mais recentes sem plano de recuperação.

Não utilize os scripts antigos de limpeza do banco após instalar novos módulos.
