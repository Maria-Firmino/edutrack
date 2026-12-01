# Validação do redesign

## Escopo

Nova identidade visual aplicada sobre a aplicação existente: roxo, lilás, creme, cartões pastel, títulos serifados, ícones SVG, livros e folhas desenhados em SVG e ondas discretas. Fontes do sistema e recursos locais, sem dependências adicionais. A referência visual não foi utilizada como imagem de fundo.

Páginas e componentes abrangidos: institucional, login, cadastro, recuperação e redefinição de senha; visão geral, turmas, estudantes, avaliações, resultados, configurações e perfil; editores de notas e matrículas, formulários, tabelas, confirmações, mensagens, carregamento e estados vazios.

Nomenclaturas e rotas preservadas. Não foram incluídos notificações ou controles sem funcionalidade. O backend, a API, o schema e os cálculos não foram alterados. A média permanece na escala de 0 a 10; o percentual do gráfico circular representa notas lançadas ≥ 7, sem equivalência com aprovação final dos estudantes.

## Execuções reais

Ambiente descartável Windows em TEMP, exclusivamente com dados fictícios: PHP 8.4.28 Thread Safe, MySQL Community 8.4.13, Apache Lounge 2.4.71 com módulo PHP e Chrome já instalado. Servidores restritos a loopback, sem serviços permanentes, instalação global ou alterações de segurança e PATH.

| Verificação | Resultado final observado |
| --- | --- |
| `tests/integration.php --disposable http://127.0.0.1:8080` | 56 aprovadas, 0 falhas |
| `tests/browser.php` | 26 aprovadas, 0 falhas |
| `tests/browser.php --redesign` | 34 aprovadas, 0 falhas |

A primeira tentativa de integração começou antes de o Apache ficar disponível e terminou com falha de conexão, sem executar verificações. A execução final foi repetida com o servidor pronto e aprovada.

A integração exercitou autenticação, CSRF, CRUD, isolamento entre professores na API e por chave estrangeira no MySQL, matrículas, notas, perfil, recuperação simulada, expiração e uso único de token, troca de senha, encerramento de sessões e limitação de tentativas.

O percurso de navegador existente verificou login Ajax, indicadores reais, rotas, pesquisa, CRUD de turma, escape de HTML, menu móvel, rótulos, logout e ausência de erros de JavaScript, rede ou CSP registrados no percurso. A extensão verificou cadastro, recuperação e redefinição em 1440, 768 e 390 px; editores reais de notas e matrículas; todas as rotas privadas sem transbordamento horizontal em 768 e 390 px; movimento reduzido e ausência de novos erros de console. Não foram atribuídos resultados a verificações não executadas.

## Capturas reais

As 11 imagens anteriores em `docs/screenshots/` foram substituídas por capturas da aplicação redesenhada em execução: institucional, login, dashboard, estudantes, turmas, avaliações, resultados, perfil e as três versões móveis existentes. Acrescentadas cinco capturas reais: cadastro, recuperação, redefinição, notas e matrículas. Os dados pertencem à demonstração fictícia. A captura de redefinição apresenta o formulário, sem token privado na imagem.

O dashboard copiado para o repositório de perfil deve corresponder exatamente a `docs/screenshots/dashboard.png`. O banner, os badges, as informações acadêmicas e os demais projetos do perfil permanecem preservados.

## Limitações

Verificações no Chrome; sem Safari, Firefox, auditoria WCAG completa, teste com leitor de tela, carga ou ambiente de produção. A ausência de overflow da página não dispensa rolagem horizontal intencional dentro de tabelas em celulares. O envio de e-mail permanece simulado. O registro `VALIDACAO.md` descreve a entrega anterior e é preservado como registro histórico; este documento registra a validação do redesign. Links antigos de Pull Requests nesse registro poderão perder o destino após uma recriação autorizada do repositório.
