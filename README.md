# PrimeMarke MVC — Bloco 24: Central de Relatórios Gerenciais

Consulte LEIA-ME-BLOCO-24.md. Atualize a partir do Bloco 23 usando o pacote incremental e a migração 24 (somente marcador).

# PrimeMarke MVC — Bloco 23: Dashboard Estratégico e Indicadores de Desempenho

Consulte LEIA-ME-BLOCO-23.md. Atualize a partir do Bloco 22 com os arquivos incrementais e a migração 23. Não recrie seu banco existente.

# PrimeMarke MVC — Bloco 22: Catálogo de Serviços e Precificação Comercial

Consulte LEIA-ME-BLOCO-22.md. Para atualizar uma instalação existente, use o ZIP incremental e importe somente upgrade-22.sql. Em instalação nova, siga os passos históricos e aplique as migrações na ordem até 22.

# PrimeMarke MVC — Bloco 21: Gestão de Serviços Recorrentes e Renovações

Consulte LEIA-ME-BLOCO-21.md. Para uma instalação nova siga as etapas históricas, aplique as migrações 09 até 20 e depois 21. Para ambiente existente use apenas o pacote incremental.

# PrimeMarke MVC — Bloco 20: Agenda Comercial e Operacional

Consulte LEIA-ME-BLOCO-20.md para atualizar. O pacote completo é uma base de código para XAMPP; em uma instalação nova, siga os passos históricos, aplique as migrações 09 a 19 e depois 20. Para ambiente existente use somente o ZIP incremental.

# PrimeMarke MVC — Bloco 19: Central de Notificações e Alertas

Antes de atualizar um ambiente existente, consulte LEIA-ME-BLOCO-19.md e use o ZIP incremental. Para uma instalação nova, siga os passos históricos abaixo, depois execute scripts/upgrade-19.php. Não sobrescreva storage ou configuração local de uma instalação existente.

# PrimeMarke MVC — Bloco 18: Avaliações de Clientes e Depoimentos

## Atualização do Bloco 17.1 (projeto existente)

1. Faça backup dos arquivos e do MySQL. Suspenda alterações durante a atualização.
2. Extraia o ZIP incremental e copie o conteúdo de `newprimemarke` sobre sua instalação, mantendo configuração, mídias e anexos privados.
3. Com o MySQL iniciado, execute no PowerShell:

```powershell
cd C:\xampp\htdocs\newprimemarke
C:\xampp\php\php.exe scripts/upgrade-18.php
```

A atualização adiciona apenas a tabela `client_testimonials` e o marcador `18` em `schema_migrations`. Os dados anteriores são preservados. Em instalação nova, execute os upgrades 09 a 17.1 e depois 18.

### Avaliações e depoimentos
- O cliente com conta ativa no Portal acessa **Minha avaliação**, escolhe uma nota de 1 a 5 estrelas, nome público, empresa opcional, escreve de 10 a 800 caracteres e autoriza a publicação. Também pode usar um nome abreviado. Há uma avaliação por cliente, não por projeto. Não há envio anônimo ou aberto a visitantes sem login.
- O envio fica aguardando aprovação. **Administração → Avaliações** permite buscar, filtrar por nota e situação, publicar, ocultar e definir a ordem (menor primeiro); admin e superadmin têm a permissão `testimonials.manage`. Não é permitido alterar o texto ou a nota do cliente no administrativo. O histórico de moderação e envio fica no histórico do cliente.
- Editar ou reenviar uma avaliação publicada oculta a versão anterior e exige nova aprovação. Retirar a autorização remove imediatamente a nota, nome público, empresa e texto do cadastro, mantendo apenas registro de retirada e histórico de eventos sem o texto. O cliente pode reenviar depois. Se não tiver acesso ao portal, pode solicitar a retirada pelo contato da agência.
- A página inicial exibe apenas avaliações publicadas e autorizadas; os três depoimentos fictícios originais foram removidos, sem cadastrar avaliações falsas. Sem avaliações, há aviso e link para avaliação. Os avatares são iniciais, sem fotos externas. O texto público usa o mecanismo PT/EN existente quando a tradução automática está disponível; os nomes e empresas são preservados.
- O antigo script de limpeza geral do Bloco 17 não é compatível com a estrutura atual. Não o execute novamente.

## Histórico: Bloco 17.1 — Gestão Financeira e Contas a Pagar

PHP MVC, MySQL/MariaDB, PDO, Bootstrap e Tailwind. Inclui todos os módulos anteriores, centraliza os leads e as propostas comerciais no MySQL e gera PDF diretamente no servidor, sem recriar o banco.

## Atualização do Bloco 17 (projeto existente)

1. Faça backup completo do banco MySQL, dos arquivos e dos anexos privados. Suspenda alterações durante a atualização.
2. Extraia o ZIP incremental e copie o conteúdo de `newprimemarke` sobre a instalação atual. Preserve seus arquivos de configuração e uploads.
3. Com o MySQL ligado, execute no PowerShell:

```powershell
cd C:\xampp\htdocs\newprimemarke
C:\xampp\php\php.exe scripts/upgrade-17.1.php
```

A atualização é aditiva: cria `finance_expense_plans`, `finance_payables`, `finance_expense_payments`, `finance_expense_history` e o marcador `17.1` em `schema_migrations`. Não é necessário recriar o banco, importar dados de exemplo ou limpar novamente. Execute os upgrades 09 a 17 e 17.1 na ordem se for uma instalação nova. O Bloco 17.1 requer os anteriores; caso a migração inicial esteja ausente, siga o procedimento de instalação. Os scripts antigos de limpeza do Bloco 17 recusam a estrutura nova; não os altere para contornar a validação.

### Contas a pagar

- **Financeiro → Visão financeira** apresenta entradas e saídas confirmadas do mês, resultado líquido registrado (entradas menos saídas), saldos pendentes, vencidos e despesas pagas por categoria. O resultado NÃO é o saldo bancário nem lucro contábil; não contempla saldo inicial nem movimentações externas.
- **Contas a pagar → Nova despesa:** informe descrição, fornecedor/beneficiário, categoria, valor total, data de emissão, primeiro vencimento e número de parcelas (1 a 120). Use 1 para despesa única. A emissão não pode ser futura e o vencimento não pode anteceder a emissão. O valor é dividido exatamente em centavos, mantendo o dia original ou último dia do mês. A criação é transacional e protegida contra reenvio do mesmo formulário.
- **Categorias predefinidas:** hospedagem/domínios, softwares/assinaturas, marketing/publicidade, equipamentos, serviços/fornecedores, administrativas, transporte, internet/telefonia, tributos/taxas e outras. Fornecedor é um texto informativo, não um cadastro de fornecedor independente.
- **Pagamento manual:** abra uma parcela e registre o valor efetivamente pago, a data, forma e referência opcional. Permite pagamentos parciais e integrais; não aceita valor maior que saldo, data anterior à emissão nem futura. Status: em aberto, parcial, vencida, paga e cancelada. Havendo saldo com vencimento ultrapassado, o status é vencida mesmo se houve baixa parcial.
- **Estorno, cancelamento e reagendamento:** o estorno exige motivo e mantém histórico, devolvendo o valor ao saldo interno. Não há devolução bancária automática. Só é possível cancelar parcelas sem pagamentos válidos. Reative parcelas canceladas ou altere vencimentos de parcelas em aberto com justificativa. Dados originais do lançamento permanecem para auditoria; se descrição/valor/origem estiverem incorretos, cancele as parcelas pertinentes e cadastre novamente conforme necessário.
- **Filtros:** situação, categoria, intervalo de vencimento, descrição, fornecedor ou protocolo. Os totais dos cartões são da carteira completa e independem da filtragem. Valores estornados e cancelados são excluídos dos indicadores; um estorno ajusta o mês do pagamento original.
- **Segurança:** despesas e visão consolidada são exclusivamente administrativas (admin e superadmin com `finance.manage`). Clientes continuam vendo somente suas próprias contas a receber no portal, sem acesso a despesas da agência. Os registros operacionais existentes não são alterados.
- Não há integração com bancos, pagamentos automáticos, emissão de comprovante bancário, geração de despesas recorrentes por cron ou cadastro separado de fornecedores nesta etapa. Os pagamentos são registros internos. 

