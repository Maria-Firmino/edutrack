# API REST do EduTrack

A entrada é `/api/index.php?resource=RECURSO`. A query string permite executar a API em Apache e no servidor PHP sem módulo de reescrita. Métodos HTTP representam as operações; corpos e respostas usam JSON UTF-8. Não há CORS: a interface consome a própria origem.

## Sessão e CSRF

Faça `GET /api/index.php?resource=session` para obter `{ "user": null, "csrf": "..." }` e o cookie de sessão. Envie o cookie nas próximas requisições. Toda escrita, incluindo login e cadastro, exige `Content-Type: application/json` e `X-CSRF-Token` com o valor recebido. Após login/cadastro, use o novo CSRF retornado. Logout exige POST.

O professor é obtido exclusivamente da sessão. Nunca envie `teacher_id` para escolher a conta: esse parâmetro não é usado como autorização. As rotas privadas retornam 401 sem uma sessão válida; identificadores alheios retornam 404.

## Autenticação

| Recurso | Método | Corpo / resposta |
| --- | --- | --- |
| `session` | GET | Professor atual ou `null`, e CSRF |
| `register` | POST | `name`, `email`, `password`, `confirmation`; autentica a nova conta |
| `login` | POST | `email`, `password`; retorna `user` e novo `csrf` |
| `logout` | POST | `{}`; encerra sessão e cookie |
| `forgot` | POST | `email`; resposta genérica, nunca contém token |
| `reset` | POST | `token`, `password`, `confirmation` |
| `profile` | GET | `id`, `name`, `email` do professor autenticado |
| `profile` | PUT | `name`, `email`, `current_password`, `password` e `confirmation` opcionais |

Senha nova: entre 10 e 72 **bytes**. E-mail: válido, até 190 caracteres/bytes da validação atual. Nome: até 120 bytes. As confirmações precisam coincidir. Perfil exige a senha atual para qualquer alteração. Recuperação local: leia o arquivo privado documentado no README; não há endpoint de leitura de mensagens.

## Cadastros acadêmicos

Os recursos `classes`, `students` e `assessments` aceitam:

| Método | URL | Operação |
| --- | --- | --- |
| GET | `?resource=classes` | Listar registros do professor |
| GET | `?resource=classes&id=1` | Consultar um registro próprio |
| POST | `?resource=classes` | Criar; retorna 201 com `id` e `message` |
| PUT | `?resource=classes&id=1` | Atualizar registro próprio |
| DELETE | `?resource=classes&id=1` | Excluir registro próprio e dependências |

Troque `classes` pelo recurso desejado. PUT recebe os campos completos. Não há PATCH nem paginação; a pesquisa nas listas é feita no JavaScript após receber somente os registros autorizados.

Corpo de turma:

```json
{"name":"Turma 01","subject":"Algoritmos","period":"2026.2"}
```

Corpo de estudante:

```json
{"name":"Ana Exemplo","email":"ana@exemplo.test","registration":"ET9001","class_ids":[1,2]}
```

`class_ids` é obrigatório, mas pode ser um array vazio. Todas as turmas devem ser do professor autenticado. Matrícula é única por professor; e-mails de estudantes não são identificadores de login. A remoção de uma turma do array remove a matrícula e suas notas por chave estrangeira. O frontend exige confirmação.

Corpo de avaliação:

```json
{"name":"Atividade prática","class_id":1,"date":"2026-11-30","status":"Planejada"}
```

Status aceitos: `Planejada`, `Em andamento` e `Concluída`. Data: `YYYY-MM-DD` válida. Uma avaliação com notas não pode mudar de turma.

## Notas e consultas

| Recurso | Método | Descrição |
| --- | --- | --- |
| `grades&id=AVALIACAO` | GET | Estudantes matriculados, com nota ou `null` |
| `grades&id=AVALIACAO` | PUT | Salvar ou remover notas em lote, atomicamente |
| `dashboard` | GET | Contagens, média, distribuição e oito avaliações recentes |
| `results` | GET | Notas com nomes de estudante, turma e avaliação |

Exemplo de lançamento:

```json
{"grades":[{"student_id":1,"score":8.5},{"student_id":2,"score":null}]}
```

Notas numéricas vão de 0 a 10 e são persistidas como `DECIMAL(4,2)`. `null` ou string vazia remove a nota. São aceitas até 2.000 entradas por operação e o corpo da requisição está limitado a 100 KB. Um estudante que não esteja matriculado na turma da avaliação invalida a operação inteira. Notas ausentes não entram na média.

`results` admite filtros combinados `class_id`, `student_id` e `assessment_id` na query string. Filtros alheios não concedem acesso: o escopo do professor permanece obrigatório.

```text
/api/index.php?resource=results&class_id=1&student_id=2
```

Resposta do dashboard (valores ilustrativos de formato):

```json
{
  "counts":{"students":84,"classes":4,"assessments":12},
  "summary":{"average":"7.96","total":220,"approved":"168"},
  "recent":[]
}
```

PDO pode devolver agregações e decimais como strings. A interface converte os valores para números antes de calcular e formatar. `recent` contém os campos da avaliação, `class_name`, `average` e `graded`.

## Erros e limites

| HTTP | Situação |
| --- | --- |
| 200 | Consulta ou operação bem-sucedida; login e cadastro também retornam 200 |
| 201 | Registro acadêmico criado |
| 400 | JSON malformado |
| 401 | Não autenticado ou credencial incorreta |
| 403 | CSRF inválido |
| 404 | Recurso inexistente ou fora do escopo do professor |
| 405 | Método não permitido |
| 409 | Duplicidade ou restrição de integridade |
| 413 | Corpo acima do limite |
| 422 | Validação de dados |
| 429 | Limite de tentativas de autenticação |
| 500 | Falha inesperada, sem detalhes internos na resposta |
| 503 | Falha ao acessar o banco |

Erros retornam `{"error":"Mensagem para o usuário"}`. Operações bem-sucedidas normalmente retornam `message`. O limite básico permite 15 tentativas por ação/IP e por ação/conta em 15 minutos; tentativas bem-sucedidas também contam. Essa política é deliberadamente simples e não substitui proteção operacional contra abuso.
