<?php
// views/cadastros.php
require_once '../config/conexao.php'; // Ajuste o caminho se necessário

$mensagem = '';
$tipo_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // --- 1. AÇÃO: CADASTRAR/EDITAR TURMA ---
        if (isset($_POST['acao']) && $_POST['acao'] === 'salvar_turma') {
            if(!empty($_POST['turma_id'])) {
                $sql = "UPDATE sgh_turmas SET serie=?, nome=?, ordem=? WHERE id=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$_POST['serie'], $_POST['nome_turma'], $_POST['ordem_turma'], $_POST['turma_id']]);
                $mensagem = "Turma atualizada!";
            } else {
                $sql = "INSERT INTO sgh_turmas (serie, nome, ordem) VALUES (?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$_POST['serie'], $_POST['nome_turma'], $_POST['ordem_turma']]);
                $mensagem = "Nova turma registada!";
            }
            $tipo_msg = 'success';
        }
        
        // --- 2. AÇÃO: CADASTRAR/EDITAR HORÁRIO ---
        if (isset($_POST['acao']) && $_POST['acao'] === 'salvar_horario') {
            if(!empty($_POST['horario_id'])) {
                $sql = "UPDATE sgh_horarios_bloco SET ordem=?, tipo=?, hora_inicio=?, hora_fim=?, descricao=? WHERE id=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$_POST['ordem_horario'], $_POST['tipo_horario'], $_POST['hora_inicio'], $_POST['hora_fim'], $_POST['descricao_horario'], $_POST['horario_id']]);
                $mensagem = "Horário atualizado!";
            } else {
                $sql = "INSERT INTO sgh_horarios_bloco (ordem, tipo, hora_inicio, hora_fim, descricao) VALUES (?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$_POST['ordem_horario'], $_POST['tipo_horario'], $_POST['hora_inicio'], $_POST['hora_fim'], $_POST['descricao_horario']]);
                $mensagem = "Novo bloco registado!";
            }
            $tipo_msg = 'success';
        }

        // --- 3. AÇÃO: CADASTRAR/EDITAR PROFESSOR/MONITOR ---
        if (isset($_POST['acao']) && $_POST['acao'] === 'salvar_professor') {
            $nome_exib = !empty($_POST['nome_exibicao']) ? $_POST['nome_exibicao'] : $_POST['nome_prof'];
            
            if(!empty($_POST['prof_id'])) {
                $sql = "UPDATE sgh_professores SET nome=?, nome_exibicao=?, materia_fixa=?, meta_semanal=?, tipo=? WHERE id=?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$_POST['nome_prof'], $nome_exib, $_POST['materia_fixa'], $_POST['meta_semanal'], $_POST['tipo_prof'], $_POST['prof_id']]);
                $mensagem = "Registo atualizado!";
            } else {
                $sql = "INSERT INTO sgh_professores (nome, nome_exibicao, materia_fixa, meta_semanal, tipo) VALUES (?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$_POST['nome_prof'], $nome_exib, $_POST['materia_fixa'], $_POST['meta_semanal'], $_POST['tipo_prof']]);
                $mensagem = "Novo membro adicionado!";
            }
            $tipo_msg = 'success';
        }
        
        // --- 4. AÇÃO: EXCLUSÃO GERAL ---
        if (isset($_POST['acao']) && $_POST['acao'] === 'excluir') {
            $tabela = $_POST['tabela_excluir'];
            $id = $_POST['id_excluir'];
            $stmt = $pdo->prepare("DELETE FROM $tabela WHERE id = ?");
            $stmt->execute([$id]);
            $mensagem = "Registo removido com segurança.";
            $tipo_msg = 'warning';
        }

    } catch (PDOException $e) {
        $mensagem = "Erro de BD: " . $e->getMessage();
        $tipo_msg = 'danger';
    }
}

// -------------------------------------------------------------
// LEITURA DOS DADOS PARA PREENCHER AS TABELAS
// -------------------------------------------------------------
$turmas = $pdo->query("SELECT * FROM sgh_turmas ORDER BY ordem ASC")->fetchAll(PDO::FETCH_ASSOC);
$horarios = $pdo->query("SELECT * FROM sgh_horarios_bloco ORDER BY ordem ASC")->fetchAll(PDO::FETCH_ASSOC);
$professores = $pdo->query("SELECT * FROM sgh_professores ORDER BY tipo, nome ASC")->fetchAll(PDO::FETCH_ASSOC);

