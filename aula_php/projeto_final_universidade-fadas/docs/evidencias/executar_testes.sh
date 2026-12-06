#!/bin/bash
# Executa os testes práticos contra http://127.0.0.1:8000 (php -S) e MySQL local.
# Uso (na raiz do projeto, com banco e servidor no ar): bash docs/evidencias/executar_testes.sh
B=http://127.0.0.1:8000; J=/tmp/cj; rm -f $J
db(){ mysql -uroot --default-character-set=utf8mb4 universidade_fadas -e "$1"; }
msg(){ tr '\n' ' ' | grep -oP '<div class="alerta.*?</div>' | sed -E 's/<\/li>/; /g;s/<[^>]+>/ /g;s/ +/ /g'; }
rows(){ tr '\n' ' ' | grep -oE '<tr class="[^"]*"> *<td>[^<]+' | sed -E 's/<[^>]+>//g;s/^ +//'; }
pf(){ local url=$1; shift; local a=(); for kv in "$@"; do a+=(--data-urlencode "$kv"); done; curl -s -b $J -c $J -L "${a[@]}" "$url"; }

mysql -uroot --default-character-set=utf8mb4 < sql/banco.sql   # estado limpo

echo "===== TESTE 1 - CADASTRO VÁLIDO ====="
pf $B/alunos/cadastrar.php "nome=Flora Verdelume" "email=flora@fadas.com" "telefone=(41) 98888-7777" "rua=Rua das Violetas" "numero=150" "categoria_id=1" "curso_id=1" "periodo=Tarde" | msg
db "SELECT id,nome,email,telefone,rua,numero,periodo,status FROM alunos WHERE email='flora@fadas.com';"

echo; echo "===== TESTE 2 - CADASTRO DUPLICADO ====="
echo "-- (a) mesmo e-mail:"
pf $B/alunos/cadastrar.php "nome=Outra Fada" "email=flora@fadas.com" "telefone=41977776666" "rua=Rua Azul" "numero=9" "categoria_id=2" "curso_id=2" "periodo=Manhã" | msg
db "SELECT COUNT(*) AS registros_com_esse_email FROM alunos WHERE email='flora@fadas.com';"
echo "-- (b) mesmo aluno no mesmo curso, e-mail diferente:"
pf $B/alunos/cadastrar.php "nome=Flora Verdelume" "email=flora2@fadas.com" "telefone=41977776666" "rua=Rua Azul" "numero=9" "categoria_id=1" "curso_id=1" "periodo=Noite" | msg
db "SELECT COUNT(*) AS registros_flora_curso1 FROM alunos WHERE nome='Flora Verdelume' AND curso_id=1;"

echo; echo "===== TESTE 3 - EDIÇÃO ====="
ID=$(mysql -uroot -N universidade_fadas -e "SELECT id FROM alunos WHERE email='flora@fadas.com'")
echo "-- formulário vem preenchido (GET editar.php?id=$ID):"
curl -s "$B/alunos/editar.php?id=$ID" | grep -oE 'name="(nome|rua|numero)"[^>]*value="[^"]*"'
echo "-- antes:"; db "SELECT nome,rua,numero,periodo FROM alunos WHERE id=$ID;"
pf "$B/alunos/editar.php?id=$ID" "nome=Flora Verdelume" "email=flora@fadas.com" "telefone=41988887777" "rua=Avenida das Orquídeas" "numero=200" "categoria_id=1" "curso_id=1" "periodo=Manhã" | msg
echo "-- depois:"; db "SELECT nome,rua,numero,periodo FROM alunos WHERE id=$ID;"

echo; echo "===== TESTE 4 - CANCELAMENTO E EXCLUSÃO ====="
echo "-- tela de confirmação de cancelamento:"; curl -s "$B/alunos/cancelar.php?id=$ID" | tr '\n' ' ' | grep -oE 'Deseja realmente.*</p>' | sed -E 's/<[^>]+>//g;s/ +/ /g' | cut -c1-110
pf $B/alunos/cancelar.php "id=$ID" | msg
db "SELECT id,nome,status FROM alunos WHERE id=$ID;"
echo "-- tela de confirmação de exclusão:"; curl -s "$B/alunos/excluir.php?id=$ID" | tr '\n' ' ' | grep -oE 'Tem certeza.*desfeita\.' | sed -E 's/<[^>]+>//g;s/ +/ /g'
echo "-- apenas abrir a tela (GET) NÃO exclui:"; db "SELECT COUNT(*) AS ainda_existe FROM alunos WHERE id=$ID;"
pf $B/alunos/excluir.php "id=$ID" | msg
echo "-- depois do POST de confirmação:"; db "SELECT COUNT(*) AS ainda_existe FROM alunos WHERE id=$ID;"

echo; echo "===== TESTE 5 - PESQUISA, FILTRO, ORDENAÇÃO E PAGINAÇÃO ====="
db "SELECT COUNT(*) AS total_alunos FROM alunos;"
echo "-- busca parcial q=ar (LIKE '%ar%'):"
curl -s "$B/alunos/listar.php?q=ar" | rows
echo "-- página 1, ordem Z-A (5 por página):"
curl -s "$B/alunos/listar.php?ordem=nome_desc" | rows
echo "-- links de paginação gerados (preservam ordem=nome_desc):"
curl -s "$B/alunos/listar.php?ordem=nome_desc" | grep -oE 'href="\?[^"]*pagina=[0-9]+"' | sort -u
echo "-- página 2, ordem Z-A:"
curl -s "$B/alunos/listar.php?ordem=nome_desc&pagina=2" | rows
echo "-- filtro categoria=3 (Fadas da Luz):"
curl -s "$B/alunos/listar.php?categoria=3" | rows

echo; echo "===== TESTE 6 - DADOS INVÁLIDOS ====="
ANTES=$(mysql -uroot -N universidade_fadas -e "SELECT COUNT(*) FROM alunos")
pf $B/alunos/cadastrar.php "nome=" "email=fadasemarroba.com" "telefone=123" "rua=" "numero=abc" "categoria_id=1" "curso_id=1" "periodo=Madrugada" | msg
DEPOIS=$(mysql -uroot -N universidade_fadas -e "SELECT COUNT(*) FROM alunos")
echo "Registros antes: $ANTES | depois: $DEPOIS"

echo; echo "===== EXTRA A - EXCLUIR CURSO COM ALUNOS (FK RESTRICT) ====="
pf $B/cursos/excluir.php "id=1" | msg
db "SELECT id,nome FROM cursos WHERE id=1;"

echo; echo "===== EXTRA B - XSS (htmlspecialchars) ====="
pf $B/alunos/cadastrar.php "nome=<script>alert(1)</script>" "email=xss@fadas.com" "telefone=41999998888" "rua=Rua Teste" "numero=1" "categoria_id=3" "curso_id=3" "periodo=Manhã" >/dev/null
curl -s "$B/alunos/listar.php?q=script" | grep -oE '<td>[^<]*&lt;script[^<]*</td>'

echo; echo "===== EXTRA C - categoria do aluno diferente da categoria do curso (deve ser bloqueado) ====="
pf $B/alunos/cadastrar.php "nome=Fada Incoerente" "email=incoerente@fadas.com" "telefone=41977770000" "rua=Rua Torta" "numero=3" "categoria_id=5" "curso_id=4" "periodo=Noite" | msg
db "SELECT COUNT(*) AS registros_incoerentes FROM alunos WHERE email='incoerente@fadas.com';"
