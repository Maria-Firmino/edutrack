# EduTrack

**Mais clareza para ensinar.** Uma plataforma web para professores organizarem turmas, estudantes, avaliações e notas, com uma visão do desempenho acadêmico calculada a partir do MySQL.

Projeto individual de portfólio. O objetivo é demonstrar desenvolvimento web com HTML, CSS, JavaScript, jQuery, Ajax, Bootstrap, PHP e MySQL, em uma arquitetura pequena e estudável. Todos os dados de demonstração são fictícios.

![Dashboard do EduTrack em execução com Apache, PHP e MySQL](docs/screenshots/dashboard.png)

## O problema e a proposta

Informações distribuídas em planilhas dificultam o acompanhamento das turmas. O EduTrack reúne cadastros, avaliações e resultados na área privada do professor. A identidade visual parte de um protótipo fornecido para o projeto: roxo e lilás, superfícies creme, cartões pastel arredondados, títulos serifados e ilustrações educacionais próprias em SVG. A mesma composição visual abrange as páginas públicas, os formulários de acesso e todas as áreas do professor.

## Funcionalidades implementadas

- Página institucional, cadastro, login e logout.
- Sessões PHP com expiração por inatividade; páginas e API privadas.
- CRUD de turmas, estudantes e avaliações; pesquisa e filtros na interface.
- Matrícula de um estudante em várias turmas do mesmo professor.
- Consulta de estudantes e avaliações vinculados às turmas.
- Lançamento, edição e remoção de notas de 0 a 10.
- Dashboard, média geral, médias por avaliação e distribuição de notas.
- Resultados filtrados por estudante, turma e avaliação; desempenho individual.
- Perfil e alteração de senha com confirmação da senha atual.
- Recuperação e redefinição de senha por token temporário de uso único.
- Caixa de saída **simulada, somente em desenvolvimento**; não envia e-mails reais.
- Atualização por Ajax, estados de carregamento, mensagens, listas vazias e confirmação de exclusão.
- Layout responsivo, navegação por teclado, rótulos de formulários, link de salto e regiões de feedback.
- Isolamento por professor na API e nos relacionamentos do MySQL.

As médias são aritméticas simples das **notas lançadas**, sem pesos. Notas ausentes não contam como zero. A distribuição classifica cada nota como aprovada (≥ 7) ou em revisão (< 7); não representa aprovação final de estudantes. O gráfico do painel mostra as oito avaliações mais recentes, e a tabela mostra cinco. Os gráficos possuem texto alternativo com os resultados.

## Tecnologias

HTML5, CSS3 (Grid, Flexbox e media queries), JavaScript, jQuery 3.7.1, Ajax, Bootstrap 5.3.8, PHP 8.4+, PDO, MySQL 8.4+, Apache 2.4, API REST JSON, Git e GitHub. Sem framework JavaScript, Composer ou etapa de build. jQuery e Bootstrap são distribuídos localmente em `public/assets/vendor`, com avisos de licença.

## Estrutura e arquitetura

```text
app/
  bootstrap.php         Configuração, sessão, PDO, validação e autorização
  auth.php              Cadastro, login, perfil e recuperação de senha
  academic.php          Operações acadêmicas e consultas de desempenho
  views/                Cabeçalho e formulário de acesso reutilizáveis
config/
  example.php           Configuração pública de exemplo
  apache.example.conf   Modelo de VirtualHost para Linux
database/
  schema.sql            Banco, tabelas, índices e chaves estrangeiras
  demo.sql              Alternativa SQL para dados fictícios
public/                 Única pasta que o servidor deve expor
  api/index.php         Entrada da API REST
  assets/               CSS, JavaScript, ícone SVG e dependências locais
  *.php                 Páginas públicas e painel privado
scripts/                Inicialização e apoio ao ambiente portátil
storage/                Arquivos privados locais, ignorados pelo Git
tests/                  Integração HTTP/MySQL e navegador Chrome
docs/                   API, validação e capturas reais
GUIA_DE_ESTUDO.md        Explicação progressiva do código
```

