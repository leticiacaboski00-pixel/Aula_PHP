# Documentação Técnica — Lunaris Universidade de Magia e Fadas
**Projeto Final — My Crazy University · Parte 2 (Documentação Sistêmica e Banco de Dados)**
**Tema:** Magia e Fadas — cursos de poções organizados por categoria de fada.
**Autor(es):** _(preencha)_

---

## 1. Documentação da aplicação

### 1.1 Objetivo e funcionalidades
Sistema web de secretaria para uma universidade de magia. Ele registra **cursos de poções**, **categorias de fadas** e **matrículas de alunos**, impedindo cadastros duplicados ou incoerentes.

Principais funcionalidades:
- Página inicial e página institucional (história, missão, visão, valores, professores, galeria).
- CRUD de **alunos**: cadastrar, consultar, editar, cancelar/reativar matrícula e excluir cadastro e dados.
- CRUD de **cursos**: cadastrar, consultar, editar e excluir.
- Validação de e-mail (com `@`), telefone, endereço (rua e número), curso, categoria e período.
- Pesquisa com `LIKE`, filtros, ordenação e paginação (`LIMIT`/`OFFSET`).

### 1.2 Organização e responsabilidade dos arquivos
| Arquivo | Responsabilidade |
|---|---|
| `index.php` | Página inicial: identidade, slogan, 4 cursos em destaque (SELECT), diferenciais e links |
| `instituicao.php` | Página institucional (conteúdo estático + galeria de imagens) |
| `config/conexao.php` | Cria a conexão **PDO** (`$pdo`) com o MySQL; modo de erro por exceções |
| `includes/header.php`, `footer.php` | Cabeçalho (logo/menu) e rodapé reutilizados em todas as páginas |
| `includes/funcoes.php` | Funções compartilhadas: `e()` (escape HTML), `limpar()`, `tam()`, `flash()`, `mostrarErros()`, `paginacao()`, `validarAluno()`, `validarCurso()` |
| `alunos/listar.php` | **R**ead: pesquisa, filtros, ordenação e paginação de alunos |
| `alunos/cadastrar.php` | **C**reate: recebe POST, valida e executa INSERT |
| `alunos/editar.php` | **U**pdate: busca por ID, preenche formulário, valida e executa UPDATE |
| `alunos/cancelar.php` | Confirma e alterna `status` (ativo ⇄ cancelado) via UPDATE |
| `alunos/excluir.php` | **D**elete: confirmação + DELETE |
| `alunos/_form.php` | Formulário compartilhado por cadastrar/editar |
| `cursos/*.php` | Mesma divisão de responsabilidades para o CRUD de cursos |
| `assets/css/estilo.css` | Identidade visual (tema fadas) |
| `sql/banco.sql` | Criação do banco, tabelas, restrições e dados de exemplo |

### 1.3 Funcionamento dos CRUDs
- **Create:** formulário vazio → POST → `limpar()` → `validarAluno()` → `INSERT` com prepared statement → mensagem de sucesso e redirecionamento para a listagem.
- **Read:** `listar.php` monta o `WHERE` dinamicamente, conta os resultados (`COUNT(*)`), calcula o total de páginas e busca só a página atual com `LIMIT`/`OFFSET`.
- **Update:** `editar.php?id=N` valida o ID (`FILTER_VALIDATE_INT`), faz `SELECT` por ID, preenche o formulário, valida os novos dados (ignorando o próprio registro na checagem de duplicidade) e executa `UPDATE ... WHERE id = :id`.
- **Delete:** `excluir.php?id=N` apenas **mostra a confirmação** (GET não altera nada). O `DELETE` só ocorre no **POST** do botão "Sim, excluir".

### 1.4 Como os formulários enviam dados ao PHP
Os formulários usam `method="post"`, então os dados chegam em `$_POST` e não aparecem na URL. Os filtros de pesquisa usam `method="get"` (`$_GET`), para que a busca possa ser compartilhada e a paginação a preserve. O ID do registro a editar/excluir é lido de `$_GET['id']` ou `$_POST['id']` com `filter_input(..., FILTER_VALIDATE_INT)`.

