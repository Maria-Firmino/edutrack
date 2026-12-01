# Registro de validação

Data: 30 de novembro de 2026. Ambiente Windows, com ferramentas portáteis exclusivas deste projeto no TEMP e serviços restritos a loopback. Os resultados abaixo correspondem a execuções reais, não a uma lista de testes planejados.

## Ambiente utilizado

| Componente | Versão / condição |
| --- | --- |
| PHP | 8.4.28, Thread Safe x64, distribuição oficial portátil |
| MySQL | 8.4.13.1 Community Server x64, ZIP oficial, banco temporário |
| Apache | 2.4.71 Win64, distribuição Apache Lounge, módulo PHP real |
| Chrome | Navegador já instalado; perfil descartável e modo headless |
| Git | 2.56.1.windows.1 já disponível |
| Frontend | jQuery 3.7.1 e Bootstrap 5.3.8 locais |

Não foram utilizados Docker, WSL, VM, SQLite, Node, npm, instalação global, privilégios administrativos ou serviços de inicialização automática. O acesso fora do sandbox foi autorizado quando necessário para rede, Git e execução local de processos; isso não envolveu elevação administrativa do Windows.

Downloads de PHP e Apache tiveram SHA-256 comparado aos valores publicados pelos distribuidores. O MySQL teve MD5 comparado ao valor oficial publicado, além do download HTTPS; não foi realizada verificação de assinatura GPG. MD5 verifica corrupção acidental e não fornece a mesma garantia de uma assinatura.