## Histórico: Bloco 17 — Gestão Financeira e Contas a Receber

## Atualização do Bloco 16 (projeto existente)

1. Faça backup completo do MySQL, dos arquivos e dos anexos privados em `storage/deliveries` e `storage/support`. Suspenda alterações durante a atualização.
2. Extraia o ZIP incremental e copie o conteúdo de `newprimemarke` sobre a instalação atual. Nenhuma configuração local, imagem, entrega ou anexo é incluída na atualização.
3. Com o MySQL ligado, execute no PowerShell:

```powershell
cd C:\xampp\htdocs\newprimemarke
C:\xampp\php\php.exe scripts/upgrade-17.php
```

A atualização cria quatro tabelas aditivas (`finance_plans`, `finance_receivables`, `finance_payments`, `finance_history`) e o marcador 17 em `schema_migrations`. Pode ser executada novamente sem recriar os dados. Se faltar algum bloco anterior, execute os upgrades 09 a 17 na ordem. Os contratos antigos não geram cobranças automaticamente.

### Como utilizar o financeiro

- No painel, abra **Financeiro → Gerenciar planos de cobrança**, escolha um contrato ativo ou concluído de um cliente ativo. Também há atalhos no cadastro do cliente e no contrato.
- **Plano do valor contratado:** gera uma única programação de 1 a 120 parcelas. O pagamento único usa 1 parcela. O valor total vem do contrato (proposta aceita); não pode ser digitado novamente. Os centavos excedentes da divisão são distribuídos nas primeiras parcelas para somar exatamente o valor contratado. O primeiro vencimento pode ser histórico para registrar dívida antiga. Os seguintes mantêm o dia original ou o último dia do mês, se necessário.
- **Mensalidade recorrente adicional:** para manutenção, hospedagem ou suporte acordado separadamente. Não é a repetição do valor do contrato. Exige confirmação específica, contrato ativo não vencido e cliente ativo. Cadastre o valor e o primeiro vencimento, gere de 1 a 24 meses por lote dentro do período do contrato. O próximo lote começa na sequência seguinte, sem duplicar. É possível pausar e reativar. O valor mensal inicial não é editável nesta versão; são mantidas as condições geradas. Esta versão NÃO contém cron, boleto bancário, Pix integrado, cobranças automáticas ou débito automático.
- **Recebimentos:** abra uma cobrança, registre o valor confirmado (parcial ou total), data efetiva não futura e forma de pagamento. Não permite valor superior ao saldo ou pagamento duplicado por formulário desatualizado. Referências internas são opcionais e não aparecem no portal. Valores em centavos inteiros.
- **Recibos:** cada recebimento tem seu PDF numerado e dados congelados no lançamento (incluindo o saldo naquele momento). Em caso de estorno, o recibo passa a exibir ESTORNADO, sem validade de quitação. O documento é um registro do recebimento da agência, não nota fiscal nem comprovante emitido pelo banco. Não há assinatura eletrônica.
- **Ajustes:** reagende o vencimento com motivo enquanto houver saldo; cancele cobrança somente sem recebimentos válidos e reative quando o contrato permitir. Estorne um recebimento com motivo, preservando o histórico. Um estorno interno não devolve dinheiro automaticamente. Cancelar ou concluir contrato não cancela cobranças existentes; novas mensalidades ficam bloqueadas. Revise os saldos explicitamente, sem apagar histórico.
- **Indicadores:** saldo a receber, saldo vencido, total recebido, cobranças e recebimentos do mês. Uma cobrança está vencida quando possui saldo e o vencimento é anterior à data de hoje (America/Fortaleza), mesmo com recebimento parcial. Cobranças canceladas e recebimentos estornados não entram nos totais. Os estornos ajustam retroativamente os valores do mês do recebimento original. Os cartões são totais gerais (ou da conta do cliente); filtros afetam a listagem.
- **Portal do Cliente → Financeiro:** lista somente as cobranças vinculadas aos próprios contratos, independentemente da publicação do projeto. Pode ver saldo, status, pagamentos e baixar recibos, sem ações de alteração ou pagamento. A equipe mantém a responsabilidade por confirmar os recebimentos, não há pagamento online.
- Acesso financeiro administrativo apenas para admin/superadmin, protegido por CSRF, controle de revisão e validação transacional. O histórico interno e as referências administrativas não são exibidos ao cliente. Recomenda-se testar com os próprios dados em ambiente de homologação antes de uso real.

## Histórico: Bloco 16 — Central de Solicitações

## Atualização do Bloco 15 (projeto existente)

1. Faça backup do banco MySQL, de toda a pasta do projeto e dos anexos privados (`storage/deliveries` e, em atualizações futuras, `storage/support`). Suspenda alterações durante a atualização.
2. Extraia o ZIP incremental e copie o conteúdo de `newprimemarke` sobre sua instalação atual. Preserve os arquivos de configuração, imagens, mídias e entregas existentes.
3. Com o MySQL ligado, execute no PowerShell:

```powershell
cd C:\xampp\htdocs\newprimemarke
C:\xampp\php\php.exe scripts/upgrade-16.php
```

A atualização é aditiva e pode ser executada novamente. Cria `support_tickets`, `support_messages`, `support_attachments` e o marcador 16 em `schema_migrations`. Não execute novamente a migração inicial em uma instalação existente. Caso falte algum bloco, execute os upgrades 09 a 16 em ordem.

### Como utilizar

- Painel administrativo: **Solicitações → Nova solicitação**. Selecione um cliente ativo e, opcionalmente, um dos projetos publicados no portal. Crie o atendimento, informe categoria, prioridade, prazo e responsável (administrador ativo). Também há atalhos no cadastro do cliente e no projeto operacional.
- Portal: **Solicitações → Nova solicitação** ou abra um projeto e escolha **Nova solicitação**. O cliente pode escrever mensagens e enviar anexos, responder pedidos de materiais e acompanhar o protocolo SOL, prioridade, prazo, situação e histórico. Só vê solicitações próprias e associadas a projetos publicados, ou atendimentos gerais. Ocultar um projeto revoga acesso às solicitações/arquivos vinculados. Projetos concluídos publicados continuam aceitando solicitações.
- Categorias: suporte técnico, materiais e informações, ajustes no projeto, dúvidas e outros. Situações: aberta, em atendimento, aguardando cliente/equipe, resolvida e encerrada. Respostas públicas mudam automaticamente para aguardando o outro lado. É possível responder a uma resolvida (reabre o atendimento); uma encerrada fica somente para consulta/baixar anexos. Apenas solicitações resolvidas podem ser encerradas pelo cliente. A equipe pode encerrar diretamente após confirmar.
- Notas internas e mudanças de responsável são exclusivas da equipe; nunca aparecem no portal. Administradores/superadministradores têm acesso; editores não. As decisões de aprovação formal de entregas continuam no Bloco 15, não são substituídas pela comunicação.
- Os indicadores de atividade não lida são atualizados ao carregar páginas e limpar ao ler o histórico recente. A leitura administrativa é compartilhada pela equipe (não individual). Não há notificações por e-mail/WhatsApp, atualização em tempo real ou assinatura digital nesta etapa.
- Um anexo por mensagem: PDF, ZIP, PNG, JPG/JPEG, WebP ou TXT, até 10 MB, com validação de extensão/MIME, nome aleatório, hash e download autenticado. Notas internas não aceitam anexos. Os arquivos são armazenados em `storage/support`; conceda escrita ao PHP nessa pasta ou na pasta `storage`, nunca acesso HTTP direto. Configure `upload_max_filesize=10M` e `post_max_size=12M` (ou superior). O ZIP não é extraído. Validação de tipo não substitui antivírus; em produção, revise anexos antes de abrir. Em hospedagem use HTTPS, preserve os bloqueios de `.htaccess` e confirme que as áreas privadas não são servidas diretamente pelo servidor.