### 1.5 Como são feitas as validações (lado servidor, `includes/funcoes.php`)
| Campo | Regra |
|---|---|
| Nome | obrigatório, 3 a 100 caracteres |
| E-mail | obrigatório, deve conter `@` e passar em `filter_var(FILTER_VALIDATE_EMAIL)` |
| Telefone | obrigatório; ao remover não-dígitos deve ter 10 ou 11 dígitos (DDD + número); é gravado só com dígitos |
| Rua | obrigatória, 3 a 100 caracteres |
| Número | obrigatório, inteiro positivo (`ctype_digit`) |
| Período | deve estar em `['Manhã','Tarde','Noite']` |
| Categoria / Curso | devem existir no banco **e o curso deve pertencer à categoria escolhida** |
| Duplicidade | e-mail único; mesmo aluno não pode repetir o curso |

Se houver qualquer erro, **nada é gravado**: o formulário é reexibido, mantendo o que foi digitado, com a lista de mensagens.

### 1.6 Como o PDO se conecta e executa operações
`config/conexao.php` cria `new PDO("mysql:host=...;dbname=...;charset=utf8mb4", $usuario, $senha, [...])` com `ERRMODE_EXCEPTION` (erros viram exceções), `FETCH_ASSOC` e `EMULATE_PREPARES = false` (prepared statements reais no servidor). Todas as consultas com dados externos seguem o padrão:

```php
$st = $pdo->prepare('SELECT * FROM alunos WHERE id = :id'); // 1. prepara
$st->bindValue(':id', $id, PDO::PARAM_INT);                // 2. vincula valor + tipo
$st->execute();                                            // 3. executa
$aluno = $st->fetch();                                     // 4. lê o resultado
```
O SQL e os dados trafegam separados, então o valor digitado nunca é interpretado como comando (proteção contra SQL Injection).

### 1.7 Pesquisa, filtros, ordenação e paginação (`alunos/listar.php`)
- **Pesquisa:** `a.nome LIKE :q1 OR a.email LIKE :q2`, com o valor `%termo%` (o usuário não precisa digitar o nome completo).
- **Filtros:** curso, categoria de fada, período e status (cada filtro só entra no `WHERE` se foi escolhido).
- **Ordenação:** o parâmetro `ordem` é comparado com uma **lista branca** (`nome_asc`, `nome_desc`, `recente`, `antigo`) e traduzido para `ORDER BY`. Valor desconhecido volta ao padrão. (Colunas de `ORDER BY` não aceitam parâmetro, por isso a lista branca.)
- **Paginação:** 5 registros por página; `LIMIT :limite OFFSET :offset`, com `offset = (pagina - 1) * 5`. A função `paginacao()` monta cada link com `http_build_query`, mantendo pesquisa, filtros e ordem.

### 1.8 Fluxograma — caminho dos dados (formulário → banco)

```mermaid
flowchart TD
    A([Usuário preenche o formulário]) --> B["Envio via POST<br/>cadastrar.php / editar.php"]
    B --> C["PHP lê $_POST<br/>limpar() aplica trim"]
    C --> D{"validarAluno()<br/>dados válidos?"}
    D -- "Não" --> E["Reexibe formulário<br/>+ mensagens de erro<br/>(nada é gravado)"]
    E --> A
    D -- "Sim" --> F["pdo->prepare(INSERT/UPDATE)"]
    F --> G["bindValue() nos parâmetros"]
    G --> H["execute()"]
    H --> I[("MySQL<br/>tabela alunos")]
    I -- "Violação UNIQUE/FK<br/>(código 23000)" --> E
    I -- "Sucesso" --> J["flash('sucesso')<br/>redirect listar.php"]
    J --> K["SELECT com LIKE, filtros,<br/>ORDER BY, LIMIT/OFFSET"]
    K --> L["HTML escapado com e()<br/>(htmlspecialchars)"]
    L --> M([Usuário vê a listagem])
```

**Fluxo da listagem (consulta):**

```mermaid
flowchart LR
    G["GET: q, curso, categoria,<br/>periodo, status, ordem, pagina"] --> W["Monta WHERE<br/>só com filtros informados"]
    W --> C["COUNT(*) → total de páginas"]
    C --> S["SELECT ... JOIN cursos, categorias_fada<br/>ORDER BY (lista branca)<br/>LIMIT 5 OFFSET (pagina-1)*5"]
    S --> R["Tabela HTML + links de paginação<br/>(preservam filtros)"]
```

