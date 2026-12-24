# PrimeMarke MVC — Bloco 08.1: MySQL, usuários e senha mínima de 8 caracteres

Projeto PHP MVC com PDO, MySQL/MariaDB, painel Bootstrap, site público Tailwind e idiomas PT-BR/EN. Os artigos, projetos e contas administrativas passam a ser persistidos no banco relacional. O pacote contém os JSON da versão anterior apenas para a migração inicial.

## Atualização do Bloco 08 para 08.1 (projeto já migrado)

- Utilize o ZIP de atualização rápida: extraia a pasta `newprimemarke` e copie os arquivos para o projeto existente, substituindo os arquivos de mesmo nome após fazer backup.
- A atualização rápida contém apenas o modelo de usuários, as duas telas de senha, o script de recuperação e este README. Não contém dados JSON, uploads, configurações ou SQL.
- Não reinstale o banco, não execute a migração novamente e não altere os hashes manualmente.
- Inicie o MySQL e siga a seção “Esqueci a senha anterior” para redefinir a conta com o mínimo de 8 caracteres.

## 1. Instalação e migração no XAMPP (Windows)

Requisitos: PHP 8.0+ com PDO, pdo_mysql, mbstring, fileinfo e session; MySQL 5.7+/8.x ou MariaDB 10.4+ com InnoDB; Apache com mod_rewrite e AllowOverride. A instalação foi testada em PHP 8.4 e MariaDB 11.8.9; valide também no XAMPP e na hospedagem de destino.

**Antes de atualizar, faça backup completo do projeto e de todos os dados.** Durante a troca, evite cadastrar ou editar conteúdo na versão anterior.

1. Faça uma cópia da sua pasta atual de `C:\xampp\htdocs\newprimemarke` fora de `htdocs`.
2. Extraia o ZIP e copie os arquivos **de dentro de newprimemarke** para a pasta do projeto no XAMPP. Preserve a pasta `.git`, a sua configuração de e-mail e eventuais ajustes próprios. Se já cadastrou novos artigos/projetos ou mudou a senha, **restaure os seus arquivos** de `storage/data/admin.json`, `articles.json`, `projects.json` do backup sobre os arquivos de exemplo incluídos no pacote, antes da migração. Preserve também as imagens e uploads de `public/assets/img`.
3. Inicie Apache e MySQL no XAMPP. Abra http://localhost/phpmyadmin/ e execute na aba SQL:

