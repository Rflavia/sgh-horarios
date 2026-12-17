<?php
// views/imprimir_semana.php - IMPRESSÃO DA GRADE (CÁLCULO EXATO EM MM + NUMERAÇÃO AUTOMÁTICA DE AULAS)
require_once '../config/conexao.php';

$dias_semana = [1 => 'SEGUNDA', 2 => 'TERÇA', 3 => 'QUARTA', 4 => 'QUINTA', 5 => 'SEXTA'];

// Cores fieis ao estilo da imagem solicitada
$cores_series = [
    '1ª SÉRIE' => ['fundo' => '#d9a5a5', 'borda' => '#7f1d1d'], // Rosa Velho / Bordô
    '2ª SÉRIE' => ['fundo' => '#a5b4d9', 'borda' => '#1e3a8a'], // Azul Suave / Azul Escuro
    '3ª SÉRIE' => ['fundo' => '#a5d9a5', 'borda' => '#14532d']  // Verde Suave / Verde Escuro
];

$turmas = $pdo->query("SELECT * FROM sgh_turmas ORDER BY ordem ASC")->fetchAll(PDO::FETCH_ASSOC);
$blocos = $pdo->query("SELECT * FROM sgh_horarios_bloco ORDER BY ordem ASC")->fetchAll(PDO::FETCH_ASSOC);

// Contar quantos blocos são aulas e quantos são intervalos para cálculo matemático da página A3
$qtd_aulas_dia = 0;
$qtd_intervalos_dia = 0;
foreach ($blocos as $b) {
    if ($b['tipo'] === 'Intervalo') {
        $qtd_intervalos_dia++;
    } else {
        $qtd_aulas_dia++;
    }
}
if ($qtd_aulas_dia == 0) $qtd_aulas_dia = 7;

// Cálculo exato para folha A3 Paisagem (297mm de altura total)
$total_linhas_aula_semana = $qtd_aulas_dia * 5;
$altura_linha_mm = round(240 / $total_linhas_aula_semana, 2);

$turmas_por_serie = [];
foreach ($turmas as $t) {
    $turmas_por_serie[$t['serie']][] = $t;
}