---

## 2. Modelagem do banco de dados (`universidade_fadas`)

### 2.1 Modelo lógico (PK, FK e cardinalidades)

```mermaid
erDiagram
    CATEGORIAS_FADA ||--o{ CURSOS : "classifica"
    CATEGORIAS_FADA ||--o{ ALUNOS : "pertence"
    CURSOS ||--o{ ALUNOS : "matricula"

    CATEGORIAS_FADA {
        int id PK
        varchar nome UK
        varchar descricao
    }
    CURSOS {
        int id PK
        varchar nome UK
        text descricao
        int carga_horaria
        int categoria_id FK
        timestamp criado_em
    }
    ALUNOS {
        int id PK
        varchar nome
        varchar email UK
        varchar telefone
        varchar rua
        int numero
        int categoria_id FK
        int curso_id FK
        enum periodo
        enum status
        timestamp criado_em
    }
```

**Relacionamentos (todos 1:N):**
- `categorias_fada` **1:N** `cursos` — uma categoria tem vários cursos; cada curso pertence a uma categoria.
- `categorias_fada` **1:N** `alunos` — uma categoria tem vários alunos; cada aluno é de uma categoria.
- `cursos` **1:N** `alunos` — um curso tem vários alunos; cada aluno está em um curso.

Chaves: PK = `id` (AUTO_INCREMENT) nas três tabelas. FK: `cursos.categoria_id`, `alunos.categoria_id`, `alunos.curso_id`. Chaves únicas: `categorias_fada.nome`, `cursos.nome`, `alunos.email` e a composta `alunos(nome, curso_id)`.

### 2.2 Dicionário de dados

**categorias_fada**
| Campo | Tipo | Restrições | Descrição |
|---|---|---|---|
| id | INT | PK, AUTO_INCREMENT | Identificador da categoria |
| nome | VARCHAR(60) | NOT NULL, UNIQUE | Nome (ex.: Fadas da Luz) |
| descricao | VARCHAR(200) | NULL | Descrição curta |

**cursos**
| Campo | Tipo | Restrições | Descrição |
|---|---|---|---|
| id | INT | PK, AUTO_INCREMENT | Identificador do curso |
| nome | VARCHAR(100) | NOT NULL, UNIQUE | Nome do curso de poções |
| descricao | TEXT | NULL | Descrição do curso |
| carga_horaria | INT | NOT NULL | Horas do curso (1 a 1000, validado no PHP) |
| categoria_id | INT | NOT NULL, FK → categorias_fada.id (RESTRICT) | Categoria de fada do curso |
| criado_em | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data de criação |

**alunos**
| Campo | Tipo | Restrições | Descrição |
|---|---|---|---|
| id | INT | PK, AUTO_INCREMENT | Identificador do aluno |
| nome | VARCHAR(100) | NOT NULL | Nome completo |
| email | VARCHAR(120) | NOT NULL, UNIQUE | E-mail (identifica o aluno) |
| telefone | VARCHAR(15) | NOT NULL | Telefone só com dígitos (DDD + número) |
| rua | VARCHAR(100) | NOT NULL | Nome da rua |
| numero | INT | NOT NULL | Número do endereço |
| categoria_id | INT | NOT NULL, FK → categorias_fada.id (RESTRICT) | Categoria de fada do aluno |
| curso_id | INT | NOT NULL, FK → cursos.id (RESTRICT) | Curso em que está matriculado |
| periodo | ENUM('Manhã','Tarde','Noite') | NOT NULL | Período das aulas |
| status | ENUM('ativo','cancelado') | NOT NULL, DEFAULT 'ativo' | Situação da matrícula |
| criado_em | TIMESTAMP | DEFAULT CURRENT_TIMESTAMP | Data do cadastro |
| — | — | UNIQUE(nome, curso_id) | Impede o mesmo aluno duas vezes no mesmo curso |

### 2.3 Perguntas sobre a modelagem