## Histórico: Bloco 15 — Portal do Cliente

## Atualização do Bloco 14 (projeto existente)

1. Faça backup completo do MySQL, dos arquivos do projeto e de `storage/deliveries`, que contém as entregas privadas. Suspenda alterações durante a atualização.
2. Extraia o ZIP incremental do Bloco 15 e copie o conteúdo de `newprimemarke` sobre o projeto atual. Nenhuma configuração local, imagem ou entrega privada é incluída no incremental.
3. Com o MySQL ligado, execute no PowerShell:

```powershell
cd C:\xampp\htdocs\newprimemarke
C:\xampp\php\php.exe scripts/upgrade-15.php
```

4. Após a confirmação, mantenha seu acesso administrativo em http://localhost/newprimemarke/admin/login. O cliente usa http://localhost/newprimemarke/portal/login ou o item **Área do cliente** no menu público.
5. A migração é aditiva e cria `portal_accounts`, `portal_projects`, `portal_shares`, `portal_login_limits` e o marcador 15 em `schema_migrations`. Não recrie o banco nem execute a migração inicial em instalações existentes. Se faltar bloco anterior, execute os upgrades 09 a 15 na ordem. O portal começa sem contas e sem projetos ou arquivos liberados, mesmo que existam entregas aprovadas internamente.

### Primeiro acesso do cliente

- Entre no painel em **Clientes → abrir cadastro → Portal do Cliente**. O cliente precisa estar ativo e ter e-mail válido. Clique em **Gerar convite de acesso** e confirme o e-mail. A conta é vinculada ao cadastro do cliente e possui autenticação própria.
- Copie imediatamente o link de ativação que aparece uma única vez na tela. O token é de uso único, válido por 48 horas e armazenado no banco apenas como hash. Configure previamente a URL pública real do site para produzir o endereço absoluto correto (em produção use HTTPS). Sem URL pública configurada, o endereço exibido é relativo à instalação; copie/adapte-o ao domínio correto. Envie manualmente e em privado ao destinatário confirmado. Não há envio automático de e-mail/WhatsApp.
- O cliente abre o link, define e confirma a senha (mínimo oito caracteres, máximo 72 bytes) e entra no portal com seu e-mail. Senhas são armazenadas por hash. Não há senha padrão, cadastro público nem recuperação automática.
- Em **Minha conta**, o cliente pode alterar a própria senha informando a atual. Para perda de senha, gere novo convite no painel. Gerar novo convite revoga o antigo acesso e invalida as sessões anteriores imediatamente; desativar a conta, inativar o cliente ou alterar seu e-mail também revoga o acesso. Ativar novamente exige novo convite. A autenticação usa cookie próprio, separado do login administrativo, sessão regenerada, limite de duas horas de inatividade/24 horas totais e proteção contra tentativas repetidas (cinco falhas por e-mail e 25 por endereço IP em 15 minutos). O portal não oferece MFA.
- Use a nova conta e confirme o acesso antes de compartilhar projetos reais. Não compartilhe tokens de convite em grupo ou em canais públicos; evite registrar a query string de ativação em logs de servidor/proxy. O convite não deve ser utilizado como prova formal de identidade.

### Publicar o acompanhamento e as entregas

1. Abra **Projetos e entregas → projeto → Portal do Cliente**. Revise os títulos do projeto e das etapas, escolha Visível ao cliente vinculado e, se quiser, escreva uma mensagem exclusiva para o portal. Por padrão, tudo fica privado. O cliente vê título, datas, situação, progresso do checklist, nomes/prazos das etapas e contagens operacionais. Não vê detalhes das tarefas, responsáveis, objetivos internos, notas privadas, histórico interno nem arquivos não publicados.
2. Em **Entregas e versões**, faça upload como no Bloco 14. Cada versão permanece privada até a sua liberação explícita. Para uma versão mais recente em revisão e projeto aberto, clique em **Solicitar revisão do cliente**. Confira título/nome do arquivo e mensagem que serão exibidos. O cliente poderá ver e baixar essa versão.
3. Na área do cliente, ele confirma e registra **Aprovar entrega** ou **Solicitar ajustes**. Para ajustes, a descrição é obrigatória. O sistema vincula a decisão à versão e ao cadastro do cliente, guarda data, autor e observação e atualiza a situação operacional da entrega na mesma transação. Uma decisão não pode ser enviada novamente sobre a mesma versão. Uma ação com revisão desatualizada é bloqueada.
4. Se houver solicitação de ajustes, envie uma nova versão pelo painel e libere-a separadamente. As anteriores continuam disponíveis apenas se tiverem sido explicitamente liberadas e não revogadas. A equipe vê o comentário e histórico; com revisão de cliente pendente, a decisão interna é bloqueada até a revogação explícita da liberação. Não é possível alterar uma aprovação externa já registrada retroativamente; a equipe pode reabrir os ajustes e enviar outra versão.
5. A aprovação pelo cliente conta para o progresso de entregas do Bloco 14. Para arquivos já aprovados internamente (inclusive projeto concluído), use **Disponibilizar arquivo final** na versão mais recente. Isso não inventa aprovação retroativa do cliente. Arquivos aprovados no portal permanecem baixáveis enquanto projeto, conta e versão forem visíveis. O cliente não encerra o projeto; a equipe conclui a operação após cumprir as regras do Bloco 14.
6. Para retirar um arquivo, use **Revogar acesso a esta versão**. Para suspender todo o acompanhamento e downloads, altere a visibilidade do projeto para Privado. Ocultar o projeto não apaga as liberações já registradas; ao republicar, as versões que continuarem liberadas reaparecem. Revogação não apaga nem recupera cópias já baixadas externamente.

### Segurança e escopo

- Cada consulta, download e resposta no portal confirma sessão ativa, cliente vinculado ao contrato, visibilidade do projeto e liberação individual do arquivo. O ID de outro projeto/arquivo não concede acesso. O perfil Editor e os clientes não têm permissão para administrar convites, publicações ou compartilhamentos.
- A área privada não usa tradução automática, fontes externas, analytics ou assets de terceiros. Os headers restringem cache, envio de referência, indexação e incorporação por iframe. O bloqueio contra indexação não é substituto da autorização.
- Os downloads passam pelo PHP, com validação de autorização, tamanho e SHA-256, e nunca expõem o nome físico de armazenamento. Mantenha `storage/` inacessível via HTTP direto, preferencialmente usando `public/` como DocumentRoot. Valide as regras no Apache/hospedagem, limites e permissões do PHP. Backups devem conter o banco e as entregas privadas juntos.
- A revisão no portal é um registro operacional de uma conta autenticada; não é assinatura eletrônica certificada. O portal não inclui upload do cliente, pagamento, chat, envio automático de mensagens, consulta de toda a carteira de propostas/contratos ou assinatura. Somente a referência do contrato vinculado é exibida em seus projetos publicados.

### Homologação do Bloco 15

1. Com dois clientes ativos e e-mails distintos, gere convites e crie as senhas. Tente usar novamente o link e redefinir a senha. Faça login como cliente e admin no mesmo navegador, em abas diferentes.
2. Antes de publicar, confirme que nenhum projeto nem arquivo existente aparece no portal. Publique o projeto do primeiro cliente e confirme que o outro não consegue acessá-lo, nem pelo endereço direto.
3. Compartilhe uma versão de teste para revisão. Solicite ajustes e envie v2. Confirme o histórico de v1, liberação explícita da v2, aprovação e reflexo no painel. Teste o bloqueio de decisão interna paralela, de respostas repetidas e de formulário desatualizado.
4. Conclua o projeto conforme as regras do Bloco 14; disponibilize um arquivo final aprovado. Baixe o arquivo com a conta correta e teste revogar a liberação e ocultar o projeto.
5. Desative uma conta e teste uma sessão existente. Altere o e-mail de um cliente e confira que o acesso anterior é revogado. Verifique permissões de Editor. Em homologação, confira HTTPS, proteção direta de storage, navegação em desktop e celular e layout público sem overflow.

