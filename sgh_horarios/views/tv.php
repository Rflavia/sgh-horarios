<?php
// views/tv.php - MODO TELÃO (COM SELETOR DE MODO OFICIAL / PROVAS E VISUAL IGUAL À IMPRESSÃO)
require_once '../config/conexao.php';

// Permite escolher a data (padrão: hoje)
$data_ativa = isset($_GET['data']) ? $_GET['data'] : date('Y-m-d');
$dia_semana_matriz = (int)date('w', strtotime($data_ativa)); // 0 = Dom, 1 = Seg, ..., 6 = Sáb

$nomes_dias_semana = [
    0 => 'DOMINGO',
    1 => 'SEGUNDA-FEIRA',
    2 => 'TERÇA-FEIRA',
    3 => 'QUARTA-FEIRA',
    4 => 'QUINTA-FEIRA',
    5 => 'SEXTA-FEIRA',
    6 => 'SÁBADO'
];
$nome_dia_extenso = $nomes_dias_semana[$dia_semana_matriz] ?? '';

// Verifica se há grade especial/provas iniciada para a data selecionada
$stmtCheck = $pdo->prepare("SELECT * FROM sgh_dias_especiais WHERE data_especial = ?");
$stmtCheck->execute([$data_ativa]);
$dia_iniciado = $stmtCheck->rowCount() > 0;
$config_dia = $dia_iniciado ? $stmtCheck->fetch(PDO::FETCH_ASSOC) : null;

// Opção de modo: 'oficial' (Grade Matriz) ou 'provas' (Grade de Provas / Substituições)
// Se não for passado na URL, exibe 'provas' automaticamente caso o dia especial exista, senão 'oficial'
$modo_exibicao = isset($_GET['modo']) ? $_GET['modo'] : ($dia_iniciado ? 'provas' : 'oficial');

// Cores fiéis ao imprimir_semana.php para cada série
$cores_series = [
    '1ª SÉRIE' => ['fundo' => '#d9a5a5', 'borda' => '#7f1d1d'], // Rosa Velho / Bordô
    '2ª SÉRIE' => ['fundo' => '#a5b4d9', 'borda' => '#1e3a8a'], // Azul Suave / Azul Escuro
    '3ª SÉRIE' => ['fundo' => '#a5d9a5', 'borda' => '#14532d']  // Verde Suave / Verde Escuro
];

// Estruturas
$turmas = $pdo->query("SELECT * FROM sgh_turmas ORDER BY ordem ASC")->fetchAll(PDO::FETCH_ASSOC);
$blocos = $pdo->query("SELECT * FROM sgh_horarios_bloco ORDER BY ordem ASC")->fetchAll(PDO::FETCH_ASSOC);

// Numeração garantida nos blocos (ex: 6ª Aula e 7ª Aula)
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

// AGRUPAR TURMAS POR SÉRIE
$turmas_por_serie = [];
foreach ($turmas as $t) {
    $turmas_por_serie[$t['serie']][] = $t;
}

