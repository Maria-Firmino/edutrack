# Guia de estudo — EduTrack

Este projeto foi desenvolvido como portfólio individual. O objetivo deste guia é ajudar você a entender, modificar e explicar o código com suas próprias palavras. Não é necessário memorizar todos os arquivos: acompanhe uma funcionalidade de ponta a ponta.

## 1. Comece pelo caminho de uma nota

Abra uma avaliação e clique em **Notas**. Quando você salva 8,5 para um estudante, acontece esta sequência:

```text
Formulário HTML → JavaScript → $.ajax com JSON → API PHP
                → sessão e autorização → PDO → MySQL
                ← resposta JSON ← gravação concluída
                → mensagem e atualização do painel
```

O navegador envia `8.5`, com ponto no JSON; `number()` em `public/assets/app.js` apresenta `8,5` em português. O banco usa `DECIMAL(4,2)`, preservando duas casas decimais.

Exercício: abra DevTools, aba Network, filtre por Fetch/XHR, salve uma nota e encontre `resource=grades`. Observe método PUT, corpo, resposta e status. A senha de sessão não aparece no JSON: a autenticação usa um cookie HttpOnly.

## 2. Onde cada parte mora

| Local | Responsabilidade | Primeiro trecho a estudar |
| --- | --- | --- |
| `public/index.php` | Página institucional | Estrutura semântica de seções e links |
| `public/dashboard.php` | Estrutura privada do painel e modais | Redirecionamento antes do HTML |
| `app/views/head.php` | Metadados, CSS e scripts comuns | `defer` e token CSRF |
| `app/views/auth.php` | Formulários de acesso reutilizados | Variações por `$page` |
| `public/assets/app.css` | Identidade visual e responsividade | Variáveis, `.stats-grid` e media queries |
| `public/assets/app.js` | Eventos, Ajax e atualização do DOM | `api()`, `load()` e salvamento do editor |
| `public/api/index.php` | Entrada das requisições JSON | Verificações anteriores ao encaminhamento |
| `app/bootstrap.php` | Sessão, PDO, helpers e autorização | `db()`, `query()`, `user()` e `owned()` |
| `app/auth.php` | Login, perfil, limites e recuperação | `authenticate()` e `authAction()` |
| `app/academic.php` | CRUD, notas e agregações | `academicAction()` |
| `database/schema.sql` | Estrutura relacional | Chaves estrangeiras compostas |
| `scripts/init.php` | Dados fictícios | Proteção do ambiente e transação |
| `tests/integration.php` | Testes de HTTP e banco real | Professor A tentando acessar registros de B |
| `tests/browser.php` | Testes com Chrome e capturas | Cliques, esperas e verificações do DOM |

O Apache expõe somente `public/`. Ele recebe HTTP, serve CSS/JS/imagens e encaminha arquivos PHP ao interpretador. As pastas `app`, `config`, `database`, `tests` e `storage` ficam fora da raiz pública. Essa fronteira é mais importante que apenas esconder links na interface.

## 3. HTML, CSS e JavaScript têm funções diferentes

HTML descreve a estrutura: cabeçalho, navegação, formulário, tabela e conteúdo principal. Um botão é `<button>`, um destino de navegação é `<a>`, e uma entrada de formulário possui `<label>` associado ao seu `id`.

CSS apresenta essa estrutura. Em `:root`, as variáveis `--navy`, `--purple`, `--muted` e `--line` definem a identidade. `.stats-grid` usa CSS Grid para distribuir quatro indicadores e, em telas estreitas, passa a duas colunas. Flexbox alinha elementos como o cabeçalho e os botões. As media queries ajustam o menu e a composição sem duplicar a aplicação.

JavaScript reage a eventos e altera o DOM. Quando o usuário pesquisa um estudante, `renderList()` filtra os registros já autorizados e atualiza a lista. Ao salvar, o servidor persiste o registro e `load()` consulta novamente os dados. A página privada permanece aberta, sem navegação completa para cada operação.

O Bootstrap fornece a base de formulários, botões, tabelas responsivas e modais. O CSS próprio define cores, proporções, espaçamentos e composição. Uma biblioteca oferece componentes; a identidade do produto continua sendo uma escolha do projeto.