Testes em PHP 8.4/MariaDB 11.8 isolado, partindo de registros, projetos e arquivos do Bloco 14: preservação antes/depois da migração, reexecução sem alterações, convites rotacionados e expirados, hash de senha, sessões separadas, alteração de senha, limitador, controle de acesso cruzado, CSRF, publicação, ocultação, decisões por versão, bloqueio de aprovação concorrente, downloads, revogação e desativação. A sintaxe PHP foi conferida. O Chromium local não estava disponível para testar visualmente o layout em desktop/celular; confira no ambiente real antes de liberar a clientes.

## Atualização do Bloco 13 (histórico — projeto existente)

1. Faça backup da base MySQL e da pasta do projeto, inclusive uploads, configurações privadas e suas alterações. Suspenda alterações durante a atualização.
2. Extraia o ZIP incremental do Bloco 14 e copie o conteúdo de `newprimemarke` sobre o projeto atual. Não sobrescreva configurações locais nem imagens. O pacote incremental não contém esses arquivos.
3. Com o MySQL ligado, no PowerShell:

```powershell
cd C:\xampp\htdocs\newprimemarke
C:\xampp\php\php.exe scripts/upgrade-14.php
```

4. Após confirmar a atualização, acesse http://localhost/newprimemarke/admin/login com a conta já existente. Os menus **Projetos e entregas** (operação) e **Portfólio** (publicação no site) são independentes.
5. A migração adiciona `work_projects`, `work_stages`, `work_tasks`, `work_deliveries`, `work_delivery_versions`, `work_history` e o marcador 14 em `schema_migrations`. Se os blocos 09 a 13 não estiverem instalados, execute os pendentes em sequência. Não recrie o banco e não execute novamente a migração inicial em banco existente. Não há projetos automaticamente criados.

### Fluxo operacional

- **Criar projeto:** Contratos → abra um contrato efetivamente vigente (início alcançado, não vencido, cliente ativo) → Criar projeto. Ou Projetos e entregas → Novo projeto → escolha o contrato. Existe um projeto por contrato, mesmo após encerramento; nova negociação/projeto deve partir de novo contrato. A origem comercial é somente leitura.
- **Planejamento:** título, descrição, responsável (administrador/superadministrador ativo), início e prazo final opcional. Marque o modelo inicial para gerar quatro etapas, quatro tarefas e a primeira entrega. Desmarque para montar o próprio fluxo. O cronograma pode ser ajustado dentro do projeto; se a vigência comercial mudar/expirar, a operação exibe aviso e preserva o acompanhamento existente. As datas de cada etapa/tarefa/entrega não podem anteceder o início do projeto. Revise prazos em relação ao contrato.
- **Etapas e tarefas:** crie, edite e ordene etapas; organize tarefas por etapa; atribua responsável e prazo. Use Concluir tarefa/Reabrir ou edite a situação (Pendente, Em andamento, Concluída, Cancelada). Os itens cancelados preservam o histórico e não entram no denominador do progresso. O percentual representa o checklist de tarefas, não horas ou faturamento. Se não houver tarefas válidas, permanece 0%.
- **Entregas:** cadastre título, descrição, prazo e etapa opcional. Envie arquivo PDF, ZIP, PNG, JPG, WebP ou TXT (até 10 MB), com comentário da versão. O sistema verifica extensão e MIME reais, não extrai ZIP e não executa o conteúdo. A entrega entra Em revisão. Registre aprovação interna, solicitação de ajustes (com motivo) ou cancelamento (com motivo). Após solicitar ajustes, envie outra versão; as anteriores permanecem disponíveis. Aprovações são internas, não comprovam aceite externo do cliente. A aprovação pode ser reaberta para ajustes enquanto o projeto estiver em aberto.
- **Situação do projeto:** Planejado → Em andamento → Pausado/Retomar → Concluído ou Cancelado. Para concluir, todas as tarefas válidas devem estar concluídas e todas as entregas válidas aprovadas, com pelo menos uma tarefa e uma entrega válidas. O cancelamento exige motivo. Encerrados ficam somente para consulta e downloads. O contrato não é encerrado automaticamente; enquanto houver projeto aberto, o sistema bloqueia concluir/cancelar seu contrato. Encerre primeiro a operação e depois o contrato, se adequado.
- **Dashboard:** indicadores de projetos planejados, em andamento, atrasados e concluídos; filtros por status, pesquisa e responsável. Atraso é calculado pelo prazo final do projeto e a data local, não é uma alteração automática de status. Histórico de alterações e observações com autor e data, paginação de histórico.
- **Permissões:** apenas Superadministrador/Administrador; Editor continua limitado ao conteúdo e não pode acessar projetos, entregas, ações nem downloads via URL. O histórico não é uma assinatura nem um sistema de auditoria externo. O portal do cliente, notificações, aprovação externa e cobrança não fazem parte deste bloco.

### Arquivos privados e implantação

- O PHP deve ter `fileinfo`, `mbstring`, `pdo_mysql` e uploads habilitados. No `php.ini` do XAMPP, ajuste `upload_max_filesize = 10M` e `post_max_size = 12M` (ou maior) e reinicie o Apache. Verifique os limites equivalentes da hospedagem.
- O PHP cria `storage/deliveries` no primeiro upload. Conceda permissão de escrita ao usuário do PHP apenas onde necessário. Os nomes físicos são aleatórios com extensão `.bin`; o download exige sessão administrativa e verifica tamanho e SHA-256. Falhas transacionais tentam remover arquivos recém-enviados. Nunca publique essa pasta nem renomeie manualmente os arquivos.
- A proteção existente de `storage/.htaccess` e a regra no Apache bloqueiam acesso direto. Preferencialmente configure DocumentRoot como `public/`. Se usar outro servidor (por exemplo, Nginx), configure bloqueio explícito de `storage/`, `app/`, `config/`, `scripts/`, `database/` ou use apenas `public/` como raiz web. Valide acesso direto negado antes de utilizar dados reais. Não há antivírus, extração de arquivos compactados nem retenção automática; revise arquivos antes de abrir e faça backups do banco e de `storage/deliveries` em conjunto.
- A atualização incremental não inclui essa pasta nem altera entregas já existentes.

### Homologação do Bloco 14

1. Abra um contrato vigente, crie projeto com o modelo inicial e confirme que o mesmo contrato não gera outro.
2. Edite as etapas, crie tarefa, registre responsável, prazo e checklist. Confira o progresso e o filtro de atrasados.
3. Envie um TXT/PDF/ZIP de exemplo; faça download. Tente enviar extensão não permitida. Solicite ajustes com comentário, envie v2, confirme que v1 e v2 são acessíveis somente no painel autorizado.
4. Teste a aprovação interna, pausa, retomada, conclusão bloqueada enquanto pendente e efetiva após concluir tarefas e aprovar entregas. Confira o bloqueio de encerramento do contrato enquanto projeto aberto.
5. Acesse com perfil Editor e confirme bloqueio de URL e ações. Verifique layouts desktop/celular, limites de PHP, regras do servidor e permissões de armazenamento no ambiente real.

Validação isolada feita com PHP 8.4/MariaDB 11.8: base do Bloco 13, migração aditiva e repetível sem alteração dos registros anteriores; acesso/CSRF, vínculo único, CRUD de etapas e tarefas, revisões, progresso, upload, download, versões, aprovação, encerramento e proteção do contrato. O Chromium local não estava disponível para validar a interface renderizada; faça a homologação visual no XAMPP/hospedagem.

## Atualização do Bloco 12 (histórico — projeto existente)