**Por que as tabelas foram estruturadas assim?**
Categorias e cursos viraram tabelas próprias (normalização): o nome "Fadas da Luz" é gravado **uma vez** e referenciado por ID, em vez de repetido em cada aluno. Isso evita erros de digitação, facilita mudar um nome em um único lugar e permite filtrar/ordenar por JOIN. A tabela `alunos` guarda só dados do aluno e as chaves para categoria e curso.

**Como o banco evita informações inconsistentes?**
- `FOREIGN KEY` impede aluno com curso/categoria inexistente.
- `UNIQUE` em `email`, `cursos.nome` e `(nome, curso_id)` impede duplicados mesmo que o PHP seja contornado.
- `ENUM` limita `periodo` e `status` a valores válidos; `NOT NULL` impede campos vazios.
- No PHP, a validação ainda confere que o curso pertence à categoria escolhida (regra que o MySQL não expressa sozinho).

**O que acontece quando um registro relacionado é excluído?**
Todas as FKs usam `ON DELETE RESTRICT`: o MySQL **recusa** apagar uma categoria ou curso que ainda tenha registros dependentes. O sistema captura a exceção e mostra: _"Não é possível excluir: existem alunos matriculados neste curso."_ (comprovado no Extra A dos testes). Já excluir um **aluno** não afeta cursos nem categorias (ele é o lado "N").

**Quais melhorias poderiam ser feitas?**
1. Criar a tabela `matriculas` (aluno × curso × período × status) para resolver a relação **N:N** (hoje um aluno só tem um curso).
2. Remover `alunos.categoria_id` (redundante: já se deduz pelo curso) — eliminaria a possibilidade de incoerência pelo próprio modelo.
3. Separar `endereco` em tabela própria e normalizar telefones/e-mails.
4. Trocar `UNIQUE(nome, curso_id)` por chave baseada no e-mail, para permitir homônimos.
5. Criar tabelas `professores` e `usuarios` (login com perfis) e índices em `nome`/`curso_id` para acelerar buscas.

---

## 3. Regras de negócio

### RN1 — E-mail único por aluno
- **Descrição/justificativa:** cada fada é identificada pelo e-mail; dois cadastros com o mesmo e-mail seriam a mesma pessoa duplicada.
- **Envolvidos:** tabela `alunos` (`UNIQUE email`), `validarAluno()` em `includes/funcoes.php`, `alunos/cadastrar.php` e `editar.php`.
- **Aplicação:** o PHP consulta `COUNT(*)` por e-mail (ignorando o próprio ID na edição) e o banco rejeita com erro 23000 como segunda barreira.
- **Verificação:** cadastrar duas vezes o mesmo e-mail → mensagem _"Já existe um cadastro com este e-mail."_ (Teste 2a).

### RN2 — Um aluno não pode se matricular duas vezes no mesmo curso
- **Descrição/justificativa:** evita matrículas repetidas e cobranças/turmas duplicadas.
- **Envolvidos:** `alunos` (`UNIQUE (nome, curso_id)`), `validarAluno()`.
- **Aplicação:** consulta `nome + curso_id` antes de gravar; o UNIQUE garante no banco.
- **Verificação:** cadastrar "Flora Verdelume" no mesmo curso com outro e-mail → _"Este aluno já está cadastrado neste curso."_ (Teste 2b).

### RN3 — O aluno só pode cursar poções da sua própria categoria de fada
- **Descrição/justificativa:** uma Fada do Fogo estuda poções de fogo; os cursos são organizados por categoria, e misturar quebraria a proposta da universidade.
- **Envolvidos:** `alunos.categoria_id`, `cursos.categoria_id`, `validarAluno()`.
- **Aplicação:** o PHP busca a `categoria_id` do curso escolhido e compara com a categoria do aluno; se diferirem, nada é gravado.
- **Verificação:** escolher categoria "Fadas do Fogo" com o curso "Poções do Sono Profundo" (Fadas da Noite) → bloqueado (Extra C).