Exercício: encontre `.stats-grid` e altere temporariamente o espaçamento no DevTools. Depois reduza a largura para 390 px. A mudança no DevTools não altera o arquivo salvo.

## 4. jQuery e Ajax

`$(function () { ... })` aguarda o documento estar pronto. `$('#auth-form').on('submit', ...)` registra um evento. `event.preventDefault()` impede o envio tradicional do formulário, permitindo que JavaScript faça a requisição.

`api()` centraliza `$.ajax`: monta a URL, define método, JSON, timeout e token CSRF, e transforma a resposta em uma Promise. Isso permite usar `await` e `try/catch` nos formulários:

```javascript
const result = await api('classes', 'POST', {
    name: 'Turma de exemplo',
    subject: 'Algoritmos',
    period: '2026.2'
});
```

Ajax é a comunicação assíncrona com o servidor; jQuery é a biblioteca usada para realizá-la e manipular a interface. O nome Ajax surgiu com XML, mas este projeto usa JSON.

O código usa eventos delegados em elementos estáveis, pois linhas e botões são recriados após as consultas. O contador `generation` impede que uma resposta lenta de uma tela anterior substitua a tela atual.

Exercício: na aba Network, selecione uma velocidade de rede reduzida. Navegue entre áreas e observe os estados de carregamento. Depois restaure a velocidade normal.

## 5. API REST e processamento PHP

A API usa métodos HTTP para expressar operações: GET consulta, POST cria, PUT atualiza e DELETE exclui. Por exemplo, `?resource=classes&id=1` identifica uma turma. A query string evita depender de regras de reescrita; a semântica permanece nos métodos e recursos.

`public/api/index.php` carrega o bootstrap, valida método e CSRF, interpreta o JSON e decide qual módulo chamar. Endpoints públicos de autenticação são tratados antes da exigência de usuário autenticado. Operações acadêmicas exigem uma sessão válida.

`respond()` define o status e produz JSON. `fail()` devolve uma mensagem e encerra o processamento. Exceções do banco são traduzidas em mensagens que não expõem SQL, caminhos ou senhas.

Exercício: tente uma data inexistente como `2026-02-31` na API de avaliações. O backend não confia apenas no tipo `date` do HTML: ele verifica a data no PHP.

## 6. Como o MySQL relaciona os dados

Um professor possui turmas e estudantes. `enrollments` representa a relação muitos-para-muitos: o mesmo estudante pode estar em várias turmas. Uma avaliação pertence a uma turma. Uma nota pertence a uma avaliação e a um estudante matriculado naquela turma.

`teachers.id` é uma chave primária. As tabelas acadêmicas carregam `teacher_id` como chave estrangeira. O par `(id, teacher_id)` possui uma restrição única, permitindo referências compostas.

Por exemplo, a avaliação referencia `(class_id, teacher_id)` da turma. Portanto, não basta existir uma turma com aquele ID: ela precisa pertencer ao mesmo professor. As notas referenciam também a matrícula e o vínculo entre avaliação e turma. O banco protege a coerência mesmo se uma escrita indevida chegar até ele.

`ON DELETE CASCADE` remove dependências. Isso evita notas órfãs, mas torna exclusões relevantes: excluir uma turma remove avaliações, matrículas e notas relacionadas. Por isso a interface informa as consequências e solicita confirmação.

Exercício: leia as três chaves de `grades` no schema. Explique como cada uma contribui para impedir uma nota para um estudante de outra turma.

## 7. CRUD com uma turma como exemplo

CRUD significa Create, Read, Update e Delete: criar, consultar, atualizar e excluir.

1. O editor HTML coleta nome, disciplina e período.
2. A interface valida campos obrigatórios e envia POST com JSON.
3. O PHP obtém o professor da sessão e valida os campos novamente.
4. PDO executa o INSERT com parâmetros; o MySQL gera o ID.
5. A API responde 201. A interface fecha o modal e atualiza a lista.

Para editar, o método é PUT e `owned()` verifica primeiro a titularidade. Para excluir, DELETE exige a mesma verificação. Os nomes de tabelas usados no SQL vêm de uma lista fechada, enquanto os valores vêm de parâmetros.