```sql
CREATE DATABASE IF NOT EXISTS primemarke
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Use um banco novo/vazio reservado para este projeto. O instalador cria as tabelas do arquivo `database/schema.sql` automaticamente. Se preferir, importe o schema pelo phpMyAdmin após selecionar o banco; ainda é necessário executar o próximo passo para inserir os dados.

4. A conexão padrão de desenvolvimento é host `127.0.0.1`, porta `3306`, banco `primemarke`, usuário `root` e senha vazia. Ajuste se seu XAMPP utiliza outra configuração: copie `config/database.local.example.php` para `config/database.local.php` e edite. Variáveis de ambiente `PM_DB_HOST`, `PM_DB_PORT`, `PM_DB_NAME`, `PM_DB_USER`, `PM_DB_PASSWORD` têm prioridade. Nunca publique credenciais; em produção não use root, senha vazia ou phpMyAdmin aberto.

5. No terminal PowerShell do VS Code:

```powershell
cd C:\xampp\htdocs\newprimemarke
C:\xampp\php\php.exe scripts/migrate.php --name="Seu nome" --email="seu-email@dominio.com"
```

Substitua nome e e-mail pelos dados da sua conta. O script migra os artigos e projetos, incluindo IDs, slugs, texto, categorias, tecnologias, imagens, status e ordem de exibição. O hash da senha anterior é reaproveitado na primeira conta, com o perfil de Superadministrador. As imagens permanecem na mesma pasta. Se não houver admin.json, defina previamente `PM_ADMIN_PASSWORD` com uma senha nova de 8 caracteres ou mais (no máximo 72 bytes); o script criará o hash.

A importação dos registros é transacional: se algum registro for inválido, nenhuma linha da migração será confirmada; tabelas vazias podem permanecer. Repetir o comando após a conclusão não modifica dados nem cria contas adicionais. Se o banco contiver dados sem marcador de migração, o instalador recusa sobrescrevê-los. Não apague o marcador de migração. Os arquivos JSON originais não são modificados.

6. Acesse http://localhost/newprimemarke/admin/login. Utilize o e-mail informado e a **senha administrativa anterior**. A sessão antiga, que não tinha identificação de usuário, não é reutilizada.

### Esqueci a senha anterior

No PowerShell, redefina a senha do único Superadministrador ativo, sem precisar saber o e-mail:

```powershell
cd C:\xampp\htdocs\newprimemarke
$env:PM_ADMIN_PASSWORD = ([System.Net.NetworkCredential]::new('', (Read-Host 'Nova senha (8 caracteres ou mais)' -AsSecureString))).Password
C:\xampp\php\php.exe scripts/create-admin.php --superadmin --reset
Remove-Item Env:PM_ADMIN_PASSWORD
```

Se houver mais de um Superadministrador ativo, o script não altera nenhuma conta automaticamente. Identifique o e-mail com:

```powershell
C:\xampp\php\php.exe scripts/create-admin.php --list
```

Depois, use `C:\xampp\php\php.exe scripts/create-admin.php --email="seu-email@dominio.com" --reset` em vez de `--superadmin --reset`. A opção `--list` mostra ID, e-mail, perfil e situação, nunca a senha ou seu hash.

O script apenas redefine a senha de uma conta existente e invalida as sessões anteriores. Se estiver atualizando do Bloco 08, **não é necessário executar a migração novamente nem alterar o banco de dados**. Após a redefinição, use o e-mail exibido no terminal para entrar com a nova senha. Não há senha padrão ou recuperação via e-mail nesta versão. Não informe senhas em argumentos da linha de comando.

## 2. Banco de dados

| Tabela | Finalidade |
| --- | --- |
| users | Nome, e-mail único, hash, perfil, status, versão de sessão e datas |
| articles | Artigos, slugs únicos, publicações, destaque e conteúdo |
| projects | Projetos, tecnologias, link, ordem, imagem e visibilidade |
| app_state | Marca da migração e bloqueio transacional das operações administrativas |

Os IDs de artigos/projetos do JSON são preservados como strings. O campo tecnologias utiliza JSON **dentro do MySQL**, não um arquivo. Os timestamps ISO dos artigos foram mantidos para preservar integralmente os dados e a ordenação. O campo `sort_order` corresponde ao antigo `order`. A marca de migração evita a reimportação acidental de registros excluídos ou alterados depois da migração. O cache opcional da tradução continua em arquivo JSON, sem relação com conteúdo ou usuários.

## 3. Administração de usuários

Entre no painel com o Superadministrador e abra **Usuários > Novo usuário**. Preencha nome, e-mail, senha (mínimo de 8 caracteres, máximo de 72 bytes), confirmação, perfil e situação ativa. Use a edição para ajustar o perfil, desativar/reativar ou redefinir a senha de outro usuário. Cada alteração invalida sessões anteriores. Não há exclusão física de usuários; desative o acesso quando necessário.

| Permissão | Superadministrador | Administrador | Editor |
| --- | --- | --- | --- |
| Consultar artigos e projetos | Sim | Sim | Sim |
| Criar e editar rascunhos de artigos e projetos | Sim | Sim | Sim |
| Editar conteúdo publicado | Sim | Sim | Não |
| Publicar, despublicar e destacar | Sim | Sim | Não |
| Excluir artigos e projetos | Sim | Sim | Não |
| Gerenciar outros usuários | Sim | Não | Não |
| Alterar próprio nome, e-mail e senha | Sim | Sim | Sim |

Editores consultam a listagem geral, mas não podem alterar conteúdo já publicado; seus novos cadastros são rascunhos. As permissões são validadas no servidor, além da interface. O usuário autenticado não pode mudar o próprio perfil de acesso nem desativar a própria conta, e deve existir ao menos um Superadministrador ativo. Todos podem acessar Meu perfil com a senha atual, antes de alterar nome, e-mail ou senha.

## 4. Conteúdo público e painel

- Visão geral, busca, filtros, paginação e CRUD de artigos e portfólio preservados.
- Sete artigos e seis projetos do pacote anterior são disponibilizados como fonte de migração. As páginas públicas mantêm os slugs e as URLs. Se você alimentou o projeto localmente, migre seus próprios JSON em vez dos dados do pacote.
- Artigos: rascunhos/visibilidade, destaque único, título, autor, categoria, data, resumo, conteúdo e imagem. Formatação simples com ##, ###, - e >; HTML é renderizado como texto seguro.
- A data de publicação é informativa. Apenas publicados aparecem no site. Artigos relacionados, sumário e tempo de leitura continuam funcionando.
- Portfólio: título, descrição, tipo, tecnologias, link, ordem e status. Imagens JPG/PNG/WebP de até 3 MB ou URL externa, com validação de tipo e tamanho. Imagens antigas não são apagadas automaticamente.
- O visual, responsividade e a tradução da versão anterior foram mantidos. O painel continua em português.

## 5. Segurança, backups e produção

- Senhas novas têm mínimo de 8 caracteres (até 72 bytes). Prefira senhas longas, únicas e difíceis de adivinhar, principalmente para contas administrativas.
- O acesso utiliza hash de senha, sessão identificada por usuário, versão de sessão, tokens CSRF em operações POST, consultas preparadas e permissões validadas no backend. Falhas de banco mostram aviso sem expor credenciais.
- O limite de tentativas de login é por sessão; antes de produção, configure limitação adicional por IP/conta no servidor, HTTPS, cookies seguros e desabilite a exibição de erros do PHP. Não é uma auditoria de segurança completa.
- Use usuário MySQL exclusivo, com permissões limitadas ao banco. A instalação precisa criar tabelas e inserir registros; após instalar, a aplicação só precisa consultar, inserir, atualizar e excluir registros do próprio banco.
- Os diretórios `app`, `config`, `database`, `scripts` e `storage` são protegidos em Apache (habilite AllowOverride). Preferencialmente, o DocumentRoot deve apontar para `public`. Os scripts de migração e recuperação são exclusivamente CLI.
- Faça backup regular do banco **e** de `public/assets/img`. Depois de conferir a migração, guarde os JSON de origem fora do webroot e do repositório (especialmente admin.json). Não os utilize como fonte de atualização de conteúdo.
- Em novas versões, não reimporte os JSON; preserve o banco e os uploads. Não sobrescreva arquivos de configuração local.
- Caso qualquer problema ocorra, restaure o backup da versão anterior em uma pasta separada e não misture alterações feitas no MySQL com os dados JSON antigos.

## 6. Idioma completo (PT-BR / EN)

O motor de tradução e as traduções existentes foram preservados. Selecione as bandeiras na área pública; a preferência permanece durante a navegação.

### Estrutura

- `app/Views/components/shared/header.php`: cabeçalho e menu compartilhados.
- `app/Views/components/shared/translation-head.php`: inclusão única do motor.
- `public/assets/js/i18n.js`: detecta texto, placeholders, descrições e
  atributos de acessibilidade sem precisar marcar cada elemento com data-i18n.
- `public/assets/i18n/en.json`: traduções locais do conteúdo atual, prontas
  para uso sem serviço externo nem chaves. Nomes próprios e tecnologias
  permanecem quando apropriado.
- `public/assets/js/site-common.js`: menu mobile compartilhado.
- `app/Core/Translation.php`: provedor automático opcional do servidor.

A seleção de idioma não altera URLs, categorias, IDs, campos preenchidos,
valores de envio do formulário nem nomes técnicos. O painel administrativo
continua em português. As traduções atuais não dependem de uma API.

### Tradução automática de textos novos

Ao encontrar conteúdo novo sem tradução local, o motor tenta traduzir
automaticamente com a API Translator do navegador quando disponível.
A disponibilidade depende do navegador, do dispositivo e do contexto seguro
(HTTPS ou localhost); na primeira utilização pode ser necessário clicar
explicitamente na bandeira inglesa para baixar o modelo. Se o navegador
não oferecer a API, o conteúdo novo mantém o texto original.

Para automatizar textos novos de maneira independente do navegador,
há integração opcional com **Google Cloud Translation – Basic (v2)**:

1. Habilite Cloud Translation API em um projeto Google Cloud com faturamento
   configurado; crie uma chave e restrinja-a à API Cloud Translation
   (e ao IP do servidor, quando possível). Configure limites de consumo.
2. Configure no ambiente do PHP/Apache a variável
   `PM_GOOGLE_TRANSLATE_API_KEY` com sua chave, sem publicar a chave no Git,
   no JavaScript ou em arquivos acessíveis pelo navegador.
   No XAMPP use a configuração privada do Apache ou do ambiente do processo
   e reinicie o Apache. Em hospedagem utilize a configuração privada
   de variáveis de ambiente oferecida pelo provedor.
3. Habilite as extensões PHP `curl` e `dom` (XML).
4. Confirme permissão de escrita em `storage/data` (apenas o cache opcional de tradução). O cache fica em
   `translation-cache-en.json`, dentro desta pasta protegida.
5. Ao clicar em inglês, os textos públicos desconhecidos renderizados pelo
   servidor são traduzidos e guardados em cache. Se houver falha, preserva-se
   o texto original. Dados digitados pelo visitante nunca são enviados
   ao tradutor. A API externa pode gerar cobrança.

Documentação:
- https://developer.chrome.com/docs/ai/translator-api
- https://cloud.google.com/translate/docs/reference/rest/v2/translate

## 7. Homologação

- Confira os totais na dashboard e os artigos/projetos originais no site.
- Verifique os registros nas tabelas do phpMyAdmin e a conta inicial.
- Crie dois usuários de teste (Administrador e Editor); confira menu e permissões.
- Como Editor, crie e edite um rascunho; como Administrador, publique-o e confirme no site.
- Desative o usuário e verifique se ele perde acesso inclusive em uma sessão já aberta.
- Teste o próprio perfil, senha, logout, upload, filtros e idioma em desktop e celular.
- Revise os textos de exemplo antes de publicá-los em produção.

Validação automática realizada em banco isolado: igualdade de todos os campos dos 7 artigos, 6 projetos e hash original; reexecução sem alteração; rollback diante de erro de duplicidade; autenticação com e-mail e senha; CRUD e permissões dos três perfis, CSRF, sessões revogadas, alteração de perfil, upload e páginas públicas.

Teste Chromium: cadastro, login e interface por perfil nas larguras 320, 390, 768 e 1366 px, sem rolagem horizontal da página nas novas telas (estilos locais; CDNs bloqueadas no teste). A aparência com Bootstrap/Font Awesome via CDN e a configuração do Apache no XAMPP devem ser conferidas no ambiente final.

Validação do Bloco 08.1: redefinição CLI de uma única conta Superadministrador ativa e por e-mail, bloqueio de seleção ambígua, rejeição de 7 caracteres, aceitação de 8 caracteres em cadastro/perfil/recuperação, login após alteração e validação das telas. Testado em banco MariaDB isolado.