O navegador apresenta HTML e envia JSON por `$.ajax`. A entrada da API verifica método, CSRF e sessão, então encaminha a autenticação ou as operações acadêmicas. As consultas usam PDO e parâmetros. `academic.php` restringe cada leitura e escrita pelo identificador do professor autenticado. O MySQL também recusa relacionamentos entre professores distintos.

## Executar localmente

### Requisitos

- PHP 8.4 ou superior, com `pdo_mysql`, `openssl` e `mbstring`. A extensão `curl` é necessária para os testes CLI.
- MySQL 8.4 ou superior. MariaDB e SQLite não foram usados como substitutos.
- Apache 2.4 com módulo PHP compatível ou PHP-FPM. Para uma execução leve alternativa, pode-se usar o servidor embutido do PHP.
- Navegador moderno. Git é necessário para clonar.

Não é preciso instalar Node, npm, XAMPP, Docker, WSL ou máquina virtual. Antes de baixar ferramentas, confira `php -v`, `mysql --version`, `httpd -v` e as ferramentas já disponíveis.

### Banco e configuração

1. Clone o repositório e entre na pasta:

   ```sh
   git clone https://github.com/Maria-Firmino/edutrack.git
   cd edutrack
   ```

2. Em uma sessão MySQL com permissão administrativa, importe `database/schema.sql`:

   ```sql
   SOURCE /caminho/edutrack/database/schema.sql;
   CREATE USER 'edutrack'@'127.0.0.1' IDENTIFIED BY 'SUBSTITUA_POR_UMA_SENHA_LOCAL';
   GRANT SELECT, INSERT, UPDATE, DELETE ON edutrack.* TO 'edutrack'@'127.0.0.1';
   ```

   No cliente MySQL, `SOURCE` aceita caminhos com `/`. Use o caminho real da sua cópia. O usuário da aplicação não precisa de permissões para criar tabelas, usuários ou bancos.

3. Copie `config/example.php` para `config/local.php`. Configure host, porta, usuário, senha e `base_url`. Esse arquivo é ignorado pelo Git. Mantenha `environment` como `development` para a demonstração.

4. Em uma base vazia, crie os dados fictícios:

   ```sh
   php scripts/init.php --demo
   ```

   O script recusa execução fora de `development` e não altera um banco que já contenha professores. Como alternativa, importe `database/demo.sql` **somente em desenvolvimento e com as tabelas vazias**. Execute apenas uma das opções. O SQL é um conjunto explícito de dados fictícios e não detecta o ambiente; não o importe em produção.

5. Configure o servidor para expor **exclusivamente `public/`**. Nunca use a raiz do repositório como DocumentRoot. Configurações, sessões, testes, SQL e caixa de saída devem permanecer privados.

### Apache

Em Linux, adapte `config/apache.example.conf` ao seu caminho e ao socket PHP-FPM existente. Os módulos `proxy` e `proxy_fcgi` devem estar disponíveis para esse modelo. A configuração depende da distribuição e não é instalada pelo projeto.

No Windows, use um Apache portátil e PHP **Thread Safe x64** com `php8apache2_4.dll`. O arquivo `scripts/start-portable.ps1` mostra a configuração completa e cria um MySQL descartável com 64 MB de buffer, porta 3307, servidor HTTP na porta 8080 e escuta em loopback. Recebe diretórios já extraídos:

```powershell
.\scripts\start-portable.ps1 -PhpDirectory 'CAMINHO_PHP' -MySqlDirectory 'CAMINHO_MYSQL' -ApacheDirectory 'CAMINHO_APACHE24' -RuntimeDirectory "$env:TEMP\edutrack-runtime-novo"
```

O diretório de runtime deve ser novo e estar dentro do TEMP. O script não baixa programas, não instala serviços, não altera o PATH e recusa sobrescrever `config/local.php`. Ele gera credenciais locais aleatórias, não as imprime e mantém a credencial administrativa somente no runtime privado.