$stmtGrade = $pdo->query("
    SELECT gm.dia_semana, gm.turma_id, gm.bloco_id, COALESCE(NULLIF(p.nome_exibicao, ''), p.nome) as nome, p.materia_fixa 
    FROM sgh_grade_matriz gm
    JOIN sgh_professores p ON gm.professor_id = p.id
");
$grade_salva = [];
while ($row = $stmtGrade->fetch(PDO::FETCH_ASSOC)) {
    $chave = $row['dia_semana'] . '_' . $row['turma_id'] . '_' . $row['bloco_id'];
    $grade_salva[$chave] = $row;
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Impressão da Semana Completa - A3</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800;900&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }
        body, html { 
            background: #fff; 
            font-family: 'Inter', sans-serif; 
            color: #000;
            -webkit-print-color-adjust: exact !important; 
            print-color-adjust: exact !important;
            margin: 0;
            padding: 0;
        }

        .no-print { text-align: center; padding: 15px; font-family: sans-serif; background: #f8fafc; border-bottom: 1px solid #cbd5e1; }
        .btn { padding: 8px 16px; background: #0d6efd; color: #fff; text-decoration: none; border-radius: 4px; font-weight: bold; border: none; cursor: pointer; margin: 0 5px; display: inline-block; }
        .btn-success { background: #198754; }

        /* ============================================================== */
        /* CSS DE IMPRESSÃO - BLOCOS ESTÁTICOS EM MILÍMETROS (SEM FLEX)   */
        /* ============================================================== */
        @media print {
            @page { 
                size: A3 landscape; 
                margin: 6mm 8mm;
            }
            body { padding: 0 !important; margin: 0 !important; }
            .no-print { display: none !important; }

            .serie-container {
                display: block !important;
                width: 100% !important;
                page-break-after: always !important; 
                break-after: page !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .serie-container:last-child { 
                page-break-after: auto !important; 
                break-after: auto !important; 
            }

            .serie-title { 
                color: #000 !important;
                font-size: 14pt !important;
                font-weight: 900 !important;
                text-align: left !important;
                height: 7mm !important;
                line-height: 7mm !important;
                margin: 0 0 1.5mm 0 !important;
            }

            .tabela-matriz { 
                width: 100% !important; 
                table-layout: fixed !important; 
                border-collapse: collapse !important;
            }
            
            .tabela-matriz th, .tabela-matriz td {
                border: 1px solid #000 !important;
                text-align: center !important;
                vertical-align: middle !important;
                overflow: hidden !important;
                padding: 0 2px !important;
            }

            /* Cabeçalho de Turmas */
            .tabela-header {
                border: 2px solid var(--cor-borda) !important;
                background-color: var(--cor-fundo) !important;
                margin-bottom: 1.5mm !important;
            }
            .tabela-header th {
                height: 7mm !important;
                font-size: 8.5pt !important;
                font-weight: 900 !important;
                text-transform: uppercase !important;
                border: 1px solid var(--cor-borda) !important; 
            }

            /* Blocos Diários */
            .tabela-dia {
                border: 2px solid var(--cor-borda) !important;
                margin-bottom: 1.5mm !important; 
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .tabela-dia:last-child {
                margin-bottom: 0 !important;
            }

            /* Altura exata calculada para cada aula preencher a folha A3 sem transbordar */
            .tr-aula th, .tr-aula td {
                height: <?= $altura_linha_mm ?>mm !important;
            }

            /* Linha de Intervalo Fina (Sem Texto) */
            .tr-intervalo th, .tr-intervalo td {
                height: 1.2mm !important;
                padding: 0 !important;
                background-color: #cbd5e1 !important;
                border-top: 1px solid #000 !important;
                border-bottom: 1px solid #000 !important;
            }

            /* Coluna do Dia (Vertical) */
            .th-dia { 
                width: 32px !important; 
                background-color: #fdfdfd !important; 
            }
            .texto-vertical {
                writing-mode: vertical-rl !important;
                transform: rotate(180deg) !important;
                font-size: 9pt !important;
                font-weight: 900 !important;
                letter-spacing: 2px !important;
                margin: 0 auto !important;
                white-space: nowrap !important;
            }

            /* Coluna da Hora */
            .th-hora { 
                width: 72px !important; 
                background-color: #f8fafc !important; 
            }
            .hora-desc { 
                font-size: 7.5pt !important; 
                font-weight: 900 !important; 
                display: block !important; 
                line-height: 1.05 !important;
            }
            .hora-relogio { 
                font-size: 6.5pt !important; 
                font-weight: 600 !important; 
                display: block !important; 
                line-height: 1.05 !important; 
                color: #222 !important;
            }

            /* Células de Aula (Professor + Disciplina) */
            .nome-prof { 
                font-size: 8pt !important; 
                font-weight: 900 !important; 
                color: #000 !important; 
                display: block !important; 
                line-height: 1.05 !important;
                white-space: nowrap !important;
            }
            .materia-prof { 
                font-size: 6.2pt !important; 
                color: #333 !important; 
                display: block !important; 
                line-height: 1.05 !important; 
                text-transform: uppercase !important;
                white-space: nowrap !important;
            }
        }

        /* ============================================================== */
        /* ESTILOS DE ECRÃ (Pré-visualização antes de imprimir)           */
        /* ============================================================== */
        @media screen {
            body { background: #cbd5e1; padding: 20px; }
            .serie-container { background: #fff; padding: 15px; margin: 0 auto 30px auto; box-shadow: 0 5px 15px rgba(0,0,0,0.2); max-width: 1600px; }
            .serie-title { color: #000; font-size: 15pt; font-weight: 900; text-align: left; margin: 0 0 6px 0; }
            .tabela-matriz { width: 100%; table-layout: fixed; border-collapse: collapse; }
            .tabela-matriz th, .tabela-matriz td { border: 1px solid #000; text-align: center; vertical-align: middle; overflow: hidden; padding: 3px; }
            .tabela-header { border: 2px solid var(--cor-borda); background-color: var(--cor-fundo); margin-bottom: 6px; }
            .tabela-header th { font-size: 8pt; font-weight: 900; text-transform: uppercase; border: 1px solid var(--cor-borda); height: 30px; }
            .tabela-dia { border: 2px solid var(--cor-borda); margin-bottom: 6px; }
            .tr-aula td, .tr-aula th { height: 32px; }
            .tr-intervalo th, .tr-intervalo td { background-color: #cbd5e1; height: 5px !important; padding: 0 !important; }
            .th-dia { width: 32px; background-color: #fdfdfd; }
            .texto-vertical { writing-mode: vertical-rl; transform: rotate(180deg); font-size: 8.5pt; font-weight: 900; letter-spacing: 2px; margin: 0 auto; }
            .th-hora { width: 72px; background-color: #f8fafc; }
            .hora-desc { font-size: 7.5pt; font-weight: 900; display: block; line-height: 1.1; }
            .hora-relogio { font-size: 6.5pt; font-weight: 600; display: block; color: #333; }
            .nome-prof { font-size: 7.5pt; font-weight: 900; color: #000; display: block; line-height: 1.1; }
            .materia-prof { font-size: 6pt; color: #333; display: block; text-transform: uppercase; }
        }
    </style>
</head>
<body onload="window.print()">
    
    <div class="no-print">
        <a href="../index.php" class="btn">Voltar à Grade Matriz</a>
        <button onclick="window.print()" class="btn btn-success">Imprimir Semana Completa (A3)</button>
        <p style="color:#475569; font-size:13px; margin: 8px 0 0 0;">
            <b>Importante na janela de impressão:</b> Papel: <b>A3</b> | Layout: <b>Paisagem</b> | Margens: <b>Padrão ou Mínimo</b> | Escala: <b>Padrão (100%)</b>.
        </p>
    </div>

    <?php foreach ($turmas_por_serie as $serie_nome => $turmas_da_serie): ?>
        <?php 
            $cor_fundo = $cores_series[$serie_nome]['fundo'] ?? '#d9a5a5';
            $cor_borda = $cores_series[$serie_nome]['borda'] ?? '#7f1d1d';
        ?>
        
        <div class="serie-container" style="--cor-fundo: <?= $cor_fundo ?>; --cor-borda: <?= $cor_borda ?>;">
            
            <h2 class="serie-title"><?= htmlspecialchars($serie_nome) ?> - Ensino Médio</h2>
            
            <!-- CABEÇALHO ISOLADO DAS TURMAS -->
            <table class="tabela-matriz tabela-header">
                <colgroup>
                    <col style="width: 32px;">
                    <col style="width: 72px;">
                    <?php foreach ($turmas_da_serie as $t): ?>
                        <col>
                    <?php endforeach; ?>
                </colgroup>
                <thead>
                    <tr>
                        <th></th>
                        <th>HORÁRIO</th>
                        <?php foreach ($turmas_da_serie as $t): ?>
                            <th><?= htmlspecialchars($t['nome']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
            </table>

            <!-- BLOCOS DOS 5 DIAS DA SEMANA -->
            <?php foreach ($dias_semana as $num_dia => $nome_dia): ?>
                <table class="tabela-matriz tabela-dia">
                    <colgroup>
                        <col style="width: 32px;">
                        <col style="width: 72px;">
                        <?php foreach ($turmas_da_serie as $t): ?>
                            <col>
                        <?php endforeach; ?>
                    </colgroup>
                    <tbody>
                        <?php 
                            $contador_aula = 0; 
                            foreach ($blocos as $idx => $b): 
                                $classe_linha = ($b['tipo'] === 'Intervalo') ? 'tr-intervalo' : 'tr-aula';
                                if ($b['tipo'] !== 'Intervalo') {
                                    $contador_aula++;
                                    // Se no banco estiver escrito apenas "Aula", força "6ª Aula", "7ª Aula", etc.
                                    $desc_limpa = trim($b['descricao']);
                                    if (mb_strtolower($desc_limpa, 'UTF-8') === 'aula' || empty($desc_limpa)) {
                                        $titulo_aula = $contador_aula . 'ª Aula';
                                    } else {
                                        $titulo_aula = $desc_limpa;
                                    }
                                }
                        ?>
                            <tr class="<?= $classe_linha ?>">
                                
                                <!-- NOME DO DIA DA SEMANA VERTICAL (SÓ NA 1ª LINHA DO DIA) -->
                                <?php if ($idx == 0): ?>
                                    <th rowspan="<?= count($blocos) ?>" class="th-dia">
                                        <div class="texto-vertical"><?= $nome_dia ?></div>
                                    </th>
                                <?php endif; ?>

                                <?php if ($b['tipo'] === 'Intervalo'): ?>
                                    <!-- INTERVALO: APENAS UMA LINHA FINA CONTÍNUA SEM TEXTO -->
                                    <th class="th-hora"></th>
                                    <td colspan="<?= count($turmas_da_serie) ?>"></td>
                                <?php else: ?>
                                    <!-- HORÁRIO DA AULA COM NUMERAÇÃO GARANTIDA -->
                                    <th class="th-hora">
                                        <span class="hora-desc"><?= htmlspecialchars($titulo_aula) ?></span>
                                        <span class="hora-relogio"><?= date('H:i', strtotime($b['hora_inicio'])) ?> - <?= date('H:i', strtotime($b['hora_fim'])) ?></span>
                                    </th>
                                    
                                    <!-- AULAS DAS TURMAS -->
                                    <?php foreach ($turmas_da_serie as $t): ?>
                                        <?php 
                                            $chave = $num_dia . '_' . $t['id'] . '_' . $b['id'];
                                            $tem_aula = isset($grade_salva[$chave]);
                                        ?>
                                        <td>
                                            <?php if($tem_aula): ?>
                                                <span class="nome-prof"><?= htmlspecialchars($grade_salva[$chave]['nome']) ?></span>
                                                <span class="materia-prof">(<?= htmlspecialchars($grade_salva[$chave]['materia_fixa']) ?>)</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>

        </div>
    <?php endforeach; ?>

</body>
</html>