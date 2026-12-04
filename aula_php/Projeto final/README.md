# 🧚 Lunaris Universidade de Magia e Fadas — My Crazy University

**Integrantes do grupo:** _(preencha com os nomes)_
**Tema:** Magia e Fadas — cursos de poções mágicas organizados por categoria de fada.

## Descrição
Website completo de uma universidade fictícia de magia. Possui página inicial, página institucional (história, missão, visão, valores, galeria do campus) e dois CRUDs ligados ao MySQL: **Alunos (matrículas)** e **Cursos de poções**.

## Tecnologias
PHP 8+ • MySQL/MariaDB • PDO • HTML5 • CSS3

## Imagens (importante)
Salve suas imagens em `assets/img/` com estes nomes:

| Arquivo | Uso |
|---|---|
| `logo.png` | Logo no menu |
| `campus.jpg` | Banner da home e da página de história |
| `interno1.jpg` … `interno4.jpg` | Galeria interna na página de história |

## Criando o banco
1. Abra o phpMyAdmin (ou o cliente MySQL).
2. Importe o arquivo `sql/banco.sql` (cria o banco `universidade_fadas`, as tabelas e dados de exemplo).

   Pelo terminal: `mysql -u root -p < sql/banco.sql`

## Configurando a conexão
Edite `config/conexao.php` e ajuste `$host`, `$usuario` e `$senha` conforme seu ambiente (padrão XAMPP: usuário `root`, senha vazia).

## Executando
- **XAMPP/WAMP:** copie a pasta para `htdocs` e acesse `http://localhost/universidade-fadas/`
- **Servidor embutido do PHP:** na pasta do projeto, rode `php -S localhost:8000` e acesse `http://localhost:8000`

## Requisitos
PHP 8+ com extensão `pdo_mysql` (a `mbstring` é opcional) e MySQL/MariaDB.

## Documentação técnica e testes
- Documentação completa (fluxograma, modelo ER, dicionário de dados, regras de negócio, testes e análise crítica): [`docs/DOCUMENTACAO.md`](docs/DOCUMENTACAO.md)
- Evidências dos testes: [`docs/evidencias/`](docs/evidencias/) (rode `bash docs/evidencias/executar_testes.sh` com o banco importado e `php -S 127.0.0.1:8000` ativo)

## Funcionalidades
- Cadastro de aluno com: nome, e-mail (precisa de `@`), telefone (DDD + 10/11 dígitos), rua, número, categoria de fada, curso e período (Manhã/Tarde/Noite).
- Bloqueio de duplicidade (e-mail único e mesmo aluno no mesmo curso) e de curso fora da categoria de fada do aluno.
- **Cancelar** matrícula (muda status para cancelado, com opção de reativar) e **excluir** cadastro e dados do aluno (com confirmação).
- Pesquisa com `LIKE`, filtros (curso, categoria, período, status), ordenação e paginação com `LIMIT/OFFSET` mantendo os filtros.
- CRUD de cursos com pesquisa, filtro por categoria, ordenação e paginação.