Fontes: [PHP para Windows](https://windows.php.net/download/), [MySQL Community](https://dev.mysql.com/downloads/mysql/8.4.html), [Apache Lounge](https://www.apachelounge.com/download/). Os links documentam a procedência; versões atuais desses sites podem mudar.

## Resultados aprovados

| Grupo | Resultado observado |
| --- | --- |
| Sintaxe PHP | Todos os arquivos PHP do projeto passaram em `php -l` |
| Configuração Apache | `Syntax OK`; servidor real respondeu HTTP 200 |
| Integração HTTP/MySQL | 56 verificações aprovadas, 0 reprovadas na execução final |
| Navegador Chrome | 26 verificações aprovadas, 0 reprovadas na execução final |
| SQL de demonstração | Importação real no MySQL; 6 contagens e verificação do hash aprovadas |
| Interface | 11 capturas reais, com telas de 1440 × 1000 e 390 × 844 |

### Integração

Executado `tests/integration.php --disposable http://127.0.0.1:8080`, usando PHP CLI com cURL e a aplicação em Apache/PHP/MySQL:

- Visitante bloqueado na API e redirecionado na página privada.
- CSRF incorreto e senha incorreta rejeitados; login da demonstração aprovado.
- Contagens do dashboard e média comparadas ao MySQL.
- Cadastro de dois professores temporários, duplicidade, validação e hash de senha.
- Criação, consulta, edição e exclusão de turmas, estudantes e avaliações.
- Notas válidas persistidas; nota fora de 0–10 rejeitada; remoção de nota em branco.
- Edição de estudante mantendo matrícula preservou as notas existentes.
- Perfil exigiu senha atual; edição e alteração de senha foram aprovadas.
- Recuperação retornou a mesma mensagem para conta existente e ausente.
- Token ficou restrito à caixa privada; expiração, uso válido e rejeição de reutilização foram verificados.
- Redefinição invalidou a sessão anterior; login com a nova senha funcionou.
- Logout invalidou o acesso; limite de tentativas retornou 429.

### Isolamento entre professores

Uma conta tentou ler, listar, editar e excluir turmas, estudantes e avaliações de outra conta. Também tentou consultar/modificar notas, filtrar resultados de turma alheia e criar matrícula em turma de outro titular. A API negou as operações ou retornou listas vazias, conforme o caso.

Uma tentativa direta de INSERT em `enrollments`, combinando professor B com turma e estudante de A, foi rejeitada por chave estrangeira do MySQL. Isso comprova a proteção daquele vínculo também no banco. Não equivale a uma auditoria de todos os estados possíveis de concorrência.

### Navegador e interface

Executado `tests/browser.php`, com o Chrome já instalado e depuração local. Foram verificados:

- Página institucional, links e preenchimento da conta de demonstração.
- Login pelo formulário Ajax e indicador real de 84 estudantes.
- Navegação pelas áreas de estudantes, turmas, avaliações, resultados e perfil.
- Ausência de transbordamento horizontal da página nas áreas inspecionadas.
- Pesquisa de estudantes por matrícula.
- Criação, edição e exclusão de turma usando os formulários e a confirmação visual.
- Nome com aspas e HTML permanecendo literal na lista e no formulário, sem criar uma imagem.
- Dashboard a 390 px, abertura do menu, estado `aria-expanded` e fechamento ao navegar.
- Rótulos nos controles da lista, logout e página institucional móvel.
- Ausência de exceções JavaScript e erros de recursos/CSP registrados no console durante o percurso.

As capturas foram inspecionadas e comparadas à composição do protótipo: navegação lateral, fundo claro, cartões, barras, gráfico circular e avaliações recentes. As médias e percentuais diferem do desenho porque são calculados das notas fictícias armazenadas.

### SQL de demonstração

Em uma instância descartável contendo exclusivamente as duas contas fictícias, a base foi esvaziada e `database/demo.sql` importado. Foram confirmados 2 professores, 8 turmas, 168 estudantes, 24 avaliações, 168 matrículas, 440 notas e a verificação da senha fictícia por `password_verify`. A inicialização PHP foi validada separadamente no início dos testes.

## Problemas encontrados e corrigidos

- O nome CSS `progress` colidia com o componente Bootstrap e cortava o selo de status. Foi substituído por `in-progress`.
- A transição de abertura do modal podia impedir um fechamento imediato após um salvamento rápido. Os modais passaram a abrir e fechar sem essa transição.
- Escape JavaScript foi reforçado para aspas em atributos; o teste de texto com HTML foi adicionado.
- O menu oculto em telas pequenas recebeu `visibility:hidden` para não deixar links fora da tela disponíveis ao foco; Escape fecha o menu aberto.
- O teste de navegador passou a aguardar a abertura efetiva do editor antes de preencher, evitando uma corrida do próprio teste com conteúdo antigo.
- A conexão CDP passou a usar descoberta com cURL e aceitar a resposta HTTP 101 independentemente do texto descritivo do status.

Essas falhas iniciais foram corrigidas antes da execução final aprovada. Não foram apresentadas como testes aprovados nas rodadas em que ocorreram.

## Limites da validação

- A política de execução bloqueou scripts PowerShell. Não foi alterada. Os comandos essenciais de inicialização foram executados diretamente; os scripts `.ps1` completos não tiveram execução ponta a ponta neste ambiente.
- Modelo Apache Linux/PHP-FPM não foi executado nesta sessão Windows.
- Não foram testados SMTP, entrega real de mensagens, HTTPS público, proxies ou hospedagem de produção.
- Navegador validado: Chrome. Não foram executados Safari e Firefox.
- Acessibilidade recebeu verificações básicas de semântica, rótulos, contraste de componentes principais e responsividade; não houve auditoria WCAG nem sessão completa com leitor de tela.
- Não houve teste de carga, pentest externo, auditoria completa de concorrência nem validação com dados reais.
- O teste de navegador cobre o CRUD de turma pela interface; os demais CRUDs e o ciclo completo de senha/notas foram exercitados principalmente pela API real.
- O servidor embutido do PHP é uma alternativa documentada; a execução validada usou Apache.

## Recursos temporários e entrega

Foram usados ZIPs e extrações portáteis de PHP, MySQL e Apache, banco e logs temporários, arquivos de sessão, cookies de teste e perfil Chrome descartável. Não foi baixado outro navegador. jQuery e Bootstrap são dependências essenciais preservadas no repositório.

O diretório temporário exclusivo ocupou aproximadamente **1,98 GiB** em uma medição anterior à limpeza, incluindo ZIPs, binários extraídos, dados MySQL e perfil Chrome. A pasta do projeto, sem `.git`, ocupou aproximadamente 1,4 MiB nessa medição; documentação final pode alterar esse tamanho.

Conclusão da entrega:

- Repositório público: [Maria-Firmino/edutrack](https://github.com/Maria-Firmino/edutrack).
- [Pull Request #1](https://github.com/Maria-Firmino/edutrack/pull/1) integrado à `main`, preservando os três commits reais da branch de implementação. A estrutura inicial está em commit próprio e este relatório recebe uma atualização de encerramento posterior.
- `main` local sincronizada com a versão publicada. A branch de implementação foi preservada como referência do trabalho.
- README renderizado no GitHub confirmado por HTTP 200, com 9 imagens embutidas. As 11 capturas foram verificadas individualmente por acesso público e tipo `image/png`; duas aparecem como links adicionais no README.
- Revisão dos arquivos e histórico: nenhuma configuração real, sessão, token de recuperação, banco local ou ferramenta portátil versionada. Apenas os hashes das contas fictícias fazem parte do SQL de demonstração.
- Encerrados os 12 processos auxiliares identificados: dois processos de uma instância MySQL, dois processos Apache e oito processos do Chrome com perfil exclusivo da tarefa. A conferência posterior não encontrou processos ligados ao ambiente. Os processos dos servidores descartáveis foram encerrados por identificação de executável/perfil, sem registrar serviços no Windows.
- Removido o diretório temporário exclusivo: ZIPs, ferramentas PHP/MySQL/Apache, banco, sessões, logs e perfil Chrome. Removidos também a configuração local gerada e os scripts/marcadores descartáveis da tarefa. Mensagens e cookies de teste foram removidos pelos testes.
- Preservados o código, os exemplos de configuração, SQL, testes, documentação, dependências locais essenciais, capturas e `.git`.
- Nenhuma instalação permanente, mudança de PATH, alteração de política de execução, configuração global do Git ou alteração de outro repositório. O projeto criou apenas seu próprio repositório remoto e configurou identidade/remoto no Git local.

A aplicação não foi hospedada online. O resultado publicado é um repositório reproduzível; o servidor local foi desligado e o banco de demonstração precisa ser recriado para uma nova execução.