1. Faça backup completo da base MySQL e da pasta, incluindo credenciais locais, imagens, uploads e ajustes próprios. Suspenda cadastros durante a troca.
2. Extraia `PrimeMarke-Atualizacao-Bloco-13.zip` e copie o conteúdo da pasta `newprimemarke` sobre a pasta existente. O pacote incremental contém apenas arquivos novos/alterados; não contém configurações locais, JSON ou imagens.
3. Inicie o MySQL e execute no PowerShell:

```powershell
cd C:\xampp\htdocs\newprimemarke
C:\xampp\php\php.exe scripts/upgrade-13.php
```

4. Após a confirmação, acesse http://localhost/newprimemarke/admin/login com o usuário e senha já existentes. Os menus **Clientes** e **Contratos** estarão disponíveis aos administradores e superadministradores.
5. O script cria `clients`, `client_leads`, `client_history`, `contracts` e `contract_history` e registra a versão 13 em `schema_migrations`. A operação é aditiva, repetível, e não preenche automaticamente novos cadastros com dados dos leads. Não recrie o banco, não execute `migrate.php` novamente nem importe o schema inicial. Se faltar um bloco anterior, execute os upgrades 09 a 13 na ordem.

### Fluxo de clientes e contratos

- **Central de Leads:** abra um lead convertido (ou com proposta aceita) e clique em Converter em cliente. Confira os dados, cadastre ou selecione um cliente ativo existente. Um lead tem somente um vínculo; o mesmo cliente pode reunir vários leads. O histórico do lead recebe a referência do cliente.
- **Clientes:** cadastro manual, edição, consulta por nome/empresa/contato/documento/código, paginação, situação ativa/inativa e histórico. O CPF/CNPJ é opcional e a validação confere apenas o formato/quantidade de dígitos. Clientes com e-mail, telefone ou documento iguais são bloqueados para evitar duplicidade; confira cuidadosamente os possíveis cadastros antes de vinculá-los. Não há mesclagem ou desvinculação automática. Não é possível inativar o cliente com contratos em rascunho ou ativos (incluindo vencidos). A inativação preserva todas as relações.
- **Contratos:** abra a proposta aceita, vincule o cliente ativo e clique em Gerar contrato; ou escolha uma proposta aceita sem contrato em Contratos → Novo contrato. A proposta é única por contrato; uma proposta já vinculada não pode originar um segundo contrato, mesmo se o primeiro estiver cancelado. Uma nova negociação/renovação deve ter nova proposta aceita. O valor, itens, condições comerciais, dados do prestador e destinatário originais da proposta, e dados cadastrais do cliente no momento da geração ficam preservados no JSON do contrato.
- **Minuta:** título, início, término opcional, condições complementares. Somente rascunhos permitem editar estes dados. Os valores da proposta não são editáveis; as condições adicionais não devem contradizer o aceite. Confirme os dados das partes e formalize externamente. O PDF A4 é um registro interno sem assinatura; suporta acentos portugueses (FPDF/Windows-1252). Somente usuários autorizados podem baixá-lo.
- **Acompanhamento:** após formalizar externamente, confirme a ativação interna. Contratos com início futuro aparecem A iniciar; ativos com término anterior à data local aparecem Vencidos. O filtro de 30 dias considera contratos ativos com término entre hoje e os próximos 30 dias. Concluir ou cancelar mantém o registro; cancelamento exige motivo. Não há assinatura eletrônica, portal, renovação automática, pagamentos nem notificações automáticas neste bloco.
- **Segurança:** permissões no servidor, CSRF, transações, consultas preparadas, controle de revisão e histórico com autor/data. Os registros comerciais são privados, sem URL pública de contrato. Proteja backups e o acesso administrativo; utilize HTTPS em produção.

### Homologação do Bloco 13

1. Abra uma proposta aceita já existente e confirme a presença da ação Converter em cliente.
2. Confira dados importados, salve um novo cliente, depois vincule outro lead convertido ao mesmo cadastro. Tente cadastrar o mesmo e-mail/telefone/documento.
3. Gere uma minuta, confira os serviços, valores, condições e PDF. Tente repetir a geração; deve ser bloqueada. Atualize o cliente e confira que o contrato mantém seus dados de origem.
4. Teste início futuro, término inválido, filtro dos próximos 30 dias, ativação, conclusão e cancelamento com motivo. Confira a proteção contra alteração do contrato ativo e a inativação de cliente com contrato em aberto.
5. Teste com Editor: os novos menus, ações e downloads devem estar bloqueados. Revise o visual em celular e desktop no seu XAMPP/hospedagem antes de publicar.

Validação isolada: PHP 8.4 e MariaDB 11.8, partindo do ZIP oficial do Bloco 12; comparados artigos, projetos, usuários, categorias, mídia, configurações, leads e propostas com seus históricos antes/depois. Verificados os fluxos HTTP de aceite, vínculo, duplicidade, permissões, CSRF, geração de PDF, revisões, situação, vencimento e reexecução da migração sem alteração de dados. A análise visual do PDF e a sintaxe PHP foram verificadas. O navegador Chromium local não estava funcional; a conferência visual responsiva final deve ser feita no ambiente do usuário.

## Atualização do Bloco 11 (histórico — projeto existente)

1. Faça backup integral do banco MySQL e da pasta do projeto, inclusive configurações locais e imagens de portfólio. Suspenda alterações durante a atualização.
2. Use o ZIP incremental, copiando o conteúdo de `newprimemarke` para sua pasta existente. O arquivo incremental não contém JSON, imagens de conteúdo ou arquivos de configuração.
3. Inicie o MySQL no XAMPP. No PowerShell:

```powershell
cd C:\xampp\htdocs\newprimemarke
C:\xampp\php\php.exe scripts/upgrade-12.php
```

4. Aguarde a mensagem de confirmação e abra `http://localhost/newprimemarke/admin/login`. No menu, clique em **Propostas**. A mesma conta e senha continuam válidas.
5. O upgrade cria as tabelas `proposals`, `proposal_items` e `proposal_history` e registra a versão 12 em `schema_migrations`. Não recrie o banco, não execute `migrate.php` novamente e não reimporte `schema.sql`. O módulo começa vazio; os leads existentes podem ser vinculados imediatamente. Reexecutar o upgrade não altera propostas existentes. Se estiver em versão anterior, execute os upgrades pendentes de 09 a 12 em ordem.

### Fluxo das propostas comerciais

- Na Central de Leads, abra uma solicitação e clique em **Nova proposta**, ou acesse **Propostas → Nova proposta** e selecione o lead. Cadastre um título, itens/serviços, quantidades, valores unitários, desconto (fixo ou percentual), validade, prazo de entrega, condições de pagamento e observações. Os cálculos são feitos em centavos no servidor e também exibidos durante a edição.
- Salve como rascunho, revise os dados e baixe o PDF. O documento é gerado em A4 com FPDF 1.84 (licença inclusa), sem biblioteca externa a instalar, suporta acentos portugueses e quebra automática de página. Caracteres fora da codificação Windows-1252 podem aparecer substituídos; não é um PDF assinado digitalmente. O nome da marca e contatos são gravados com os dados do cliente no rascunho, de forma que alterações posteriores no lead/configurações não modifiquem documentos já disponibilizados.
- Confirme **Disponibilizar e gerar link**. O sistema registra a atividade, muda o lead para Orçamento enviado (se não estiver encerrado) e apresenta o link privado para envio manual pelo WhatsApp ou e-mail. Somente uma proposta por lead pode aguardar resposta dentro da validade. Os termos não podem ser editados depois da disponibilização; para corrigir, cancele o orçamento e crie um novo.
- Configure a URL pública real na aba SEO do painel. Em localhost, use Testar link local; o cliente só poderá acessar de fora após a publicação. O link é mostrado apenas ao gerar ou renovar: o banco guarda somente o hash do token aleatório. Se perder o endereço, renove-o enquanto estiver aguardando resposta; o link anterior deixa de funcionar. Não compartilhe em espaços públicos.
- O destinatário acessa o documento sem conta, baixa o PDF, informa o nome e confirma o aceite ou a recusa, com comentário opcional. A resposta, data e histórico ficam no painel. Aceitar marca o lead como Convertido; recusar registra a negociação sem marcar automaticamente o lead como Perdido, permitindo nova proposta. O registro de resposta por link não é uma assinatura eletrônica certificada nem prova por si só a identidade de quem respondeu.
- Status: Rascunho, Aguardando resposta, Aceita, Recusada, Vencida e Cancelada. Vencimento é calculado pela validade na data local; respostas a propostas vencidas, canceladas ou já respondidas são bloqueadas. Cancelar mantém o documento e histórico para consulta; não equivale a revogar a visualização por um link já compartilhado.
- Superadministradores e Administradores podem gerenciar propostas; Editores não. Leads com propostas vinculadas não podem ser excluídos, para preservar o histórico. A listagem tem filtros, pesquisa, paginação e indicadores de quantidade e total por status. Valores aceitos não são receita recebida.
- Não há envio automático de proposta, assinatura digital, pagamento, contrato automático ou faturamento neste bloco. Proteja os links e registros pessoais, configure HTTPS, evite registrar a query string contendo o token nos logs de produção, e adote políticas de retenção de dados. As páginas privadas não usam tradução externa/analytics nem indexação; as demais áreas e traduções anteriores continuam preservadas.