// Define a aba ativa
$aba_ativa = 'turmas';
if(isset($_POST['acao'])) {
    if(strpos($_POST['acao'], 'horario') !== false || (isset($_POST['tabela_excluir']) && $_POST['tabela_excluir'] == 'sgh_horarios_bloco')) $aba_ativa = 'horarios';
    if(strpos($_POST['acao'], 'professor') !== false || (isset($_POST['tabela_excluir']) && $_POST['tabela_excluir'] == 'sgh_professores')) $aba_ativa = 'professores';
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Base de Cadastros - SGH</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background-color: #f4f6f9; }
        .nav-tabs .nav-link.active { font-weight: bold; border-top: 3px solid #0d6efd; color: #0d6efd; }
        .form-control:focus, .form-select:focus { box-shadow: none; border-color: #0d6efd; }
    </style>
</head>
<body>

    <nav class="navbar navbar-dark bg-dark shadow-sm">
        <div class="container-fluid px-4">
            <span class="navbar-brand mb-0 h1"><i class="bi bi-gear-fill me-2"></i>Base de Cadastros</span>
            <div>
                <a href="../index.php" class="btn btn-primary fw-bold"><i class="bi bi-grid-3x3 me-2"></i>Ir para Grade Matriz</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        
        <?php if($mensagem): ?>
            <div class="alert alert-<?= $tipo_msg ?> alert-dismissible fade show shadow-sm" role="alert">
                <strong>Aviso:</strong> <?= $mensagem ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 mb-5">
            <div class="card-header bg-white pt-3 pb-0 border-bottom-0">
                <ul class="nav nav-tabs border-bottom" id="myTab" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link <?= $aba_ativa == 'turmas' ? 'active' : '' ?> text-secondary" data-bs-toggle="tab" data-bs-target="#turmas" type="button"><i class="bi bi-door-open-fill me-1"></i> Salas & Turmas (<?= count($turmas) ?>)</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?= $aba_ativa == 'horarios' ? 'active' : '' ?> text-secondary" data-bs-toggle="tab" data-bs-target="#horarios" type="button"><i class="bi bi-clock-fill me-1"></i> Tempos & Intervalos (<?= count($horarios) ?>)</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?= $aba_ativa == 'professores' ? 'active' : '' ?> text-secondary" data-bs-toggle="tab" data-bs-target="#professores" type="button"><i class="bi bi-people-fill me-1"></i> Professores & Monitores (<?= count($professores) ?>)</button>
                    </li>
                </ul>
            </div>
            
            <div class="card-body p-4">
                <div class="tab-content">
                    
                    <!-- ========================================== -->
                    <!-- ABA 1: TURMAS E SALAS                      -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade <?= $aba_ativa == 'turmas' ? 'show active' : '' ?>" id="turmas">
                        <div class="row">
                            <div class="col-md-4 mb-4">
                                <div class="bg-light p-3 rounded border">
                                    <h6 class="fw-bold mb-3" id="formTurmaTitulo">Nova Turma</h6>
                                    <form method="POST">
                                        <input type="hidden" name="acao" value="salvar_turma">
                                        <input type="hidden" name="turma_id" id="formTurmaId">
                                        <div class="mb-3">
                                            <label class="form-label small">Série (Agrupamento)</label>
                                            <input type="text" name="serie" id="formTurmaSerie" class="form-control form-control-sm" placeholder="Ex: 1ª SÉRIE" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small">Nome da Turma</label>
                                            <input type="text" name="nome_turma" id="formTurmaNome" class="form-control form-control-sm" placeholder="Ex: APLICAÇÃO" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small">Ordem nas Colunas</label>
                                            <input type="number" name="ordem_turma" id="formTurmaOrdem" class="form-control form-control-sm" required>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">Gravar Turma</button>
                                        <button type="button" class="btn btn-link btn-sm w-100 text-muted d-none" id="btnCancelarEditTurma" onclick="resetFormTurma()">Cancelar Edição</button>
                                    </form>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="table-responsive border rounded" style="max-height: 60vh;">
                                    <table class="table table-hover table-sm align-middle text-center mb-0">
                                        <thead class="table-light position-sticky top-0 shadow-sm"><tr><th>Ordem</th><th>Série</th><th>Turma</th><th>Ações</th></tr></thead>
                                        <tbody>
                                            <?php foreach($turmas as $t): ?>
                                            <tr>
                                                <td class="fw-bold text-muted"><?= $t['ordem'] ?>º</td>
                                                <td class="fw-bold"><?= htmlspecialchars($t['serie']) ?></td>
                                                <td><?= htmlspecialchars($t['nome']) ?></td>
                                                <td>
                                                    <button class="btn btn-sm text-primary p-1 me-1" title="Editar" onclick="editarTurma(<?= $t['id'] ?>, '<?= addslashes($t['serie']) ?>', '<?= addslashes($t['nome']) ?>', <?= $t['ordem'] ?>)"><i class="bi bi-pencil-square"></i></button>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Excluir esta turma apagará todas as aulas nela alocadas. Confirma?');">
                                                        <input type="hidden" name="acao" value="excluir"><input type="hidden" name="tabela_excluir" value="sgh_turmas"><input type="hidden" name="id_excluir" value="<?= $t['id'] ?>">
                                                        <button type="submit" class="btn btn-sm text-danger p-1" title="Excluir"><i class="bi bi-trash-fill"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- ABA 2: TEMPOS E INTERVALOS                 -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade <?= $aba_ativa == 'horarios' ? 'show active' : '' ?>" id="horarios">
                        <div class="row">
                            <div class="col-md-4 mb-4">
                                <div class="bg-light p-3 rounded border">
                                    <h6 class="fw-bold mb-3" id="formHorarioTitulo">Novo Bloco de Horário</h6>
                                    <form method="POST">
                                        <input type="hidden" name="acao" value="salvar_horario">
                                        <input type="hidden" name="horario_id" id="formHorarioId">
                                        
                                        <div class="row">
                                            <div class="col-6 mb-2">
                                                <label class="form-label small">Tipo</label>
                                                <select name="tipo_horario" id="formHorarioTipo" class="form-select form-select-sm">
                                                    <option value="Aula">Aula</option><option value="Intervalo">Intervalo</option>
                                                </select>
                                            </div>
                                            <div class="col-6 mb-2">
                                                <label class="form-label small">Ordem (Linhas)</label>
                                                <input type="number" name="ordem_horario" id="formHorarioOrdem" class="form-control form-control-sm" required>
                                            </div>
                                        </div>
                                        <div class="mb-2">
                                            <label class="form-label small">Descrição</label>
                                            <input type="text" name="descricao_horario" id="formHorarioDesc" class="form-control form-control-sm" placeholder="Ex: 1ª Aula" required>
                                        </div>
                                        <div class="row">
                                            <div class="col-6 mb-3">
                                                <label class="form-label small">Início</label>
                                                <input type="time" name="hora_inicio" id="formHorarioInicio" class="form-control form-control-sm" required>
                                            </div>
                                            <div class="col-6 mb-3">
                                                <label class="form-label small">Fim</label>
                                                <input type="time" name="hora_fim" id="formHorarioFim" class="form-control form-control-sm" required>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">Gravar Horário</button>
                                        <button type="button" class="btn btn-link btn-sm w-100 text-muted d-none" id="btnCancelarEditHorario" onclick="resetFormHorario()">Cancelar Edição</button>
                                    </form>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="table-responsive border rounded" style="max-height: 60vh;">
                                    <table class="table table-hover table-sm align-middle text-center mb-0">
                                        <thead class="table-light position-sticky top-0 shadow-sm"><tr><th>Ordem</th><th>Tipo</th><th>Descrição</th><th>Relógio</th><th>Ações</th></tr></thead>
                                        <tbody>
                                            <?php foreach($horarios as $h): ?>
                                            <tr class="<?= $h['tipo'] === 'Intervalo' ? 'table-secondary text-muted' : '' ?>">
                                                <td class="fw-bold"><?= $h['ordem'] ?>º</td>
                                                <td><span class="badge <?= $h['tipo'] === 'Intervalo' ? 'bg-secondary' : 'bg-success' ?>"><?= strtoupper($h['tipo']) ?></span></td>
                                                <td class="fw-bold"><?= htmlspecialchars($h['descricao']) ?></td>
                                                <td><?= date('H:i', strtotime($h['hora_inicio'])) ?> - <?= date('H:i', strtotime($h['hora_fim'])) ?></td>
                                                <td>
                                                    <button class="btn btn-sm text-primary p-1 me-1" onclick="editarHorario(<?= $h['id'] ?>, '<?= $h['tipo'] ?>', <?= $h['ordem'] ?>, '<?= addslashes($h['descricao']) ?>', '<?= date('H:i', strtotime($h['hora_inicio'])) ?>', '<?= date('H:i', strtotime($h['hora_fim'])) ?>')"><i class="bi bi-pencil-square"></i></button>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Confirma exclusão deste horário?');">
                                                        <input type="hidden" name="acao" value="excluir"><input type="hidden" name="tabela_excluir" value="sgh_horarios_bloco"><input type="hidden" name="id_excluir" value="<?= $h['id'] ?>">
                                                        <button type="submit" class="btn btn-sm text-danger p-1"><i class="bi bi-trash-fill"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ========================================== -->
                    <!-- ABA 3: PROFESSORES, MONITORES E FISCAIS    -->
                    <!-- ========================================== -->
                    <div class="tab-pane fade <?= $aba_ativa == 'professores' ? 'show active' : '' ?>" id="professores">
                        <div class="row">
                            <div class="col-md-4 mb-4">
                                <div class="bg-light p-3 rounded border">
                                    <h6 class="fw-bold mb-3" id="formProfTitulo">Novo Integrante da Equipe</h6>
                                    <form method="POST">
                                        <input type="hidden" name="acao" value="salvar_professor">
                                        <input type="hidden" name="prof_id" id="formProfId">
                                        <div class="mb-3">
                                            <label class="form-label small">Tipo de Integrante</label>
                                            <select name="tipo_prof" id="formProfTipo" class="form-select form-select-sm" onchange="verificarMateriaFiscal()">
                                                <option value="Professor">Professor Padrão</option>
                                                <option value="Monitor">Monitor (Apoio de Prova)</option>
                                                <option value="Fiscal">Fiscalização</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small">Nome Completo</label>
                                            <input type="text" name="nome_prof" id="formProfNome" class="form-control form-control-sm" placeholder="Ex: Anderson Rosa de Oliveira" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-bold text-primary">Nome de Exibição (Aparece na Grade)</label>
                                            <input type="text" name="nome_exibicao" id="formProfNomeExibicao" class="form-control form-control-sm border-primary" placeholder="Ex: Frota" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small">Matéria Fixa</label>
                                            <input type="text" name="materia_fixa" id="formProfMateria" class="form-control form-control-sm" placeholder="Ex: Matemática" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small">Meta Semanal (Aulas)</label>
                                            <input type="number" name="meta_semanal" id="formProfMeta" class="form-control form-control-sm" value="18" min="1" required>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">Gravar Membro</button>
                                        <button type="button" class="btn btn-link btn-sm w-100 text-muted d-none" id="btnCancelarEditProf" onclick="resetFormProf()">Cancelar Edição</button>
                                    </form>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="table-responsive border rounded" style="max-height: 60vh;">
                                    <table class="table table-hover table-sm align-middle mb-0">
                                        <thead class="table-light position-sticky top-0 shadow-sm">
                                            <tr><th>Nome Completo</th><th>Exibição</th><th>Matéria</th><th>Perfil</th><th class="text-center">Meta</th><th class="text-center">Ações</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($professores as $p): ?>
                                            <tr>
                                                <td class="fw-bold" style="font-size: 0.85rem;"><?= htmlspecialchars($p['nome']) ?></td>
                                                <td class="text-primary fw-bold"><?= htmlspecialchars($p['nome_exibicao'] ?? '') ?></td>
                                                <td class="<?= $p['tipo'] !== 'Professor' ? 'text-muted fst-italic' : '' ?>"><?= htmlspecialchars($p['materia_fixa']) ?></td>
                                                <td>
                                                    <?php 
                                                        $badge = 'bg-primary';
                                                        if($p['tipo'] == 'Monitor') $badge = 'bg-warning text-dark';
                                                        if($p['tipo'] == 'Fiscal') $badge = 'bg-dark';
                                                    ?>
                                                    <span class="badge <?= $badge ?> rounded-pill"><?= $p['tipo'] ?></span>
                                                </td>
                                                <td class="text-center fw-bold text-muted"><?= $p['tipo'] == 'Professor' ? $p['meta_semanal'] : '--' ?></td>
                                                <td class="text-center">
                                                    <button class="btn btn-sm text-primary p-1 me-1" onclick="editarProf(<?= $p['id'] ?>, '<?= addslashes($p['nome']) ?>', '<?= addslashes($p['nome_exibicao'] ?? '') ?>', '<?= addslashes($p['materia_fixa']) ?>', <?= $p['meta_semanal'] ?>, '<?= $p['tipo'] ?>')"><i class="bi bi-pencil-square"></i></button>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Excluir este membro?');">
                                                        <input type="hidden" name="acao" value="excluir"><input type="hidden" name="tabela_excluir" value="sgh_professores"><input type="hidden" name="id_excluir" value="<?= $p['id'] ?>">
                                                        <button type="submit" class="btn btn-sm text-danger p-1"><i class="bi bi-trash-fill"></i></button>
                                                    </form>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Funções para as Turmas
        function editarTurma(id, serie, nome, ordem) {
            document.getElementById('formTurmaTitulo').innerText = "Editar Turma";
            document.getElementById('formTurmaId').value = id;
            document.getElementById('formTurmaSerie').value = serie;
            document.getElementById('formTurmaNome').value = nome;
            document.getElementById('formTurmaOrdem').value = ordem;
            document.getElementById('btnCancelarEditTurma').classList.remove('d-none');
        }
        function resetFormTurma() {
            document.getElementById('formTurmaTitulo').innerText = "Nova Turma";
            document.getElementById('formTurmaId').value = "";
            document.getElementById('formTurmaSerie').value = "";
            document.getElementById('formTurmaNome').value = "";
            document.getElementById('formTurmaOrdem').value = "";
            document.getElementById('btnCancelarEditTurma').classList.add('d-none');
        }

        // Funções para os Horários
        function editarHorario(id, tipo, ordem, desc, ini, fim) {
            document.getElementById('formHorarioTitulo').innerText = "Editar Bloco";
            document.getElementById('formHorarioId').value = id;
            document.getElementById('formHorarioTipo').value = tipo;
            document.getElementById('formHorarioOrdem').value = ordem;
            document.getElementById('formHorarioDesc').value = desc;
            document.getElementById('formHorarioInicio').value = ini;
            document.getElementById('formHorarioFim').value = fim;
            document.getElementById('btnCancelarEditHorario').classList.remove('d-none');
        }
        function resetFormHorario() {
            document.getElementById('formHorarioTitulo').innerText = "Novo Bloco de Horário";
            document.getElementById('formHorarioId').value = "";
            document.getElementById('formHorarioDesc').value = "";
            document.getElementById('formHorarioInicio').value = "";
            document.getElementById('formHorarioFim').value = "";
            document.getElementById('btnCancelarEditHorario').classList.add('d-none');
        }

        // Funções para os Professores
        function editarProf(id, nome, nome_exib, materia, meta, tipo) {
            document.getElementById('formProfTitulo').innerText = "Editar Integrante";
            document.getElementById('formProfId').value = id;
            document.getElementById('formProfTipo').value = tipo;
            document.getElementById('formProfNome').value = nome;
            document.getElementById('formProfNomeExibicao').value = nome_exib; 
            document.getElementById('formProfMateria').value = materia;
            document.getElementById('formProfMeta').value = meta;
            document.getElementById('btnCancelarEditProf').classList.remove('d-none');
            verificarMateriaFiscal();
        }
        function resetFormProf() {
            document.getElementById('formProfTitulo').innerText = "Novo Integrante da Equipe";
            document.getElementById('formProfId').value = "";
            document.getElementById('formProfTipo').value = "Professor";
            document.getElementById('formProfNome').value = "";
            document.getElementById('formProfNomeExibicao').value = ""; 
            document.getElementById('formProfMateria').value = "";
            document.getElementById('formProfMeta').value = 18;
            document.getElementById('btnCancelarEditProf').classList.add('d-none');
            verificarMateriaFiscal();
        }
        
        function verificarMateriaFiscal() {
            const tipo = document.getElementById('formProfTipo').value;
            const materia = document.getElementById('formProfMateria');
            if(tipo === 'Monitor') { materia.value = 'Monitoria'; materia.readOnly = true; }
            else if(tipo === 'Fiscal') { materia.value = 'Fiscalização'; materia.readOnly = true; }
            else { materia.readOnly = false; if(materia.value === 'Monitoria' || materia.value === 'Fiscalização') materia.value = ''; }
        }

        // Auto-preencher o nome de exibição ao digitar o nome completo
        document.getElementById('formProfNome').addEventListener('input', function() {
            if(document.getElementById('formProfId').value === "") { 
                let partes = this.value.trim().split(' ');
                let exibicao = partes[0];
                if(partes.length > 1) {
                    exibicao += ' ' + partes[partes.length - 1]; 
                }
                document.getElementById('formProfNomeExibicao').value = exibicao;
            }
        });
    </script>
</body>
</html>