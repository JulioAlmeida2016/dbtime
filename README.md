# Banco de Horas

Primeira etapa do sistema de gestão de banco de horas, em Laravel 12, PHP 8.3+ e MySQL, adequada ao ambiente compartilhado HostGator. O cálculo está isolado em `app/Services/TimeBankCalculator.php` e usa minutos inteiros; cada sessão gera movimentos de crédito rastreáveis.

## Regras implementadas

- Todos os dias da semana recebem crédito de 100%: cada hora trabalhada gera duas horas no banco.
- A regra vale igualmente para dias úteis, sábados, domingos e feriados nacionais, estaduais ou municipais.
- Períodos que atravessam meia-noite são separados pela data local e recebem a regra de cada dia.
- Os minutos creditados equivalem a dias de folga dividindo por 480 (8 horas); a folga realizada deve gerar débito de 480 minutos por dia.
- Solicitações de compensação podem ser criadas, aprovadas/reprovadas, canceladas antes da realização e marcadas como realizadas; o cancelamento libera o saldo reservado sem débito, e o débito ocorre apenas na realização, com saldo suficiente.
- Há painel inicial com totais, solicitações pendentes, saldos extremos e créditos dos últimos seis meses.
- Gestores e administradores podem pesquisar jornadas por colaborador e intervalo da data de início; os resultados são paginados e mantêm o escopo de acesso da conta.
- A tela de compensações permite pesquisar por colaborador e intervalo da data planejada, com paginação e preservação do escopo de acesso.
- O colaborador acessa apenas seu próprio saldo, movimentações, períodos lançados e solicitações; pode lançar, corrigir e excluir os próprios registros. Correções e exclusões são auditadas, recalculam o saldo e não podem comprometer folgas já aprovadas.
- O colaborador também pode consultar e exportar um relatório próprio de jornadas e folgas realizadas, com filtro por período; o relatório nunca aceita dados de outro colaborador.
- As telas de usuários e colaboradores permitem pesquisa por texto e exibem os resultados paginados; a listagem de colaboradores continua respeitando o escopo da empresa do gestor.
- O gestor acessa somente colaboradores dos setores vinculados à sua organização (SEMEF ou Indra Minsait), incluindo jornadas, solicitações, indicadores e relatórios.
- O administrador cria usuários e associa cada gestor à organização responsável; o vínculo do colaborador ao setor e deste à organização determina o escopo de acesso.
- O administrador deve confirmar a associação de cada setor existente à organização correta; vínculos não são inferidos nem alterados automaticamente.
- Novos colaboradores exigem um setor previamente associado a uma empresa; o cadastro não aceita setores pendentes nem colaboradores sem setor.
- O administrador mantém acesso global; rotas e operações validam o perfil e o setor no backend.
- Usuários autenticados podem alterar o próprio nome e e-mail pelo menu do perfil; colaboradores também podem atualizar matrícula, cargo e data de admissão. O e-mail do cadastro do colaborador acompanha o e-mail de acesso. Perfil, empresa, setor e situação da conta permanecem restritos ao administrador. A troca de senha exige a senha atual; a nova senha tem mínimo de 12 caracteres, não pode repetir a anterior e é armazenada pelo cast `hashed`.
- Quem não consegue entrar pode solicitar um link de redefinição por e-mail; o token expira em 60 minutos. O administrador também pode definir uma nova senha para outro usuário pela tela de usuários.
- As observações opcionais dos lançamentos de jornada são exibidas no histórico do gestor e do colaborador; registros antigos sem observação continuam sem descrição.
- O registro exige início e fim. O resultado por segmento fica guardado no evento de auditoria; os feriados têm cadastro por município/UF.
- O saldo parte de zero. Saldos antigos da planilha não são importados.

As regras de adicional e banco precisam corresponder ao acordo individual, convenção ou acordo coletivo aplicável à empresa. O prazo e a modalidade do banco ainda devem ser configurados antes de produção.

## Requisitos e instalação