## Atualização do Bloco 10 (histórico — projeto existente)

1. Faça backup do banco de dados e da pasta do site. Suspenda alterações durante a atualização.
2. Extraia o ZIP incremental e copie apenas o conteúdo da pasta `newprimemarke` para a pasta atual do projeto. Ele não contém credenciais, JSON de conteúdo ou imagens (inclui apenas o dicionário público atualizado).
3. Com MySQL e Apache iniciados, execute no PowerShell:

```powershell
cd C:\xampp\htdocs\newprimemarke
C:\xampp\php\php.exe scripts/upgrade-11.php
```

4. Entre no painel com seu usuário atual e selecione **Central de Leads**. A atualização cria somente as tabelas `leads` e `lead_history` e registra a versão 11 em `schema_migrations`. Reexecutá-la não apaga nem reimporta dados. Se estiver em um bloco anterior, execute os upgrades pendentes em sequência (09, 10, 11). Não execute a migração JSON novamente em um banco já migrado. O módulo começa vazio; e-mails antigos recebidos antes desta versão não são importados automaticamente.

### Central de Leads

- O formulário público cria uma solicitação com status Novo, origem Formulário do site e histórico inicial, antes de tentar enviar a notificação. O formulário continua disponível se o serviço de e-mail não estiver configurado ou falhar, desde que MySQL esteja funcionando.
- O destinatário privado da aba Configurações / Contatos recebe um aviso com o código da solicitação. O conteúdo do orçamento permanece no painel; o Reply-To usa o e-mail do visitante. O remetente e envio continuam dependentes de PM_CONTACT_FROM/config/mail.php e do transporte PHP mail(). A indicação "Aceito pelo serviço de e-mail" não comprova entrega na caixa de entrada. Não há reenvio automático. Pendente pode indicar que a execução foi interrompida depois de salvar o lead.
- Superadministradores e Administradores consultam, cadastram, editam, atribuem, acompanham e registram interações. Editores não têm acesso a dados de leads. Só Superadministradores podem excluir com confirmação explícita; a exclusão é definitiva, em cascata com o histórico, exceto quando há propostas vinculadas, hipótese em que é bloqueada.
- Status: Novo, Em atendimento, Aguardando retorno, Orçamento enviado, Convertido, Perdido. Prioridade e responsável opcionais/normal por padrão. Defina próximo retorno para rotinas comerciais. Convertido ou Perdido limpa a data de retorno; reabrir é possível, mas exige nova data se desejado.
- Histórico cronológico inverso com autor e data de cadastro, mudanças de status/prioridade/responsável/retorno, campos editados e interações internas. O histórico não é enviado ao visitante. Para correções de dados pessoais são registrados nomes dos campos, não cópias dos valores anteriores. Os links de WhatsApp, e-mail e telefone abrem o aplicativo; registre a conversa manualmente.
- Pesquisa por nome, e-mail, telefone, empresa, serviço ou código PM-00001; filtros por status, canal, prioridade, responsável e prazo de retorno; paginação. A lista e o dashboard mostram indicadores de acompanhamento. Datas e horários de exibição usam America/Fortaleza e o banco usa UTC.
- Cadastro manual: use a origem real e informe pelo menos um e-mail ou telefone. Para gerar link direto de WhatsApp, informe o número em formato internacional +DDI e DDD. O cadastro manual não dispara e-mail.
- Segurança: permissões no servidor, CSRF, validação de campos, saída escapada, transações, controle de versão da edição, histórico somente por operações autorizadas e sem acesso público. Honeypot, intervalo por sessão e deduplicação de solicitações idênticas em 10 minutos reduzem envios repetidos; não substituem proteção antispam de produção. Recomenda-se HTTPS, acesso administrativo restrito, proteção contra abuso e uma política de retenção de dados adequada. Não há integração automática de conversas ou disparo de mensagens. A gestão de propostas/PDF foi adicionada posteriormente no Bloco 12.

## Atualização do Bloco 09 (projeto existente)

1. Faça backup do banco MySQL e de toda a pasta atual, principalmente configurações locais e uploads. Suspenda alterações enquanto atualiza.
2. Use preferencialmente o ZIP de atualização. Copie o conteúdo da pasta `newprimemarke` para a pasta atual, substituindo os arquivos correspondentes. O ZIP incremental não contém arquivos de configuração, JSON ou imagens.
3. Inicie Apache e MySQL. No PowerShell:

```powershell
cd C:\xampp\htdocs\newprimemarke
C:\xampp\php\php.exe scripts/upgrade-10.php
```

4. Entre com o mesmo usuário e senha em http://localhost/newprimemarke/admin/login. No menu **Configurações**, selecione uma das cinco abas. A permissão é exclusiva do Superadministrador.
5. Não execute migrate.php novamente, não recrie o banco e não exclua `schema_migrations`. Repetir a atualização não sobrescreve configurações existentes. A nova tabela `site_settings` armazena chaves e valores; a versão 10 é registrada em `schema_migrations`. A imagem Sobre é cadastrada na biblioteca, se ainda não houver registro. A migração inicial e o upgrade 09 precisam estar concluídos. Se faltar a versão 10, o site pede a atualização antes de carregar.

## Configurações

- **Identidade visual:** nome, logomarca e favicon. Escolha imagem na biblioteca, faça upload JPG/PNG/WebP (até 3 MB por arquivo) ou informe URL HTTPS/HTTP. Sem logo, mantém o ícone e nome. A biblioteca impede a exclusão de registros de imagens em uso. Ao remover uma referência ou registro, o arquivo físico continua preservado. Configure `upload_max_filesize` e `post_max_size` do PHP para os uploads.
- **Contatos:** telefone, WhatsApp com DDI/DDD, mensagem inicial, e-mail público, localização, horário e destinatário privado do formulário. Confira os valores de exemplo antigos (e-mail/site e São Paulo); nada foi verificado externamente. Preencha informações reais. WhatsApp/redes não configurados não geram links fictícios. Formulário usa o destinatário da aba ou PM_CONTACT_TO/config/mail.php; PM_CONTACT_FROM e o transporte PHP mail() permanecem no servidor. O envio real depende da hospedagem. Não use credenciais SMTP no painel.
- **Redes sociais:** Instagram, Facebook, LinkedIn, YouTube, TikTok e GitHub. Aparecem no rodapé quando preenchidas.
- **Textos:** apresentação, frases animadas PT/EN, Sobre, diferenciais, imagem institucional, seis serviços, introduções de portfólio e blog, chamadas para ação, contato e rodapé. FAQ, depoimentos e elementos não listados permanecem como antes. O mecanismo de idioma existente continua ativo; a tradução integral depende do serviço de tradução já utilizado. Configure as frases animadas nos dois idiomas.
- **SEO:** títulos e descrições da Home e Blog, Open Graph, imagem padrão de compartilhamento, URL pública e indexação (robots). Informe a URL pública real, inclusive subpasta quando aplicável; sem ela, URLs canônicas e imagens compartilháveis locais são omitidas. Artigos usam título, resumo e capa próprios. A opção noindex é uma instrução aos buscadores, não um controle de acesso. A prévia de pesquisa é ilustrativa, sem garantia de ranking ou indexação.
- As alterações são gravadas por aba, com validação e proteção CSRF. O conteúdo é exibido como texto, não como HTML executável.