`query()` faz `prepare()` e `execute()`. Uma tentativa de inserir SQL em um nome será tratada como dado. Não construa SQL concatenando texto digitado pelo usuário.

Exercício: crie uma turma, recarregue a página e confirme que ela permanece. Isso distingue persistência no MySQL de uma lista guardada apenas no navegador.

## 8. Cadastro, login e sessões

No cadastro, o servidor valida nome, e-mail, senha e confirmação. O banco garante e-mail único. `password_hash()` transforma a senha em um hash adaptativo com salt; o texto original não é armazenado. `password_verify()` verifica uma senha contra o hash salvo.

Após login, `session_regenerate_id(true)` troca o identificador da sessão, reduzindo o risco de fixação de sessão. O navegador recebe um cookie; os dados de usuário permanecem na sessão do servidor. HttpOnly impede JavaScript de ler esse cookie; SameSite=Lax restringe alguns usos entre sites. Secure é habilitado quando a conexão é HTTPS.

O bootstrap controla inatividade com `last_activity`. `user()` consulta o professor e compara a versão da sessão com a versão da conta. Redefinir a senha incrementa a versão da conta, invalidando sessões antigas mesmo que seus arquivos ainda existam.

Logout limpa a sessão, expira o cookie e encerra a sessão no servidor. O painel redireciona visitantes para login; a API responde 401. O frontend trata esse status e retorna à página de acesso.

Exercício: abra a aplicação em uma janela anônima. Tentar acessar diretamente `dashboard.php` deve levar ao login. Não copie nem publique seus cookies ou tokens.

## 9. Autenticação, autorização e CSRF

Autenticação responde **quem está acessando**. Autorização verifica **quais dados essa pessoa pode acessar**. Estar autenticado não concede acesso às turmas de todos os professores.

`owned('classes', $id, $teacher)` consulta a combinação de ID e professor. Listas e resultados também incluem `teacher_id` nas condições. O professor sempre vem da sessão; trocar um ID na URL não troca o titular autorizado. Os testes criam duas contas e verificam leituras, escritas, exclusões e notas cruzadas.

CSRF é uma tentativa de induzir o navegador autenticado a realizar uma operação indesejada. O projeto gera um valor aleatório na sessão e exige o mesmo valor no cabeçalho `X-CSRF-Token`. Uma página externa não conhece o token. Esse mecanismo complementa os cookies SameSite.

XSS ocorre quando conteúdo controlado pelo usuário vira código no navegador. `e()` escapa o HTML produzido pelo PHP; `escape()` escapa texto e aspas nas interpolações JavaScript. O teste de navegador grava um nome contendo aspas e HTML e verifica que ele continua sendo texto. A CSP é uma camada adicional, não uma substituição do escape.

## 10. Recuperação de senha

O token é gerado com `random_bytes(32)` e convertido em 64 caracteres hexadecimais. O banco recebe apenas SHA-256 do token e uma expiração de 30 minutos. O token original aparece somente na mensagem privada de desenvolvimento, necessária para construir o link.

Ao redefinir, o PHP calcula o hash do token recebido, procura uma correspondência válida e bloqueia a linha dentro de uma transação. Atualiza a senha e a versão da sessão e remove os tokens. Uma segunda tentativa com o mesmo link falha.

O envio é **simulado**: `storage/mail` funciona como uma caixa local acessível ao operador do ambiente. Ela não é servida pelo Apache nem listada na API. Não se deve confundir a mensagem genérica da interface com um e-mail realmente entregue.

Exercício: em desenvolvimento, solicite recuperação de uma conta fictícia, leia a mensagem local, redefina a senha e tente reutilizar o link. Depois remova a mensagem. Não use essa experiência para dados reais.

## 11. Transações e indicadores

Uma transação agrupa mudanças que precisam acontecer juntas. No lançamento de notas, se qualquer estudante não estiver matriculado ou qualquer nota for inválida, o lote inteiro é revertido. `commit()` confirma; `rollBack()` desfaz. O mesmo princípio aparece na criação de dados fictícios e na redefinição de senha.

O dashboard usa `COUNT(*)` para as quantidades, `AVG(score)` para a média e `SUM(score >= 7)` para contar notas aprovadas. A média ignora notas ainda não lançadas. Não há pesos nem cálculo de frequência.

