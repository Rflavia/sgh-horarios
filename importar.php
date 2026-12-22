<?php
session_start();
require_once __DIR__.'/config/conexao.php';
$extra=$pdo->query("SHOW COLUMNS FROM sgh_professores LIKE 'aliases_excel'")->fetchColumn()?",aliases_excel":"";
$prof = $pdo->query("SELECT id, COALESCE(NULLIF(nome_exibicao,''),nome), materia_fixa,nome{$extra} FROM sgh_professores WHERE ativo=1 AND tipo='Professor' ORDER BY nome_exibicao")->fetchAll(PDO::FETCH_NUM);
if(isset($_GET['lista'])){
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    if(empty($_SESSION['excel_token']) || !hash_equals($_SESSION['excel_token'],$_SERVER['HTTP_X_SGH']??'')){
        http_response_code(403); exit;
    }
    echo json_encode($prof);exit;
}
$_SESSION['excel_token']=bin2hex(random_bytes(24));
$_SESSION['excel_hash']=hash('sha256',json_encode($pdo->query('SELECT * FROM sgh_grade_matriz ORDER BY id')->fetchAll(PDO::FETCH_ASSOC)));
$tur = $pdo->query("SELECT id,serie,nome FROM sgh_turmas ORDER BY ordem")->fetchAll(PDO::FETCH_NUM);
?>
<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Único • Importar Excel</title>
<style>
*{box-sizing:border-box}body{margin:3vw;background:#f7f8fa;color:#1f2937;font:14px system-ui}
main{max-width:1450px;margin:auto}section,details{background:white;border:1px solid #e5e7eb;padding:18px;border-radius:10px;margin:14px 0;overflow:auto}
a,summary,h3{color:#bf3422;cursor:pointer;font-weight:600}button,input::file-selector-button{background:#e8412c;color:white;border:none;cursor:pointer;padding:10px 15px;border-radius:6px}
select{background:white;padding:7px;border:1px solid #d1d5db;border-radius:6px;margin:4px}table{border-collapse:collapse;width:100%;font-size:13px}
th,td{padding:10px;border:1px solid #e5e7eb;text-align:center}th{background:#f1f3f5}td{min-width:102px} .alerta{background:#fff0ed;color:#992617}summary{padding:4px}p{line-height:1.6}
body{margin:0;color:#273243;font:14px 'Segoe UI',sans-serif}main{padding:32px 4% 100px}h1{font-size:25px;letter-spacing:-.7px;margin:16px 0}a{text-decoration:none}summary{color:#263445}section,details{border-radius:12px;padding:20px 24px}th,td{text-align:left;border:0;border-bottom:1px solid #edf0f3;padding:8px 12px}th{background:#f7f8fa;color:#596575;font-size:12px}td select{width:96%}#mapa label{display:inline-flex;align-items:center;margin-right:12px}select{font:13px 'Segoe UI';border-radius:7px}#aviso{font-weight:600}#revisao{max-height:42vh;overflow:auto}#revisao th{position:sticky;top:0}#grade td{text-align:center;font-size:12px}#grade th{text-align:center}footer{position:fixed;bottom:0;left:0;right:0;background:white;border-top:1px solid #ddd;display:flex;align-items:center;justify-content:center;gap:20px;padding:14px;z-index:4}button{font-weight:600}button:disabled{opacity:.45}#avisos{color:#95412a;background:#fff5ef;padding:12px;border-radius:8px}#avisos:empty{display:none}#revisao tr:hover{background:#fafafa}
</style>
<main><a href="index.php">← Grade matriz</a><h1>Importar Excel</h1>
<section><b>01　Selecionar planilha</b><p>Usamos apenas a aba Turmas Geral. Ao confirmar, você substitui a semana inteira, inclusive edições e destaques. Confira as turmas e os professores antes de salvar.</p>
<input id="arquivo" type="file" accept=".xlsx"><p id="aviso" role="status"></p></section>
<div id="painel" hidden>
<details><summary>02　Conferir códigos das turmas</summary><p>Ordem sugerida pelo cadastro. Confirme com o professor antes de usar. Para trocar duas turmas, selecione o destino de uma delas.</p><div id="mapa"></div></details>
<details open><summary>03　Revisar professores e disciplinas</summary><p>Confira as sugestões abaixo. Você pode trocar o professor antes de salvar.</p><p><a href="views/cadastros.php" target="_blank" rel="noopener">+ Cadastrar professor ↗</a>　<button id="atualizar">Atualizar professores</button> <span id="retorno" role="status"></span></p><p>Abra Professores &amp; Monitores, salve o cadastro e volte aqui para atualizar a lista.</p><label><input id="todos" type="checkbox"> Mostrar todos os nomes</label><p id="avisos"></p><div id="revisao"></div></details>
<section><b>04　Prévia de 2027　</b><select id="dia"></select><select id="serie"></select><p id="saldo"></p><div id="grade" style="overflow:auto"></div></section>
<footer><span id="estado"></span><button id="salvar">OK · Substituir semana e abrir matriz</button></footer></div></main>
<script>
const token=<?= json_encode($_SESSION['excel_token']) ?>;
const prof=<?php echo json_encode($prof,JSON_HEX_TAG); ?>;
const tur=<?php echo json_encode($tur,JSON_HEX_TAG); ?>;
</script><script src="leitura.js?v=60"></script></html>