Se esta for uma instalação nova, siga a seção abaixo. Para Bloco 08/08.1, execute os upgrades 09, 10, 11, 12, 13, 14, 15, 16, 17, 17.1 e 18.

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

6. Execute as atualizações complementares em sequência:

```powershell
C:\xampp\php\php.exe scripts/upgrade-09.php
C:\xampp\php\php.exe scripts/upgrade-10.php
C:\xampp\php\php.exe scripts/upgrade-11.php
C:\xampp\php\php.exe scripts/upgrade-12.php
C:\xampp\php\php.exe scripts/upgrade-13.php
C:\xampp\php\php.exe scripts/upgrade-14.php
C:\xampp\php\php.exe scripts/upgrade-15.php
C:\xampp\php\php.exe scripts/upgrade-16.php
C:\xampp\php\php.exe scripts/upgrade-17.php
C:\xampp\php\php.exe scripts/upgrade-17.1.php
C:\xampp\php\php.exe scripts/upgrade-18.php
```

7. Acesse http://localhost/newprimemarke/admin/login. Utilize o e-mail informado e a **senha administrativa anterior**. A sessão antiga, que não tinha identificação de usuário, não é reutilizada.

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
| categories | Categorias separadas por módulo (article/project), identificador, nome e ordem |
| media | Referências únicas de imagens, título, texto alternativo, origem e metadados |
| site_settings | Configurações gerais do site |
| leads | Solicitações de orçamento e acompanhamento comercial |
| lead_history | Linha do tempo e interações dos leads |
| schema_migrations | Controle das atualizações, evitando reimportações |

Os IDs de artigos/projetos do JSON são preservados como strings. O campo tecnologias utiliza JSON **dentro do MySQL**, não um arquivo. Os timestamps ISO dos artigos foram mantidos para preservar integralmente os dados e a ordenação. O campo `sort_order` corresponde ao antigo `order`. Os conteúdos mantêm o campo categoria (slug) e o caminho de imagem anteriores; os novos módulos gerenciam essas referências com validação transacional na aplicação. A contagem de uso inclui publicações e rascunhos. A marca de migração evita a reimportação acidental de registros excluídos ou alterados depois da migração. O cache opcional da tradução continua em arquivo JSON, sem relação com conteúdo ou usuários.

## 3. Administração de usuários

Entre no painel com o Superadministrador e abra **Usuários > Novo usuário**. Preencha nome, e-mail, senha (mínimo de 8 caracteres, máximo de 72 bytes), confirmação, perfil e situação ativa. Use a edição para ajustar o perfil, desativar/reativar ou redefinir a senha de outro usuário. Cada alteração invalida sessões anteriores. Não há exclusão física de usuários; desative o acesso quando necessário.

| Permissão | Superadministrador | Administrador | Editor |
| --- | --- | --- | --- |
| Consultar artigos e projetos | Sim | Sim | Sim |
| Criar e editar rascunhos de artigos e projetos | Sim | Sim | Sim |
| Editar conteúdo publicado | Sim | Sim | Não |
| Publicar, despublicar e destacar | Sim | Sim | Não |
| Excluir artigos e projetos | Sim | Sim | Não |
| Gerenciar categorias | Sim | Sim | Não |
| Consultar, cadastrar e reutilizar mídias | Sim | Sim | Sim |
| Editar metadados e remover mídias | Sim | Sim | Não |
| Gerenciar leads | Sim | Sim | Não |
| Excluir leads e histórico | Sim | Não | Não |
| Gerenciar outros usuários | Sim | Não | Não |
| Alterar próprio nome, e-mail e senha | Sim | Sim | Sim |

Editores consultam a listagem geral, mas não podem alterar conteúdo já publicado; seus novos cadastros são rascunhos. As permissões são validadas no servidor, além da interface. O usuário autenticado não pode mudar o próprio perfil de acesso nem desativar a própria conta, e deve existir ao menos um Superadministrador ativo. Todos podem acessar Meu perfil com a senha atual, antes de alterar nome, e-mail ou senha.

## 4. Categorias e Biblioteca de Mídia

### Categorias

- Abra **Categorias** e selecione Blog ou Portfólio.
- Cadastre nome, identificador (slug) opcional e ordem de exibição. O identificador é gerado a partir do nome quando estiver em branco; depois do cadastro, permanece fixo para manter os vínculos.
- Renomeie ou reorganize categorias; elas aparecem automaticamente tanto nos filtros públicos quanto nos formulários administrativos. As categorias do Blog e do Portfólio são independentes.
- O nome e o slug não podem se repetir no mesmo módulo. O slug `all` é reservado ao filtro Todos.
- Categorias vinculadas a qualquer conteúdo não podem ser excluídas. Reclassifique os registros antes de excluir.

### Biblioteca de mídia

- Abra **Biblioteca de mídia > Adicionar imagem**. Informe título, texto alternativo opcional e envie uma imagem JPG, PNG ou WebP (3 MB, até 10.000 px por lado) ou uma URL HTTP/HTTPS.
- Pesquise por título, texto alternativo ou caminho; filtre por origem local/externa. A galeria mostra miniaturas, dimensões/tamanho quando disponíveis, quantidade de artigos e projetos vinculados, paginação e ação de copiar link.
- Uploads novos ficam em `public/assets/img/media`, com nomes aleatórios e validação de tipo e tamanho. URLs externas continuam no servidor de origem: não são copiadas nem verificadas por download no backend e podem deixar de funcionar se o provedor removê-las.
- Ao cadastrar ou editar um artigo/projeto, escolha uma imagem da biblioteca com pesquisa e prévia, envie um novo arquivo ou informe uma URL. Uploads feitos no formulário também entram na biblioteca quando o conteúdo é salvo. Se houver mais de uma opção, novo arquivo tem prioridade sobre URL, e URL sobre seleção.
- Referências a uma mesma URL ou caminho são reutilizadas sem duplicar o registro. Novos arquivos enviados recebem caminhos separados (não há deduplicação por conteúdo binário). Editar título e descrição não substitui a imagem; para trocar o arquivo, adicione outra imagem e selecione-a.
- O texto alternativo da mídia é usado nas capas públicas do Blog e do Portfólio (se vazio, o título do conteúdo é usado). Somente administradores podem editar metadados de mídias existentes.
- A exclusão de mídia somente remove o cadastro da biblioteca quando não estiver vinculada a nenhum artigo/projeto. O arquivo físico é preservado para evitar perda de dados ou links externos. Faça limpeza física separadamente após backup e auditoria de referências. Não utilize a biblioteca para imagens privadas/sigilosas: os uploads são públicos, inclusive quando associados a rascunhos.
- Imagens decorativas fixas do template que não estiverem referenciadas por artigos/projetos ou na pasta de uploads não são indexadas; essas imagens continuam sendo geridas no código.

## 5. Conteúdo público e painel