Se a política do Windows bloquear scripts, **não a altere para executar o projeto**. Use os comandos de inicialização descritos abaixo e a configuração do script como referência, ou utilize um ambiente já autorizado. Nesta sessão, os componentes foram iniciados por comandos diretos; o script PowerShell completo não pôde ser executado por causa dessa política.

Para inicializar manualmente uma instância portátil nova, crie `mysql.ini` em um diretório temporário exclusivo, usando caminhos absolutos:

```ini
[mysqld]
basedir=CAMINHO_MYSQL
datadir=CAMINHO_TEMP/data
bind-address=127.0.0.1
port=3307
mysqlx=0
innodb_buffer_pool_size=64M
max_connections=15
performance_schema=OFF
```

Execute o binário diretamente, sem registrar serviço:

```powershell
& 'CAMINHO_MYSQL/bin/mysqld.exe' '--defaults-file=CAMINHO_TEMP/mysql.ini' --initialize-insecure
& 'CAMINHO_MYSQL/bin/mysqld.exe' '--defaults-file=CAMINHO_TEMP/mysql.ini' --console
```

`--initialize-insecure` é destinado apenas à instância temporária vazia e local; configure a senha imediatamente. Em outro terminal, use o PHP portátil com `pdo_mysql` habilitado:

```powershell
& 'CAMINHO_PHP/php.exe' -c 'CAMINHO_PHP/php.ini' scripts/configure-dev.php --temporary 3307 'CAMINHO_TEMP' 8080
& 'CAMINHO_PHP/php.exe' -c 'CAMINHO_PHP/php.ini' scripts/init.php --demo
```

O configurador importa o schema, cria um usuário limitado e define uma senha aleatória para root. Recusa um banco `edutrack` já existente. No `php.ini`, defina `extension_dir`, `extension=pdo_mysql`, `extension=openssl`, `extension=mbstring`, `date.timezone=America/Sao_Paulo`, `display_errors=Off` e `session.save_path` apontando para uma pasta privada existente. Para Apache, use o bloco de configuração em `start-portable.ps1`, adapte os caminhos e valide com `httpd -f CAMINHO_HTTPD_CONF -t` antes de executar `httpd -f CAMINHO_HTTPD_CONF`.

### Alternativa leve com o servidor PHP

Com o mesmo MySQL configurado, execute da raiz:

```sh
php -S 127.0.0.1:8080 -t public scripts/router.php
```

Abra `http://127.0.0.1:8080`. Esse servidor é uma alternativa de desenvolvimento; a validação registrada neste projeto utilizou Apache real. A URL local só existe enquanto o servidor estiver ativo. Não há demonstração online hospedada.

### Conta de demonstração

| Campo | Valor fictício |
| --- | --- |
| E-mail | `professor@edutrack.test` |
| Senha | `EduTrack!2026` |
| Segundo professor para isolamento | `outro@edutrack.test`, mesma senha fictícia |

Cada conta recebe 4 turmas, 84 estudantes, 12 avaliações e 220 notas. A média inicial do primeiro professor é 7,96. Novas contas começam vazias. A criação da demonstração é uma ação explícita, exclusiva do desenvolvimento.

## Autenticação e segurança

Senhas usam `password_hash` e `password_verify`. O login regenera o ID da sessão e o CSRF. Cookies são HttpOnly e SameSite=Lax; recebem Secure em HTTPS. A sessão expira após 30 minutos de inatividade, configuráveis. Logout encerra a sessão. Alterar o perfil incrementa a versão da sessão e encerra os outros acessos; redefinir senha invalida todos os acessos anteriores.

A API exige autenticação e valida a titularidade em cada registro. Escritas exigem o cabeçalho `X-CSRF-Token`, incluindo login e cadastro. PDO usa consultas parametrizadas e prepares nativos. Saídas HTML e textos interpolados no JavaScript são escapados, inclusive aspas em atributos. Uma CSP restringe scripts, recursos e conexões à própria origem. Os formulários validam no navegador e no PHP. Tentativas de login, cadastro e recuperação são limitadas por IP e conta em uma janela de 15 minutos.