// Carregar os horários conforme o modo selecionado (usando nome_exibicao)
$grade = [];
if ($modo_exibicao === 'provas' && $dia_iniciado) {
    $stmtGrade = $pdo->prepare("
        SELECT gd.turma_id, gd.bloco_id, gd.tipo_registro, 
               COALESCE(NULLIF(p.nome_exibicao, ''), p.nome) as nome, p.materia_fixa, p.tipo 
        FROM sgh_grade_diaria gd 
        JOIN sgh_professores p ON gd.professor_id = p.id 
        WHERE gd.data_especial = ?
    ");
    $stmtGrade->execute([$data_ativa]);
} else {
    $stmtGrade = $pdo->prepare("
        SELECT gm.turma_id, gm.bloco_id, 'Matriz' as tipo_registro, 
               COALESCE(NULLIF(p.nome_exibicao, ''), p.nome) as nome, p.materia_fixa, p.tipo 
        FROM sgh_grade_matriz gm 
        JOIN sgh_professores p ON gm.professor_id = p.id 
        WHERE gm.dia_semana = ?
    ");
    $stmtGrade->execute([$dia_semana_matriz]);
}

while ($row = $stmtGrade->fetch(PDO::FETCH_ASSOC)) {
    $grade[$row['turma_id'] . '_' . $row['bloco_id']] = $row;
}

$blocos_exibir = $blocos;
if ($modo_exibicao === 'provas' && $dia_iniciado && !empty($config_dia['horarios_invertidos'])) {
    $blocos_exibir = array_reverse($blocos);
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Atualiza a página a cada 5 minutos mantendo os parâmetros da URL -->
    <meta http-equiv="refresh" content="300"> 
    <title>Painel TV - Único Educacional</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { 
            background-color: #f1f5f9; 
            color: #000; 
            font-family: 'Inter', sans-serif; 
            overflow: hidden; 
            margin: 0; 
        }
        
        /* Cabeçalho Fixo no Topo com Controles */
        .tv-header { 
            background-color: #1e293b; 
            color: #fff;
            padding: 10px 24px; 
            border-bottom: 3px solid #0f172a; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            z-index: 100; 
            position: relative; 
            height: 68px;
        }
        
        /* Container de Rolagem Automática */
        .tv-scroll-container {
            height: calc(100vh - 68px);
            overflow-y: auto;
            overflow-x: hidden;
            padding: 20px 25px;
            scroll-behavior: smooth;
        }

        /* Ocultar barra de rolagem mas permitir scroll */
        .tv-scroll-container::-webkit-scrollbar { display: none; }
        .tv-scroll-container { -ms-overflow-style: none; scrollbar-width: none; }

        /* Blocos por Série (Inspirado no imprimir_semana.php) */
        .serie-container { 
            margin-bottom: 35px; 
            background-color: #fff; 
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        
        .serie-title { 
            color: #000; 
            font-size: 1.35rem; 
            font-weight: 900; 
            margin: 0 0 8px 0; 
            text-transform: uppercase; 
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Tabelas Estilo Impressão Semanal */
        .tabela-matriz { 
            width: 100%; 
            table-layout: fixed; 
            border-collapse: collapse;
        }
        
        .tabela-matriz th, .tabela-matriz td {
            border: 1px solid #000;
            text-align: center;
            vertical-align: middle;
            overflow: hidden;
            padding: 6px 4px;
        }

        /* Cabeçalho Colorido da Série */
        .tabela-header {
            border: 2px solid var(--cor-borda);
            background-color: var(--cor-fundo);
            margin-bottom: 6px;
        }
        
        .tabela-header th {
            font-size: 0.90rem;
            font-weight: 900;
            color: #000;
            text-transform: uppercase;
            border: 1px solid var(--cor-borda);
            padding: 10px 4px;
        }

        /* Corpo do Horário */
        .tabela-corpo {
            border: 2px solid var(--cor-borda);
        }

        .th-hora {
            width: 115px;
            background-color: #f8fafc;
        }
        .hora-desc {
            font-size: 0.90rem;
            font-weight: 900;
            color: #000;
            display: block;
            line-height: 1.1;
        }
        .hora-relogio {
            font-size: 0.78rem;
            font-weight: 600;
            color: #333;
            display: block;
            margin-top: 2px;
        }

        .celula-aula {
            height: 62px;
            background-color: #fff;
        }

        .nome-prof { 
            font-weight: 900; 
            font-size: 0.92rem; 
            display: block; 
            color: #000; 
            line-height: 1.15;
        }
        .materia-prof { 
            font-size: 0.72rem; 
            color: #333; 
            font-weight: 700; 
            display: block;
            margin-top: 2px;
            text-transform: uppercase;
        }

        /* Linha de Intervalo Contínua e Fina (Sem Texto, igual a imprimir_semana.php) */
        .tr-intervalo th, .tr-intervalo td {
            background-color: #cbd5e1 !important;
            height: 7px !important;
            padding: 0 !important;
            border-top: 1px solid #000 !important;
            border-bottom: 1px solid #000 !important;
        }
        
        /* Destaques de Substituição e Prova */
        .registro-Substituicao { background-color: #fef08a !important; }
        .registro-Prova { background-color: #bae6fd !important; }
        .faixa-inversao { 
            background-color: #000 !important; 
            color: #fff !important; 
            font-size: 1.05rem; 
            font-weight: 900; 
            letter-spacing: 2px; 
            text-transform: uppercase; 
            padding: 8px !important;
        }
    </style>
</head>
<body>

    <div class="tv-header shadow-sm">
        <div class="d-flex align-items-center gap-3">
            <h4 class="m-0 fw-black text-white">
                <i class="bi bi-tv me-2 text-warning"></i>ÚNICO EDUCACIONAL
            </h4>
            <span class="text-secondary">|</span>
            <span class="fw-bold text-warning fs-5">
                <?= $nome_dia_extenso ?> (<?= date('d/m/Y', strtotime($data_ativa)) ?>)
            </span>
        </div>

        <!-- Seletor de Modo: Horário Oficial vs Prova / Substituições -->
        <div class="d-flex align-items-center gap-2">
            <form method="GET" class="d-flex align-items-center gap-2 m-0">
                <input type="hidden" name="modo" value="<?= htmlspecialchars($modo_exibicao) ?>">
                <input type="date" name="data" value="<?= htmlspecialchars($data_ativa) ?>" class="form-control form-control-sm fw-bold bg-dark text-white border-secondary" style="width: 140px;" onchange="this.form.submit()">
            </form>

            <div class="btn-group btn-group-sm ms-2" role="group">
                <a href="?data=<?= urlencode($data_ativa) ?>&modo=oficial" class="btn <?= $modo_exibicao === 'oficial' ? 'btn-success fw-bold' : 'btn-outline-light' ?>">
                    <i class="bi bi-calendar-check me-1"></i> Horário Oficial
                </a>
                <a href="?data=<?= urlencode($data_ativa) ?>&modo=provas" class="btn <?= $modo_exibicao === 'provas' ? 'btn-danger fw-bold' : 'btn-outline-light' ?>">
                    <i class="bi bi-journal-text me-1"></i> Provas / Substituições
                </a>
            </div>

            <button type="button" id="btnToggleScroll" class="btn btn-sm btn-outline-warning ms-2 fw-bold" title="Pausar/Retomar Rolagem Automática">
                <i class="bi bi-pause-fill"></i> Rolagem
            </button>
        </div>
    </div>

    <div class="tv-scroll-container" id="scrollArea">
        
        <?php if ($modo_exibicao === 'provas' && !$dia_iniciado): ?>
            <div class="alert alert-warning text-center fw-bold shadow-sm my-4">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                Não há grade de Provas/Substituições iniciada para <?= date('d/m/Y', strtotime($data_ativa)) ?>. Exibindo o Horário Oficial da Matriz.
            </div>
        <?php endif; ?>

        <?php foreach ($turmas_por_serie as $serie_nome => $turmas_da_serie): ?>
            <?php 
                $cor_fundo = $cores_series[$serie_nome]['fundo'] ?? '#d9a5a5';
                $cor_borda = $cores_series[$serie_nome]['borda'] ?? '#7f1d1d';
            ?>
            
            <div class="serie-container" style="--cor-fundo: <?= $cor_fundo ?>; --cor-borda: <?= $cor_borda ?>;">
                <div class="serie-title">
                    <span><?= htmlspecialchars($serie_nome) ?> - ENSINO MÉDIO</span>
                    <?php if ($modo_exibicao === 'provas' && $dia_iniciado): ?>
                        <span class="badge bg-danger" style="font-size: 0.8rem;">MODO PROVAS / SUBSTITUIÇÕES</span>
                    <?php else: ?>
                        <span class="badge bg-success" style="font-size: 0.8rem;">HORÁRIO OFICIAL</span>
                    <?php endif; ?>
                </div>

                <!-- CABEÇALHO COLORIDO ISOLADO (Igual a imprimir_semana.php) -->
                <table class="tabela-matriz tabela-header">
                    <colgroup>
                        <col style="width: 115px;">
                        <?php foreach ($turmas_da_serie as $t): ?>
                            <col>
                        <?php endforeach; ?>
                    </colgroup>
                    <thead>
                        <tr>
                            <th>HORÁRIO</th>
                            <?php foreach ($turmas_da_serie as $t): ?>
                                <th><?= htmlspecialchars($t['nome']) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                </table>

                <!-- CORPO DO HORÁRIO -->
                <table class="tabela-matriz tabela-corpo">
                    <colgroup>
                        <col style="width: 115px;">
                        <?php foreach ($turmas_da_serie as $t): ?>
                            <col>
                        <?php endforeach; ?>
                    </colgroup>
                    <tbody>
                        <?php foreach ($blocos_exibir as $b): ?>
                            
                            <!-- Faixa Preta Transversal (Caso ativa no modo Provas) -->
                            <?php if($modo_exibicao === 'provas' && $dia_iniciado && isset($config_dia['posicao_faixa_bloco_id']) && $config_dia['posicao_faixa_bloco_id'] == $b['id']): ?>
                                <tr>
                                    <td colspan="<?= count($turmas_da_serie) + 1 ?>" class="faixa-inversao">
                                        <?= htmlspecialchars($config_dia['titulo_faixa'] ?? '') ?>
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <?php if ($b['tipo'] === 'Intervalo'): ?>
                                <!-- LINHA FINA DE INTERVALO SEM TEXTO -->
                                <tr class="tr-intervalo">
                                    <th></th>
                                    <td colspan="<?= count($turmas_da_serie) ?>"></td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <th class="th-hora">
                                        <span class="hora-desc"><?= htmlspecialchars($b['descricao_exibicao']) ?></span>
                                        <span class="hora-relogio"><?= date('H:i', strtotime($b['hora_inicio'])) ?> - <?= date('H:i', strtotime($b['hora_fim'])) ?></span>
                                    </th>
                                    
                                    <?php foreach ($turmas_da_serie as $t): ?>
                                        <?php 
                                            $chave = $t['id'] . '_' . $b['id'];
                                            $tem_aula = isset($grade[$chave]);
                                            
                                            $classe = '';
                                            if ($tem_aula && $modo_exibicao === 'provas') {
                                                if ($grade[$chave]['tipo_registro'] === 'Substituicao') $classe = 'registro-Substituicao';
                                                if ($grade[$chave]['tipo'] === 'Monitor' || $grade[$chave]['tipo_registro'] === 'Prova') $classe = 'registro-Prova';
                                            }
                                        ?>
                                        <td class="celula-aula <?= $classe ?>">
                                            <?php if($tem_aula): ?>
                                                <span class="nome-prof"><?= htmlspecialchars($grade[$chave]['nome']) ?></span>
                                                <span class="materia-prof">(<?= htmlspecialchars($grade[$chave]['materia_fixa']) ?>)</span>
                                            <?php else: ?>
                                                <span class="text-muted" style="font-style: italic; font-size: 0.75rem;">Livre</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php endforeach; ?>

    </div>

    <!-- Script de Auto-Rolagem Suave para a TV com Botão de Pausa -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const scrollArea = document.getElementById('scrollArea');
            const btnToggle = document.getElementById('btnToggleScroll');
            let scrollStep = 1; 
            let delay = 45; 
            let isScrollingDown = true;
            let pauseTime = 3500; 
            let isPaused = false;
            let manualStop = false;

            btnToggle.addEventListener('click', function() {
                manualStop = !manualStop;
                if (manualStop) {
                    btnToggle.innerHTML = '<i class="bi bi-play-fill"></i> Rolagem';
                    btnToggle.classList.replace('btn-outline-warning', 'btn-warning');
                } else {
                    btnToggle.innerHTML = '<i class="bi bi-pause-fill"></i> Rolagem';
                    btnToggle.classList.replace('btn-warning', 'btn-outline-warning');
                }
            });

            function autoScroll() {
                if (isPaused || manualStop) return;

                if (isScrollingDown) {
                    scrollArea.scrollTop += scrollStep;
                    if (scrollArea.scrollTop + scrollArea.clientHeight >= scrollArea.scrollHeight - 2) {
                        isScrollingDown = false;
                        isPaused = true;
                        setTimeout(() => { isPaused = false; }, pauseTime);
                    }
                } else {
                    scrollArea.scrollTop -= scrollStep;
                    if (scrollArea.scrollTop <= 0) {
                        isScrollingDown = true;
                        isPaused = true;
                        setTimeout(() => { isPaused = false; }, pauseTime);
                    }
                }
            }

            if (scrollArea.scrollHeight > scrollArea.clientHeight) {
                setInterval(autoScroll, delay);
            }
        });
    </script>
</body>
</html>