- Visão geral, busca, filtros, paginação e CRUD de artigos e portfólio preservados.
- Sete artigos e seis projetos do pacote anterior são disponibilizados como fonte de migração. As páginas públicas mantêm os slugs e as URLs. Se você alimentou o projeto localmente, migre seus próprios JSON em vez dos dados do pacote.
- Artigos: rascunhos/visibilidade, destaque único, título, autor, categoria, data, resumo, conteúdo e imagem. Formatação simples com ##, ###, - e >; HTML é renderizado como texto seguro.
- A data de publicação é informativa. Apenas publicados aparecem no site. Artigos relacionados, sumário e tempo de leitura continuam funcionando.
- Portfólio: título, descrição, tipo, tecnologias, link, ordem e status. Imagens JPG/PNG/WebP de até 3 MB ou URL externa, com validação de tipo e tamanho. Imagens antigas não são apagadas automaticamente. As imagens selecionadas ou enviadas ficam cadastradas na biblioteca.
- O visual, responsividade e a tradução da versão anterior foram mantidos. O painel continua em português.

## 6. Segurança, backups e produção

- Senhas novas têm mínimo de 8 caracteres (até 72 bytes). Prefira senhas longas, únicas e difíceis de adivinhar, principalmente para contas administrativas.
- O acesso utiliza hash de senha, sessão identificada por usuário, versão de sessão, tokens CSRF em operações POST, consultas preparadas e permissões validadas no backend. Falhas de banco mostram aviso sem expor credenciais.
- O limite de tentativas de login é por sessão; antes de produção, configure limitação adicional por IP/conta no servidor, HTTPS, cookies seguros e desabilite a exibição de erros do PHP. Não é uma auditoria de segurança completa.
- Use usuário MySQL exclusivo, com permissões limitadas ao banco. A instalação precisa criar tabelas e inserir registros; após instalar, a aplicação só precisa consultar, inserir, atualizar e excluir registros do próprio banco.
- Os diretórios `app`, `config`, `database`, `scripts` e `storage` são protegidos em Apache (habilite AllowOverride). Preferencialmente, o DocumentRoot deve apontar para `public`. Os scripts de migração e recuperação são exclusivamente CLI.
- Faça backup regular do banco **e** de `public/assets/img`. Depois de conferir a migração, guarde os JSON de origem fora do webroot e do repositório (especialmente admin.json). Não os utilize como fonte de atualização de conteúdo.
- Em novas versões, não reimporte os JSON; preserve o banco e os uploads. Não sobrescreva arquivos de configuração local.
- Caso qualquer problema ocorra, restaure o backup da versão anterior em uma pasta separada e não misture alterações feitas no MySQL com os dados JSON antigos.

## 7. Idioma completo (PT-BR / EN)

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

## 8. Homologação

- Confira os totais na dashboard e os artigos/projetos originais no site.
- Cadastre uma categoria de Blog e outra de Portfólio. Verifique os filtros públicos, a ordem e a renomeação.
- Adicione uma imagem, reutilize-a em um artigo e um projeto e confira a contagem de vínculos e o texto alternativo.
- Tente remover categoria e mídia vinculadas; ambas devem ser bloqueadas. Remova as referências e confirme a exclusão do registro.
- Confira que Editor pode adicionar e reutilizar mídia, mas não excluir ou editar metadados existentes nem gerenciar categorias.
- Verifique os registros nas tabelas do phpMyAdmin e a conta inicial.
- Crie dois usuários de teste (Administrador e Editor); confira menu e permissões.
- Como Editor, crie e edite um rascunho; como Administrador, publique-o e confirme no site.
- Desative o usuário e verifique se ele perde acesso inclusive em uma sessão já aberta.
- Teste o próprio perfil, senha, logout, upload, filtros e idioma em desktop e celular.
- Revise os textos de exemplo antes de publicá-los em produção.

Validação automática realizada em banco isolado: igualdade de todos os campos dos 7 artigos, 6 projetos e hash original; reexecução sem alteração; rollback diante de erro de duplicidade; autenticação com e-mail e senha; CRUD e permissões dos três perfis, CSRF, sessões revogadas, alteração de perfil, upload e páginas públicas.

Teste Chromium: cadastro, login e interface por perfil nas larguras 320, 390, 768 e 1366 px, sem rolagem horizontal da página nas novas telas (estilos locais; CDNs bloqueadas no teste). A aparência com Bootstrap/Font Awesome via CDN e a configuração do Apache no XAMPP devem ser conferidas no ambiente final.

Validação do Bloco 08.1: redefinição CLI de uma única conta Superadministrador ativa e por e-mail, bloqueio de seleção ambígua, rejeição de 7 caracteres, aceitação de 8 caracteres em cadastro/perfil/recuperação, login após alteração e validação das telas. Testado em banco MariaDB isolado.

Validação do Bloco 09 em MariaDB isolado: preservação integral dos dados anteriores (comparação dos registros), 10 categorias e 8 imagens importadas com os dados de exemplo, reexecução idempotente, cadastros/renomeação e filtros públicos, bloqueio de exclusão em uso, permissões dos perfis, upload válido e inválido, compartilhamento, texto alternativo, referências externas sem duplicação e rollback de uploads ao falhar o conteúdo.

Teste Chromium (funcional): cadastro de categoria, upload com prévia, seleção de mídia no formulário e salvamento de artigo, sem rolagem horizontal da página nas novas telas verificadas em 320, 390, 768 e 1366 px, utilizando estilos locais (CDNs externas bloqueadas no teste). Confira o visual completo com Bootstrap/Tailwind/Font Awesome carregados no seu XAMPP/hospedagem. Para uploads de até 3 MB, o PHP precisa permitir upload_max_filesize de pelo menos 3M e post_max_size maior (por exemplo, 8M), além da pasta de upload gravável.

## Validação do Bloco 11

Testado em PHP 8.4 e MariaDB isolado: migração preservando registros, repetição sem alteração, persistência antes do e-mail (transporte simulado), falhas e ausência de configuração, deduplicação, honeypot, CSRF, RBAC, filtros, paginação, histórico, concorrência na edição, exclusão confirmada e campos escapados. Teste Chromium com CSS local em 320, 390, 768 e 1366 px: listagem, cadastro, detalhe, interação e atualização de status. CDNs externas não foram carregadas no teste isolado. Valide o envio real e a apresentação final no XAMPP/servidor.

## Validação do Bloco 12

Testado em PHP 8.4/MariaDB 11.8 isolados, partindo do pacote oficial do Bloco 11. Comparação de registros antes/depois da migração e da reexecução; permissões dos três perfis; proteção CSRF; cálculos em centavos; validação de dados e edição desatualizada; PDF A4 com acentuação e até seis páginas no teste; geração/renovação do link; aceite, recusa, vencimento e cancelamento; preservação da versão comercial e histórico; bloqueio da exclusão do lead vinculado. A sintaxe PHP e JavaScript foi verificada. Não foi possível executar o teste Chromium nesta sessão porque o navegador local não estava disponível; faça a conferência visual no XAMPP antes da publicação.

### Roteiro de homologação no seu XAMPP

1. Execute `C:\xampp\php\php.exe scripts/test-proposals.php` para conferir cálculo, validação e PDF sem alterar o banco.
2. Abra um lead existente e crie uma proposta teste com 2 unidades de R$ 1.250,50, mais 1 unidade de R$ 499,99 e desconto de 10,50%. Esperado: subtotal R$ 3.000,99, desconto R$ 315,10 e total R$ 2.685,89. Visualize o PDF e confirme os dados/valores.
3. Salve e edite o rascunho, disponibilize e copie o link. Abra em janela anônima, baixe o PDF e aceite. Confira status Aceita, histórico, resposta e lead Convertido.
4. Crie outra proposta para outro lead e recuse pelo link; confirme que o histórico recebeu a resposta e ainda é possível negociar. Teste renovar o link e cancelar uma proposta enviada; verifique o bloqueio de novas respostas.
5. Acesse com perfil Editor e confirme que o módulo não está disponível nem via URL. Teste as telas com o celular e desktop, incluindo vários itens e títulos longos. Confira o menu responsivo, a visualização privada, o download e os dados da marca. Valide em HTTPS no ambiente de homologação antes de compartilhar links reais.