As chaves estrangeiras compostas vinculam avaliações às turmas do mesmo professor, matrículas aos estudantes do mesmo professor e notas a avaliações e matrículas compatíveis. Excluir uma turma, estudante ou avaliação remove os vínculos e notas correspondentes. Remover uma matrícula remove suas notas; a interface pede confirmação.

### Recuperação de senha: envio simulado

`forgot.php` gera um token aleatório de 32 bytes; apenas o SHA-256 é armazenado no banco. O prazo é de 30 minutos em UTC. Uma nova solicitação invalida tokens anteriores. O uso válido troca a senha e exclui todos os tokens da conta em uma transação com bloqueio de linha. A resposta da API é a mesma para e-mail existente ou ausente e não inclui o token.

Em `development` com `mail_transport=local`, a mensagem é gravada em um arquivo de nome aleatório em `storage/mail/`, fora da pasta pública. O operador local lê esse arquivo para abrir o link. Não existe endpoint de listagem da caixa. Não publique, fotografe nem versione esses arquivos. Na máquina local, a pasta deve ser acessível apenas pelo usuário/servidor responsável; no Windows, configure ACLs se houver outros usuários.

Para SMTP futuro, substitua o bloco de transporte em `app/auth.php` por uma biblioteca mantida, como PHPMailer, com TLS, credenciais por ambiente, remetente verificado e tratamento/monitoramento de falhas. Desative o transporte local em produção. O projeto **não implementa SMTP**; fora do desenvolvimento o transporte atual não entrega mensagens. Não habilite o fluxo real antes de concluir essa integração.

## API REST e testes

Consulte [a documentação da API](docs/API.md), [o registro de validação](docs/VALIDACAO.md) e [o guia de estudo](GUIA_DE_ESTUDO.md).

Com a demonstração descartável e o servidor ativo:

```sh
php -d extension=curl tests/integration.php --disposable http://127.0.0.1:8080
```

Se `curl` já estiver carregado no PHP CLI, omita `-d extension=curl`. Os testes criam professores temporários e removem seus registros, cookies e mensagens no final. Também limpam a tabela de limites de autenticação. **Não execute contra dados de uso real.** O banco deve conter a demonstração inicial, pois as contagens são verificadas.

Os testes de navegador usam o Chrome já instalado e o protocolo de depuração local, sem npm ou driver adicional. Inicie um Chrome headless com perfil **novo e exclusivo no TEMP**, sem alterar seu perfil pessoal:

```powershell
& 'CAMINHO_CHROME/chrome.exe' --headless=new --disable-gpu --no-first-run --no-default-browser-check --remote-debugging-address=127.0.0.1 --remote-debugging-port=9222 '--user-data-dir=CAMINHO_TEMP/perfil-chrome' about:blank
```

Em outro terminal:

```sh
php -d extension=curl tests/browser.php
```

O teste acessa o servidor em 8080, usa a conta fictícia, limpa cookies do perfil de teste, cria/edita/remove uma turma e grava capturas em `docs/screenshots/`. Execute somente no ambiente descartável. Em caso de interrupção, confira as turmas de teste antes de repetir.

Resultados observados: **56 verificações de integração e 26 de navegador aprovadas**, com PHP 8.4.28, Apache 2.4.71, MySQL 8.4.13.1 e Chrome. Há testes de isolamento na API e uma tentativa de vínculo cruzado diretamente no MySQL. A inspeção de acessibilidade foi básica; não equivale a uma auditoria WCAG.

## Capturas reais

Todas as imagens abaixo foram capturadas da aplicação em execução com dados fictícios. A arte institucional é construída em HTML/CSS; não substitui gráficos reais do painel.

| Institucional | Login |
| --- | --- |
| ![Institucional](docs/screenshots/institucional.png) | ![Login](docs/screenshots/login.png) |

