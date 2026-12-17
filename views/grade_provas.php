<?php
// views/grade_provas.php - DIÁRIO DE PROVAS E SUBSTITUIÇÕES (IMPRESSÃO LIMPA + DIA DA SEMANA NO TÍTULO)
require_once '../config/conexao.php';

// Define a data ativa (padrão é hoje)
$data_ativa = isset($_GET['data']) ? $_GET['data'] : date('Y-m-d');
$mysql_dow = (int)date('w', strtotime($data_ativa)); 
$dia_semana_matriz = $mysql_dow; 

// Mapeamento da descrição do dia da semana
$nomes_dias_semana = [
    0 => 'DOMINGO',
    1 => 'SEGUNDA',
    2 => 'TERÇA',
    3 => 'QUARTA',
    4 => 'QUINTA',
    5 => 'SEXTA',
    6 => 'SÁBADO'
];
$nome_dia_extenso = $nomes_dias_semana[$mysql_dow] ?? '';

$mensagem = '';
$tipo_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['acao']) && $_POST['acao'] === 'iniciar_dia') {
            $stmt = $pdo->prepare("INSERT IGNORE INTO sgh_dias_especiais (data_especial) VALUES (?)");
            $stmt->execute([$data_ativa]);

            if ($dia_semana_matriz >= 1 && $dia_semana_matriz <= 5) {
                $sqlCopy = "INSERT IGNORE INTO sgh_grade_diaria (data_especial, turma_id, bloco_id, professor_id, tipo_registro)
                            SELECT ?, turma_id, bloco_id, professor_id, 'Matriz'
                            FROM sgh_grade_matriz WHERE dia_semana = ?";
                $stmtCopy = $pdo->prepare($sqlCopy);
                $stmtCopy->execute([$data_ativa, $dia_semana_matriz]);
                $mensagem = "Grade copiada da matriz semanal com sucesso! Agora pode fazer alterações.";
                $tipo_msg = "success";
            } else {
                $mensagem = "Fim de semana selecionado. Matriz vazia criada.";
                $tipo_msg = "warning";
            }
        }
        
        if (isset($_POST['acao']) && $_POST['acao'] === 'salvar_config') {
            $titulo = $_POST['titulo_faixa'] ?? '';
            $posicao = empty($_POST['posicao_faixa_bloco_id']) ? NULL : $_POST['posicao_faixa_bloco_id'];
            $inverter = isset($_POST['horarios_invertidos']) ? 1 : 0;

            $stmt = $pdo->prepare("UPDATE sgh_dias_especiais SET titulo_faixa = ?, posicao_faixa_bloco_id = ?, horarios_invertidos = ? WHERE data_especial = ?");
            $stmt->execute([$titulo, $posicao, $inverter, $data_ativa]);
            $mensagem = "Leiaute de Prova atualizado com sucesso!";
            $tipo_msg = "success";
        }
    } catch (PDOException $e) {
        $mensagem = "Erro: " . $e->getMessage();
        $tipo_msg = "danger";
    }
}