O gráfico de barras recebe médias do MySQL. O gráfico circular divide o número de notas ≥ 7 pelo total de notas lançadas. Se não houver notas, a interface mostra estado vazio, sem inventar uma porcentagem de aprendizagem.

Exercício: altere uma nota, observe o resultado individual e volte à visão geral. Compare a média com uma consulta manual ao MySQL. A porcentagem representa notas, e não necessariamente pessoas aprovadas.

## 12. DevTools como ferramenta de estudo

- **Elements:** inspecione hierarquia HTML, cores, regras CSS e rótulos.
- **Device toolbar:** experimente 390 px e larguras intermediárias; teste menu e tabelas.
- **Network:** veja métodos, parâmetros, JSON, cookies e status das requisições.
- **Console:** acompanhe erros; nunca cole scripts desconhecidos nessa área.
- **Application:** confira os atributos de cookie sem compartilhar o conteúdo.
- **Accessibility:** confira nomes acessíveis, ordem de foco e semântica; complemente com navegação real pelo teclado.

Os testes de Chrome usam esse protocolo de depuração de maneira automatizada. Capturas não substituem testes: uma tela bonita também pode ter uma requisição com erro ou uma permissão incorreta.

## 13. Git e GitHub neste projeto

O histórico começa pela estrutura PHP e pelo banco; a implementação foi feita na branch `feature/plataforma-academica`. Refinamentos, testes e documentação recebem commits posteriores reais. A integração à `main` passa por um Pull Request com descrição e revisão do diff.

Use `git log --oneline --graph --all` para ver o histórico real e consulte o PR no GitHub. Não interprete essa organização como colaboração de uma equipe: este é um projeto individual.

Para uma mudança futura, crie uma branch a partir de `main`, faça uma alteração coerente, execute os testes pertinentes, revise `git diff` e abra um PR. Um commit explica uma mudança; não precisa representar cada clique.

## 14. Perguntas possíveis em entrevista

**Por que usar jQuery em vez de React?** O escopo pediu as tecnologias tradicionais para demonstrar domínio de HTML, DOM, eventos e Ajax. Uma aplicação pequena pode ser organizada sem um framework de componentes.

**Onde os dados ficam armazenados?** No MySQL, acessado por PDO no backend. O navegador mantém apenas o estado da tela e usa um cookie de sessão para autenticação.

**Como você evita acesso a dados de outro professor?** O professor vem da sessão. Consultas filtram por titular, operações com ID verificam `owned()` e o banco usa chaves estrangeiras compostas. Isso foi testado na API e diretamente no MySQL.

**Por que validar duas vezes?** A validação no frontend melhora a experiência; a do backend protege os dados, porque qualquer pessoa pode enviar uma requisição sem usar o formulário.

**Hash é criptografia reversível?** Não. A aplicação não recupera a senha original. Verifica uma tentativa com `password_verify` e permite cadastrar uma nova senha por token.

**Como funciona a recuperação sem SMTP?** Uma caixa de saída local guarda a mensagem em desenvolvimento. Isso valida tokens e redefinição sem serviços externos. Entrega real de e-mail não foi implementada.

**O que você testou?** Consulte os números e o ambiente em `docs/VALIDACAO.md`. Há testes reais de integração, isolamento, persistência e navegador, mas não auditoria completa de segurança, acessibilidade ou produção.

**O que mudaria para milhares de estudantes?** Paginação e filtros no servidor, índices avaliados com consultas reais, limites operacionais, monitoramento e revisão das consultas repetidas de matrícula. Primeiro medir, depois otimizar.

## 15. Roteiro de apresentação

Mostre o problema, entre na conta fictícia, acompanhe os indicadores, abra uma turma, lance uma nota e consulte o resultado. Em seguida, explique a rota da requisição, uma consulta parametrizada e uma chave estrangeira composta. Termine apresentando os testes de isolamento e as limitações de produção.

Uma boa preparação é conseguir modificar uma regra pequena, justificar a alteração e prever quais testes precisam ser repetidos. Esse entendimento vale mais que decorar a quantidade de arquivos.