Instale PHP 8.3+ com PDO MySQL, Composer e MySQL. Para desenvolvimento com Laragon, o exemplo usa Mailpit em `127.0.0.1:1025` para receber e-mails localmente em `http://127.0.0.1:8025`. Em produção, configure `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME` e `MAIL_FROM_ADDRESS` com os dados SMTP do provedor. Depois copie `.env.example` para `.env` (no PowerShell: `Copy-Item .env.example .env`):

```sh
composer install
php artisan key:generate
```

Crie o banco `bdtime` e preencha `DB_*` no `.env`. Defina `INITIAL_ADMIN_EMAIL`, `INITIAL_ADMIN_PASSWORD` e opcionalmente `INITIAL_ADMIN_NAME` para provisionar o primeiro administrador, então execute:

```sh
php artisan migrate --seed
php artisan serve
```

O login é em `/login`. O password do usuário inicial é armazenado com hash pelo cast `hashed` do Laravel. Mantenha credenciais fora do repositório.

## Testes

```sh
composer test
```

Os testes unitários cobrem dias úteis, fins de semana, feriados, períodos com diferentes tipos de dias, virada de dia e período inválido. Os testes de funcionalidade cobrem o fluxo de alteração de senha, validações e restrição à conta autenticada.

## Publicação na HostGator compartilhada

A matriz da HostGator lista PHP 8.3/8.4 nos planos compartilhados; selecione PHP 8.3 ou superior compatível com Laravel 12. A tabela oficial de compatibilidade indica MySQL nos planos compartilhados e PostgreSQL apenas em VPS/dedicado, por isso este projeto usa MySQL. O guia oficial Laravel da HostGator recomenda não instalar o projeto dentro de `public_html` e descreve a instalação via SSH. Confira a disponibilidade do SSH no seu plano; em hospedagem compartilhada ele pode precisar ser habilitado pelo suporte.

1. No cPanel, crie o banco e usuário MySQL e conceda todas as permissões desse usuário ao banco. Use os nomes completos com o prefixo da conta cPanel no `.env`.
2. Instale a aplicação em `/home/CPANEL_USER/bdtime`, fora de `public_html`. Configure `.env` com `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://seu-dominio` e as credenciais MySQL.
3. Com SSH habilitado, instale dependências de produção (`composer install --no-dev --optimize-autoloader`), gere `APP_KEY`, execute migrações e seed do administrador inicial. Se não houver SSH, prepare `vendor` em ambiente compatível e envie os arquivos por SFTP; ainda será necessário um meio seguro de executar comandos Artisan para migrar o banco.
4. Copie os arquivos estáticos de `bdtime/public` para `public_html`, sem substituir o `index.php` e o `.htaccess` de `deploy/hostgator/public_html`. Envie esses dois arquivos modelo para `public_html`. O `index.php` encaminha as requisições para a aplicação que permanece fora da raiz pública. O Bootstrap 5.3.3 é servido localmente de `public/vendor/bootstrap`, sem depender de um CDN externo ou de permissões de CSP para `cdn.jsdelivr.net`.
5. Garanta escrita para o usuário PHP em `storage` e `bootstrap/cache`; ative HTTPS e valide login, formulários, sessão e exportação CSV após publicar.

O modelo de entrada e rewrite está em `deploy/hostgator/public_html`. Não coloque `.env`, `vendor`, `storage` nem o código completo da aplicação sob `public_html`. O Composer não está instalado no ambiente de desenvolvimento desta sessão, portanto não foi possível gerar o pacote `vendor` nem validar o deploy na conta real.

## Próximas etapas

Jornadas contratuais por colaborador, aprovação de correções de lançamentos, escopo de gestor por setor, relatórios PDF/XLSX, validade/expiração do banco e configuração de acordos ainda precisam ser implementados antes de uso em produção. O CSV já cobre saldos e programação de folgas. Esta versão inicial não substitui revisão jurídica das regras aplicáveis.