### RN4 — Cancelar matrícula não apaga o aluno; excluir apaga definitivamente e exige confirmação
- **Descrição/justificativa:** o cancelamento preserva o histórico e permite reativar; a exclusão remove também os dados pessoais (por pedido do aluno, por exemplo) e é irreversível, por isso pede confirmação.
- **Envolvidos:** `alunos.status`, `alunos/cancelar.php`, `alunos/excluir.php`.
- **Aplicação:** `cancelar.php` faz `UPDATE status` (ativo ⇄ cancelado); `excluir.php` só executa `DELETE` em requisição **POST** após a tela de confirmação. Abrir o link (GET) não altera nada.
- **Verificação:** cancelar → status vira `cancelado` e o registro continua na lista (riscado); excluir → `COUNT` passa de 1 para 0 (Teste 4).

### RN5 — Curso com alunos matriculados não pode ser excluído
- **Descrição/justificativa:** apagar o curso deixaria alunos sem curso.
- **Envolvidos:** `alunos.curso_id` (FK `ON DELETE RESTRICT`), `cursos/excluir.php`.
- **Aplicação:** o `DELETE` é enviado e o MySQL recusa; o PHP captura `PDOException` e mostra mensagem amigável.
- **Verificação:** tentar excluir "Poções de Cura Floral" (tem alunos) → mensagem de bloqueio e o curso continua no banco (Extra A).

---

## 4. Testes e auditoria

Os testes foram executados de verdade, usando **PHP 8.3 (servidor embutido) + MariaDB 10.11**, com o script reproduzível `docs/evidencias/executar_testes.sh`. O resultado completo está em `docs/evidencias/resultado_testes.txt`. Para repetir: importe `sql/banco.sql`, rode `php -S 127.0.0.1:8000` na raiz do projeto e execute `bash docs/evidencias/executar_testes.sh`.

| # | Tipo | Ação | Resultado esperado | Resultado obtido | Evidência |
|---|---|---|---|---|---|
| 1 | Cadastro | Cadastrar "Flora Verdelume", e-mail válido, tel. `(41) 98888-7777`, Rua das Violetas, 150, Fadas das Flores, Poções de Cura Floral, Tarde | Grava e mostra mensagem de sucesso; telefone salvo só com dígitos | ✅ _"Matrícula realizada com sucesso!"_; linha `id 9 … 41988887777 … Tarde … ativo` no banco | Teste 1 do log |
| 2 | Cadastro (duplicado) | (a) mesmo e-mail; (b) mesmo aluno no mesmo curso com outro e-mail | Bloquear os dois e não criar registro | ✅ (a) _"Já existe um cadastro com este e-mail."_ (b) _"Este aluno já está cadastrado neste curso."_; `COUNT` continua 1 | Teste 2 do log |
| 3 | Edição | Abrir `editar.php?id=9` e trocar rua para "Avenida das Orquídeas", nº 200, período Manhã | Formulário já preenchido; UPDATE aplicado | ✅ campos vieram preenchidos; antes: `Rua das Violetas / 150 / Tarde`; depois: `Avenida das Orquídeas / 200 / Manhã` | Teste 3 do log |
| 4 | Exclusão | Cancelar e depois excluir o aluno 9 | Pede confirmação; GET não exclui; POST exclui | ✅ status `cancelado`; abrir a tela de exclusão manteve `ainda_existe = 1`; após confirmar, `ainda_existe = 0` | Teste 4 do log |
| 5 | Pesquisa/paginação | `q=ar`; ordem Z-A páginas 1 e 2; filtro categoria 3 | LIKE parcial; 5 por página; links preservam a ordem; filtro correto | ✅ `q=ar` → Marina Onda; pág. 1: Selene, Nerina, Marina, Lírio, Jasmim; pág. 2: Estela, Brasa, Aurora; links contêm `ordem=nome_desc&pagina=N`; categoria 3 → Aurora e Estela | Teste 5 do log |
| 6 | Dados inválidos | nome vazio, e-mail sem `@`, telefone `123`, rua vazia, número `abc`, período `Madrugada` | Nenhum registro gravado e 6 mensagens claras | ✅ 6 mensagens de erro; registros antes: 8, depois: 8 | Teste 6 do log |

**Testes extras:** (A) excluir curso com alunos → bloqueado pela FK (RN5); (B) nome `<script>alert(1)</script>` aparece escapado como `&lt;script&gt;…` na tela (proteção contra XSS); (C) incoerência de categoria → bloqueada (RN3).