| Estudantes | Turmas |
| --- | --- |
| ![Estudantes](docs/screenshots/estudantes.png) | ![Turmas](docs/screenshots/turmas.png) |

| Avaliações | Resultados |
| --- | --- |
| ![Avaliações](docs/screenshots/avaliacoes.png) | ![Resultados](docs/screenshots/resultados.png) |

| Perfil | Dashboard móvel |
| --- | --- |
| ![Perfil](docs/screenshots/perfil.png) | ![Dashboard móvel](docs/screenshots/dashboard-mobile.png) |

Mais capturas: [estudantes no celular](docs/screenshots/estudantes-mobile.png) e [institucional no celular](docs/screenshots/institucional-mobile.png).

Capturas complementares após o redesign: [cadastro](docs/screenshots/cadastro.png), [recuperação](docs/screenshots/recuperacao.png), [redefinição de senha](docs/screenshots/redefinicao.png), [lançamento de notas](docs/screenshots/notas.png) e [matrículas](docs/screenshots/matriculas.png).

O redesign foi validado novamente com **56 verificações de integração, 26 de navegador e 34 verificações adicionais aprovadas**, sem falhas nas execuções finais. O percurso adicional cobre páginas de acesso, notas, matrículas, responsividade em 768 e 390 px e preferência por movimento reduzido. Execute `php -d extension=curl tests/browser.php --redesign` após os testes existentes, com a demonstração e o Chrome local ativos. Consulte o registro específico em [docs/REDESIGN.md](docs/REDESIGN.md).

## Encerramento e reprodução

Servidores executados em primeiro plano podem ser encerrados com Ctrl+C. Para o ambiente criado pelo script, use `stop-portable.ps1` com os mesmos caminhos de runtime, Apache e MySQL, quando a política permitir. O script encerra somente os processos Apache cujo executável e configuração correspondem ao runtime; esse Apache portátil não é um serviço instalado. Para o MySQL, utiliza `mysqladmin --defaults-extra-file=CAMINHO_TEMP/mysql-admin.ini shutdown`. Aguarde os processos terminarem antes de remover arquivos. Se executar manualmente, mantenha os servidores em primeiro plano para poder usar Ctrl+C.

Se quiser descartar os dados, confira o caminho absoluto e o marcador do runtime, então remova **apenas o diretório temporário criado para esse ambiente**. Apague também a configuração local gerada e as mensagens de recuperação se não precisar mais delas. Não remova a pasta principal do projeto. Para preservar alterações de desenvolvimento, exporte o banco antes de descartar o runtime. O projeto não instala ferramentas, serviços ou rotinas automáticas no computador.

## Limitações e melhorias futuras

- Projeto de portfólio; não está certificado nem pronto para produção.
- SMTP, entrega de e-mail e verificação de propriedade do e-mail ainda não implementados.
- Sem paginação no servidor: as listas são adequadas à demonstração, mas precisam de paginação para grandes volumes.
- Sem pesos, frequência, boletins oficiais, exportação ou critérios de aprovação personalizáveis.
- A API não suporta compartilhamento entre professores, múltiplos perfis ou integrações externas.
- Limitação de tentativas é simples; precisa de limpeza periódica de buckets antigos e controles adicionais contra abuso em produção.
- Implantação real exige HTTPS, configuração de proxy confiável para cookies Secure, credenciais por ambiente, backups, permissões/ACLs, observabilidade, expurgo de sessões/tokens/mensagens, atualização de dependências e revisão de segurança e privacidade.
- Testes visuais foram realizados em Chrome, em 1440 px e 390 px. Não houve auditoria completa com leitor de tela, Safari, Firefox, SMTP ou hospedagem de produção. O modelo Apache Linux é uma referência não executada nesta sessão Windows.

Para entender e apresentar o projeto em entrevista, comece pelo [GUIA_DE_ESTUDO.md](GUIA_DE_ESTUDO.md), execute uma operação na interface e acompanhe a requisição pela aba Network do DevTools até a consulta PDO correspondente.