// --- CARREGAR DADOS (Puxando nome_exibicao via COALESCE) ---
$turmas = $pdo->query("SELECT * FROM sgh_turmas ORDER BY ordem ASC")->fetchAll(PDO::FETCH_ASSOC);
$blocos = $pdo->query("SELECT * FROM sgh_horarios_bloco ORDER BY ordem ASC")->fetchAll(PDO::FETCH_ASSOC);
$professores = $pdo->query("
    SELECT id, nome, COALESCE(NULLIF(nome_exibicao, ''), nome) AS nome_curto, materia_fixa, tipo 
    FROM sgh_professores 
    WHERE ativo = 1 
    ORDER BY tipo, nome_curto ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Agrupamento de Turmas por Série
$turmas_por_serie = [];
foreach ($turmas as $t) {
    $turmas_por_serie[$t['serie']][] = $t;
}

$stmtCheck = $pdo->prepare("SELECT * FROM sgh_dias_especiais WHERE data_especial = ?");
$stmtCheck->execute([$data_ativa]);
$dia_iniciado = $stmtCheck->rowCount() > 0;
$config_dia = $dia_iniciado ? $stmtCheck->fetch(PDO::FETCH_ASSOC) : [];

$grade_diaria = [];
if ($dia_iniciado) {
    $stmtGrade = $pdo->prepare("
        SELECT gd.turma_id, gd.bloco_id, gd.tipo_registro, COALESCE(NULLIF(p.nome_exibicao, ''), p.nome) as nome, p.materia_fixa, p.tipo 
        FROM sgh_grade_diaria gd
        JOIN sgh_professores p ON gd.professor_id = p.id
        WHERE gd.data_especial = ?
    ");
    $stmtGrade->execute([$data_ativa]);
    while ($row = $stmtGrade->fetch(PDO::FETCH_ASSOC)) {
        $grade_diaria[$row['turma_id'] . '_' . $row['bloco_id']] = $row;
    }
}

// Numeração garantida nos blocos (ex: 6ª Aula e 7ª Aula) antes de eventual inversão
$contador_aula_base = 0;
foreach ($blocos as &$bloco_ref) {
    if ($bloco_ref['tipo'] !== 'Intervalo') {
        $contador_aula_base++;
        $desc_limpa = trim($bloco_ref['descricao']);
        if (mb_strtolower($desc_limpa, 'UTF-8') === 'aula' || empty($desc_limpa)) {
            $bloco_ref['descricao_exibicao'] = $contador_aula_base . 'ª Aula';
        } else {
            $bloco_ref['descricao_exibicao'] = $desc_limpa;
        }
    } else {
        $bloco_ref['descricao_exibicao'] = $bloco_ref['descricao'];
    }
}
unset($bloco_ref);

$blocos_exibir = $blocos;
if ($dia_iniciado && !empty($config_dia['horarios_invertidos'])) {
    $blocos_exibir = array_reverse($blocos);
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dia de Provas - Único Educacional</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { background-color: #f1f5f9; font-family: 'Inter', sans-serif; font-size: 0.85rem; color: #334155; }
        .celula-grade { cursor: pointer; transition: background-color 0.2s; min-width: 110px; vertical-align: middle; height: 55px; padding: 4px !important; }
        .celula-grade:hover { background-color: #e9ecef; }
        .celula-intervalo { background-color: #e2e3e5; color: #6c757d; font-weight: bold; letter-spacing: 2px; }
        .nome-prof { font-weight: 800; color: #000; font-size: 0.80rem; display: block; line-height: 1.1; }
        .materia-prof { font-size: 0.65rem; color: #495057; font-weight: 700; }
        
        /* Containers Empilhados */
        .table-container { overflow-x: auto; background-color: white; border-radius: 8px; margin-bottom: 30px; }
        .serie-title { background-color: #dc3545; color: #fff; padding: 10px 15px; font-weight: 800; border-top-left-radius: 8px; border-top-right-radius: 8px; margin-bottom: 0; text-transform: uppercase; letter-spacing: 1px; text-align: center; }
        
        .faixa-inversao { background-color: #000 !important; color: #fff !important; text-align: center; font-weight: 900; font-size: 13pt; padding: 8px !important; letter-spacing: 1px; border: 2px solid #000; }
        
        /* Destaques originais */
        .registro-Substituicao { background-color: #fff3cd !important; border: 1px solid #ffe69c !important; }
        .registro-Prova { background-color: #cff4fc !important; border: 1px solid #b6effb !important; }
        
        /* CORES FORTES PARA DESTAQUE COM O BOTÃO DIREITO */
        .destaque-c1 { background-color: #ffeb3b !important; border: 2px solid #fbc02d !important; } .destaque-c1 .nome-prof { color: #000 !important; } .destaque-c1 .materia-prof { color: #333 !important; }
        .destaque-c2 { background-color: #69f0ae !important; border: 2px solid #00e676 !important; } .destaque-c2 .nome-prof { color: #000 !important; } .destaque-c2 .materia-prof { color: #333 !important; }
        .destaque-c3 { background-color: #18ffff !important; border: 2px solid #00b8d4 !important; } .destaque-c3 .nome-prof { color: #000 !important; } .destaque-c3 .materia-prof { color: #333 !important; }
        .destaque-c4 { background-color: #ff4081 !important; border: 2px solid #c51162 !important; } .destaque-c4 .nome-prof { color: #fff !important; } .destaque-c4 .materia-prof { color: #ffe !important; }
        .destaque-c5 { background-color: #ff9100 !important; border: 2px solid #e65100 !important; } .destaque-c5 .nome-prof { color: #000 !important; } .destaque-c5 .materia-prof { color: #222 !important; }
        .destaque-c6 { background-color: #d500f9 !important; border: 2px solid #aa00ff !important; } .destaque-c6 .nome-prof { color: #fff !important; } .destaque-c6 .materia-prof { color: #ffe !important; }

        /* Regras estritas de Impressão (A3 Paisagem, 1 Série por Página) */
        @media print {
            @page { size: A3 landscape; margin: 10mm; }
            body { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; background: #fff !important; margin: 0 !important; padding: 0 !important; }
            
            /* Ajusta apenas os containers que NÃO possuem a classe .no-print */
            .container-fluid:not(.no-print) { display: block !important; padding: 0 !important; margin: 0 !important; }
            
            /* Oculta estritamente alertas, formulários, barras de topo e botões */
            .no-print, .no-print *, nav, .navbar, .alert, form, button, .btn { 
                display: none !important; 
            }
            
            .table-container { 
                display: block !important;
                overflow: visible !important; 
                margin-bottom: 0 !important; 
                box-shadow: none !important; 
                border: none !important;
                page-break-after: always !important;
                break-after: page !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
                width: 100% !important;
            }
            .table-container:last-of-type { page-break-after: auto !important; break-after: auto !important; }
            
            .serie-title { 
                background-color: #dc3545 !important; 
                color: #fff !important; 
                font-size: 14pt !important; 
                text-align: center !important;
                padding: 8px !important;
                border-radius: 0 !important;
            }
            
            .table { width: 100% !important; max-width: 100% !important; border-collapse: collapse !important; }
            .table-bordered>:not(caption)>*>* { border-width: 1px !important; border-color: #000 !important; padding: 3px !important; }
            .celula-grade { min-width: auto !important; height: 55px !important; }
            .nome-prof { font-size: 9.5pt !important; }
            .materia-prof { font-size: 7.5pt !important; }
            .celula-intervalo { font-size: 11pt !important; }
            .faixa-inversao { font-size: 13pt !important; background-color: #000 !important; color: #fff !important; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark bg-danger shadow-sm py-2 no-print">
        <div class="container-fluid px-4">
            <span class="navbar-brand mb-0 h1"><i class="bi bi-journal-text me-2"></i>Dias de Prova & Substituições</span>
            <a href="../index.php" class="btn btn-outline-light btn-sm fw-bold"><i class="bi bi-grid-3x3 me-2"></i>Voltar à Grade Matriz</a>
        </div>
    </nav>

    <div class="container-fluid mt-3 px-4 no-print">
        <?php if($mensagem): ?>
            <div class="alert alert-<?= $tipo_msg ?> alert-dismissible fade show shadow-sm" role="alert">
                <?= $mensagem ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row mb-3 align-items-center">
            <div class="col-md-3">
                <div class="card shadow-sm border-0 bg-white">
                    <div class="card-body p-2 d-flex align-items-center">
                        <form method="GET" class="d-flex w-100">
                            <input type="date" name="data" class="form-control form-control-sm me-2 fw-bold" value="<?= htmlspecialchars($data_ativa) ?>" onchange="this.form.submit()">
                            <button type="submit" class="btn btn-secondary btn-sm">Ir</button>
                        </form>
                    </div>
                </div>
            </div>

            <?php if ($dia_iniciado): ?>
            <div class="col-md-9">
                <form method="POST" class="card shadow-sm border-0 bg-white">
                    <input type="hidden" name="acao" value="salvar_config">
                    <div class="card-body p-2 d-flex align-items-center gap-2">
                        <div class="form-check form-switch me-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="switchInverter" name="horarios_invertidos" <?= !empty($config_dia['horarios_invertidos']) ? 'checked' : '' ?>>
                            <label class="form-check-label fw-bold small" for="switchInverter">Inverter Aulas</label>
                        </div>
                        <input type="text" class="form-control form-control-sm" name="titulo_faixa" placeholder="Título da Faixa (Ex: Invertido...)" value="<?= htmlspecialchars($config_dia['titulo_faixa'] ?? '') ?>" style="max-width: 250px;">
                        <select class="form-select form-select-sm" name="posicao_faixa_bloco_id" style="max-width: 200px;">
                            <option value="">-- Sem Faixa --</option>
                            <?php foreach($blocos as $b): ?>
                                <?php $selecionado = (isset($config_dia['posicao_faixa_bloco_id']) && $config_dia['posicao_faixa_bloco_id'] == $b['id']) ? 'selected' : ''; ?>
                                <option value="<?= $b['id'] ?>" <?= $selecionado ?>>Acima de: <?= htmlspecialchars($b['descricao_exibicao']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        
                        <span class="ms-2 badge bg-warning text-dark"><i class="bi bi-mouse3-fill"></i> Clique Direito = Destacar</span>

                        <button type="submit" class="btn btn-danger btn-sm fw-bold ms-auto"><i class="bi bi-save me-1"></i> Aplicar</button>
                        <button type="button" class="btn btn-success btn-sm fw-bold" onclick="window.print()"><i class="bi bi-printer"></i> Imprimir</button>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="container-fluid px-4 pb-5">
        <?php if (!$dia_iniciado): ?>
            <div class="text-center mt-5 no-print">
                <i class="bi bi-calendar2-x text-muted" style="font-size: 4rem;"></i>
                <h3 class="mt-3">A Grade para o dia <b><?= date('d/m/Y', strtotime($data_ativa)) ?></b> não foi iniciada.</h3>
                <form method="POST">
                    <input type="hidden" name="acao" value="iniciar_dia">
                    <button type="submit" class="btn btn-primary btn-lg mt-2 fw-bold shadow-sm"><i class="bi bi-cloud-arrow-down-fill me-2"></i>Copiar Matriz e Iniciar Dia</button>
                </form>
            </div>
        <?php else: ?>
            
            <div class="text-center mb-3 no-print" style="font-size: 1.2rem; font-weight: 900; letter-spacing: 1px;">
                ÚNICO EDUCACIONAL - GRADE DE <?= date('d/m/Y', strtotime($data_ativa)) ?> (<?= $nome_dia_extenso ?>)
            </div>

            <!-- Loop para imprimir Blocos Empilhados por Série -->
            <?php foreach ($turmas_por_serie as $serie_nome => $turmas_da_serie): ?>
                <div class="table-responsive shadow-sm border table-container">
                    <h5 class="serie-title"><?= htmlspecialchars($serie_nome) ?> - ENSINO MÉDIO (<?= $nome_dia_extenso ?>) - <?= date('d/m/Y', strtotime($data_ativa)) ?></h5>
                    
                    <table class="table table-bordered table-sm text-center align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 100px;">HORÁRIO</th>
                                <?php foreach ($turmas_da_serie as $t): ?>
                                    <th style="min-width: 100px; font-size: 0.75rem; font-weight: 800;"><?= htmlspecialchars($t['nome']) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            
                            <?php foreach ($blocos_exibir as $b): ?>
                                <!-- Faixa Preta -->
                                <?php if(isset($config_dia['posicao_faixa_bloco_id']) && $config_dia['posicao_faixa_bloco_id'] == $b['id']): ?>
                                    <tr><td colspan="<?= count($turmas_da_serie) + 1 ?>" class="faixa-inversao"><?= htmlspecialchars($config_dia['titulo_faixa'] ?? '') ?></td></tr>
                                <?php endif; ?>

                                <tr>
                                    <th class="align-middle">
                                        <small class="d-block text-dark fw-bold" style="font-size:0.70rem;"><?= htmlspecialchars($b['descricao_exibicao']) ?></small>
                                        <span style="font-size:0.70rem;" class="text-muted"><?= date('H:i', strtotime($b['hora_inicio'])) ?> - <?= date('H:i', strtotime($b['hora_fim'])) ?></span>
                                    </th>
                                    
                                    <?php if ($b['tipo'] === 'Intervalo'): ?>
                                        <td colspan="<?= count($turmas_da_serie) ?>" class="celula-intervalo align-middle py-1"><?= mb_strtoupper(htmlspecialchars($b['descricao_exibicao']), 'UTF-8') ?></td>
                                    <?php else: ?>
                                        <?php foreach ($turmas_da_serie as $t): ?>
                                            <?php 
                                                $chave = $t['id'] . '_' . $b['id'];
                                                $tem_aula = isset($grade_diaria[$chave]);
                                                $classe_extra = '';
                                                if($tem_aula && $grade_diaria[$chave]['tipo_registro'] === 'Substituicao') $classe_extra = 'registro-Substituicao';
                                                if($tem_aula && $grade_diaria[$chave]['tipo'] === 'Monitor') $classe_extra = 'registro-Prova text-primary';
                                            ?>
                                            <td class="celula-grade <?= $classe_extra ?>" data-turma="<?= $t['id'] ?>" data-bloco="<?= $b['id'] ?>" data-nome-turma="<?= htmlspecialchars($serie_nome . ' - ' . $t['nome']) ?>" data-cor-index="0" onclick="abrirModalSubstituicao(this)">
                                                <?php if($tem_aula): ?>
                                                    <span class="nome-prof"><?= htmlspecialchars($grade_diaria[$chave]['nome']) ?></span>
                                                    <span class="materia-prof"><?= htmlspecialchars($grade_diaria[$chave]['materia_fixa']) ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted" style="font-size: 0.65rem; font-style: italic;">Livre</span>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; ?>
            
        <?php endif; ?>
    </div>

    <!-- Modal de Substituição (Com Nome de Exibição) -->
    <div class="modal fade no-print" id="modalSubstituicao" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-danger">
          <div class="modal-header bg-danger text-white p-2">
            <h6 class="modal-title mb-0">Alocação em: <span id="tituloModalTurma" class="fw-bold text-warning"></span></h6>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body p-3 bg-light">
              <input type="hidden" id="modalTurmaId"><input type="hidden" id="modalBlocoId">
              <label class="form-label fw-bold text-danger small">Trocar Professor / Monitor:</label>
              <select id="selectProfessor" class="form-select border-danger mb-2" size="10">
                  <option value="" class="text-danger fw-bold border-bottom mb-2 pb-2">-- LIMPAR HORÁRIO --</option>
                  <optgroup label="Monitores / Fiscais">
                  <?php foreach ($professores as $p): if($p['tipo'] !== 'Professor'): ?>
                      <option value="<?= $p['id'] ?>" class="fw-bold text-primary" data-nome="<?= htmlspecialchars($p['nome_curto']) ?>" data-materia="<?= htmlspecialchars($p['materia_fixa']) ?>" data-tipo="<?= htmlspecialchars($p['tipo']) ?>">&#9733; <?= htmlspecialchars($p['nome_curto']) ?></option>
                  <?php endif; endforeach; ?>
                  </optgroup>
                  <optgroup label="Professores">
                  <?php foreach ($professores as $p): if($p['tipo'] === 'Professor'): ?>
                      <option value="<?= $p['id'] ?>" data-nome="<?= htmlspecialchars($p['nome_curto']) ?>" data-materia="<?= htmlspecialchars($p['materia_fixa']) ?>" data-tipo="Professor"><?= htmlspecialchars($p['nome_curto']) ?> (<?= htmlspecialchars($p['materia_fixa']) ?>)</option>
                  <?php endif; endforeach; ?>
                  </optgroup>
              </select>
          </div>
          <div class="modal-footer p-1">
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
            <button type="button" class="btn btn-danger btn-sm px-3 fw-bold" id="btnSalvarDiario">Confirmar</button>
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const dataAtiva = '<?= $data_ativa ?>';
        const modal = new bootstrap.Modal(document.getElementById('modalSubstituicao'));
        let celulaClicada = null;

        // --- LÓGICA DE MUDAR COR COM BOTÃO DIREITO ---
        const coresDestaque = ['', 'destaque-c1', 'destaque-c2', 'destaque-c3', 'destaque-c4', 'destaque-c5', 'destaque-c6'];

        document.querySelectorAll('.celula-grade').forEach(celula => {
            celula.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                let indexAtual = parseInt(this.getAttribute('data-cor-index') || '0');
                if (indexAtual > 0) this.classList.remove(coresDestaque[indexAtual]);

                let proximoIndex = (indexAtual + 1) % coresDestaque.length;
                this.setAttribute('data-cor-index', proximoIndex);
                if (proximoIndex > 0) this.classList.add(coresDestaque[proximoIndex]);
            });
        });

        // 1. Clique Esquerdo normal
        function abrirModalSubstituicao(celula) {
            celulaClicada = celula;
            document.getElementById('modalTurmaId').value = celula.getAttribute('data-turma');
            document.getElementById('modalBlocoId').value = celula.getAttribute('data-bloco');
            document.getElementById('tituloModalTurma').innerText = celula.getAttribute('data-nome-turma');
            document.getElementById('selectProfessor').value = "";
            modal.show();
        }

        // 2. Salvar Substituição no Banco
        document.getElementById('btnSalvarDiario').addEventListener('click', function() {
            const profId = document.getElementById('selectProfessor').value;
            let nomeProf = '', materiaProf = '', tipoProf = '';
            
            if(profId !== "") {
                const selectElement = document.getElementById('selectProfessor');
                const opcao = selectElement.options[selectElement.selectedIndex];
                nomeProf = opcao.getAttribute('data-nome');
                materiaProf = opcao.getAttribute('data-materia');
                tipoProf = opcao.getAttribute('data-tipo');
            }

            modal.hide();
            const conteudoOriginal = celulaClicada.innerHTML;
            const classeOriginal = celulaClicada.className;
            
            celulaClicada.innerHTML = '<div class="spinner-border spinner-border-sm text-danger"></div>';

            fetch('../api/salvar_grade_diaria.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    data_especial: dataAtiva, 
                    turma_id: document.getElementById('modalTurmaId').value,
                    bloco_id: document.getElementById('modalBlocoId').value, 
                    professor_id: profId
                })
            }).then(res => res.json()).then(dados => {
                if(dados.status === 'sucesso') {
                    celulaClicada.className = 'celula-grade';
                    
                    let indexAtual = parseInt(celulaClicada.getAttribute('data-cor-index') || '0');
                    if(indexAtual > 0) celulaClicada.classList.add(coresDestaque[indexAtual]);

                    if(profId !== "") {
                        celulaClicada.innerHTML = `<span class="nome-prof">${nomeProf}</span><span class="materia-prof">${materiaProf}</span>`;
                        if(tipoProf !== 'Professor' && indexAtual === 0) celulaClicada.classList.add('registro-Prova', 'text-primary');
                        else if(indexAtual === 0) celulaClicada.classList.add('registro-Substituicao');
                    } else {
                        celulaClicada.innerHTML = `<span class="text-muted" style="font-size: 0.65rem; font-style: italic;">Livre</span>`;
                        celulaClicada.setAttribute('data-cor-index', '0');
                        celulaClicada.className = 'celula-grade'; 
                    }
                } else {
                    celulaClicada.innerHTML = conteudoOriginal;
                    celulaClicada.className = classeOriginal;
                    alert("Erro: " + dados.msg);
                }
            }).catch(erro => {
                celulaClicada.innerHTML = conteudoOriginal;
                celulaClicada.className = classeOriginal;
                alert("Erro de comunicação com a base de dados.");
            });
        });
    </script>
</body>
</html>