> 📸 **Dica para a entrega:** além do log de texto, tire prints das telas (mensagem de erro, listagem filtrada, tela de confirmação) e salve em `docs/evidencias/`.

### 4.1 Desafio — falha encontrada, consequências e solução
**Falha encontrada pelo próprio teste (Extra C):** na primeira versão o sistema **aceitou** uma matrícula de uma aluna da categoria _Fadas do Fogo_ no curso _Poções do Sono Profundo_ (categoria _Fadas da Noite_). Evidência "antes": `docs/evidencias/falha_antes_da_correcao.txt`.
- **Por quê:** `alunos` guarda `categoria_id` e `curso_id` separados, e o banco só verifica que cada um existe, não que combinam.
- **Consequências:** dados incoerentes, relatórios por categoria errados e quebra da proposta da universidade.
- **Solução aplicada:** `validarAluno()` passou a buscar a categoria do curso e rejeitar se for diferente da escolhida. Depois da correção, o mesmo teste retorna _"O curso escolhido pertence a outra categoria de fada"_ e `registros_incoerentes = 0`.
- **Solução definitiva (futura):** remover `alunos.categoria_id` e deduzir a categoria pelo curso (JOIN), tornando a incoerência impossível pelo modelo.

**Outros problemas achados durante os testes (já corrigidos):**
1. **Acentos corrompidos** (`PoÃ§Ãµes`) ao importar o SQL por cliente com charset diferente → adicionado `SET NAMES utf8mb4;` no início de `sql/banco.sql`.
2. **Erro 500** em ambientes sem a extensão `mbstring` (`mb_strlen` indefinida) → criada a função `tam()`, que usa `mb_strlen` quando existe e uma alternativa quando não existe.

**Limitações conhecidas (não implementadas):** não há login (qualquer visitante pode excluir), nem token CSRF nos formulários de POST; homônimos no mesmo curso são bloqueados por `UNIQUE(nome, curso_id)`.

---

## 5. Análise crítica

**Qual foi a funcionalidade mais complexa de desenvolver?**
A listagem com pesquisa, filtros, ordenação e paginação juntos: o `WHERE` é montado dinamicamente (com parâmetros nomeados), o `ORDER BY` precisa de lista branca (não aceita parâmetro), `LIMIT/OFFSET` exigem `PARAM_INT`, e os links de página devem preservar todos os filtros.

**Qual é o maior risco de inconsistência no banco?**
A redundância `alunos.categoria_id` × `cursos.categoria_id` (provada no Extra C). Hoje a coerência depende do PHP; um INSERT feito direto no MySQL poderia contorná-la.

**Por que utilizar PDO e prepared statements?**
Porque separam o comando SQL dos dados, impedindo **SQL Injection** (o valor digitado nunca é interpretado como código). Também tratam tipos (`PARAM_INT`), reaproveitam a consulta preparada e o PDO permite trocar de banco com poucas mudanças e tratar erros com exceções.

**O que mudaria na arquitetura?**
Separar em camadas (padrão MVC): classes de acesso a dados (`AlunoRepository`), controladores e views; um único arquivo de entrada (front controller); usar transações em operações compostas; adicionar login, token CSRF e `password_hash`; e mover as configurações de conexão para variáveis de ambiente.

**Que nova funcionalidade adicionaria e como afetaria o banco?**
Um **Diário de Poções**: cada aluno registra poções preparadas e recebe nota do professor. Criaria as tabelas `professores`, `pocoes` (PK, nome, `curso_id` FK) e `aluno_pocoes` (`aluno_id` FK, `pocao_id` FK, nota, data) — relação **N:N** entre alunos e poções — além de `professor_id` FK em `cursos`. Isso também exigiria a tabela `matriculas` para ligar aluno e curso de forma N:N.

---

## 6. Entrega no GitHub
Este repositório contém: código PHP atualizado, `sql/banco.sql`, `README.md` com instruções de execução, esta documentação (`docs/DOCUMENTACAO.md`, com diagramas Mermaid renderizados pelo GitHub) e as evidências em `docs/evidencias/`.
