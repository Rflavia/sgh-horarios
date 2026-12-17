<?php
// views/grade_regular.php
require_once '../config/conexao.php';

try {
    // Busca todas as turmas cadastradas para montar as colunas
    $stmtTurmas = $pdo->query("SELECT * FROM sgh_turmas ORDER BY ordem ASC");
    $turmas = $stmtTurmas->fetchAll(PDO::FETCH_ASSOC);

    // Busca os blocos de horário para montar as linhas
    $stmtBlocos = $pdo->query("SELECT * FROM sgh_horarios_bloco ORDER BY ordem ASC");
    $blocos = $stmtBlocos->fetchAll(PDO::FETCH_ASSOC);

    // Busca os professores para preencher o select do Modal
    $stmtProfs = $pdo->query("SELECT id, nome, materia_fixa FROM sgh_professores WHERE ativo = 1 ORDER BY nome ASC");
    $professores = $stmtProfs->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erro ao carregar os dados: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grade Regular - Único Educacional</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        .celula-grade { cursor: pointer; transition: background-color 0.2s; min-width: 120px; }
        .celula-grade:hover { background-color: #e9ecef; }
        .celula-intervalo { background-color: #dee2e6; color: #6c757d; text-transform: uppercase; font-weight: bold; letter-spacing: 2px; }
        .turma-header { font-size: 0.85rem; white-space: nowrap; }
    </style>
</head>
<body class="bg-light">

    <div class="container-fluid mt-4 px-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Grade Regular - Ensino Médio</h2>
            <div>
                <a href="cadastros.php" class="btn btn-outline-primary me-2">Gerenciar Professores</a>
                <a href="../index.php" class="btn btn-secondary">Voltar ao Painel</a>
            </div>
        </div>

        <div class="table-responsive bg-white shadow-sm rounded mb-5" style="max-height: 75vh;">
            <table class="table table-bordered table-sm text-center mb-0 align-middle">
                <thead class="table-dark position-sticky top-0" style="z-index: 2;">
                    <tr>
                        <th style="min-width: 140px;" class="align-middle">Horário</th>
                        <?php foreach ($turmas as $turma): ?>
                            <th class="turma-header p-2">
                                <?= htmlspecialchars($turma['serie']) ?><br>
                                <span class="text-warning"><?= htmlspecialchars($turma['nome']) ?></span>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($blocos as $bloco): ?>
                        
                        <?php if ($bloco['tipo'] === 'Intervalo'): ?>
                            <!-- Linha de Intervalo -->
                            <tr>
                                <td class="fw-bold bg-light">
                                    <?= date('H:i', strtotime($bloco['hora_inicio'])) ?> - <?= date('H:i', strtotime($bloco['hora_fim'])) ?>
                                </td>
                                <td colspan="<?= count($turmas) ?>" class="celula-intervalo p-3">
                                    <?= htmlspecialchars($bloco['descricao']) ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <!-- Linha de Aula -->
                            <tr>
                                <td class="fw-bold bg-light">
                                    <small class="text-muted d-block"><?= htmlspecialchars($bloco['descricao']) ?></small>
                                    <?= date('H:i', strtotime($bloco['hora_inicio'])) ?> - <?= date('H:i', strtotime($bloco['hora_fim'])) ?>
                                </td>
                                
                                <?php foreach ($turmas as $turma): ?>
                                    <!-- Células vazias prontas para receber clique -->
                                    <td class="celula-grade p-2 text-muted" data-turma-id="<?= $turma['id'] ?>" data-bloco-id="<?= $bloco['id'] ?>" data-dia="1">
                                        <div class="d-flex flex-column align-items-center justify-content-center h-100 py-2">
                                            <em style="font-size: 0.8rem;">Livre</em>
                                        </div>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endif; ?>

                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal de Escolha de Professor -->
    <div class="modal fade" id="modalEscolhaProfessor" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
          <div class="modal-header bg-primary text-white">
            <h5 class="modal-title fs-6">Alocar Professor na Grade</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
          </div>
          <div class="modal-body">
            
            <input type="hidden" id="modalTurmaId">
            <input type="hidden" id="modalBlocoId">
            <input type="hidden" id="modalDia">

            <label class="form-label fw-bold">Selecione o Professor:</label>
            <select id="selectProfessor" class="form-select" size="8">
                <option value="">-- Limpar Horário --</option>
                <?php foreach ($professores as $prof): ?>
                    <option value="<?= $prof['id'] ?>" data-materia="<?= htmlspecialchars($prof['materia_fixa']) ?>">
                        <?= htmlspecialchars($prof['nome']) ?> (<?= htmlspecialchars($prof['materia_fixa']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
          </div>
          <div class="modal-footer p-2 bg-light">
            <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="button" class="btn btn-sm btn-primary px-4" id="btnSalvarAula">Confirmar</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Scripts do Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const modal = new bootstrap.Modal(document.getElementById('modalEscolhaProfessor'));
            let celulaAtual = null;

            // Abre o modal ao clicar na célula
            document.querySelectorAll('.celula-grade').forEach(celula => {
                celula.addEventListener('click', function() {
                    celulaAtual = this;
                    document.getElementById('modalTurmaId').value = this.getAttribute('data-turma-id');
                    document.getElementById('modalBlocoId').value = this.getAttribute('data-bloco-id');
                    document.getElementById('modalDia').value = this.getAttribute('data-dia');
                    
                    // Reseta o select
                    document.getElementById('selectProfessor').value = "";
                    modal.show();
                });
            });

            // Ação de Salvar (Apenas visual por enquanto, conectaremos a API no próximo passo)
            document.getElementById('btnSalvarAula').addEventListener('click', function() {
                const select = document.getElementById('selectProfessor');
                const opcaoSelecionada = select.options[select.selectedIndex];
                
                if (opcaoSelecionada.value !== "") {
                    // Extrai o nome e a matéria do texto
                    const nomeProf = opcaoSelecionada.text.split(' (')[0];
                    const materiaFixa = opcaoSelecionada.getAttribute('data-materia');

                    // Atualiza a interface visualmente
                    celulaAtual.innerHTML = `
                        <div class="d-flex flex-column align-items-center justify-content-center h-100">
                            <strong class="text-dark" style="font-size: 0.9rem;">${nomeProf}</strong>
                            <span class="badge bg-secondary mt-1">${materiaFixa}</span>
                        </div>
                    `;
                    celulaAtual.classList.remove('text-muted');
                    celulaAtual.classList.add('bg-white');
                } else {
                    // Limpou o horário
                    celulaAtual.innerHTML = `<div class="d-flex flex-column align-items-center justify-content-center h-100 py-2"><em style="font-size: 0.8rem;">Livre</em></div>`;
                    celulaAtual.classList.add('text-muted');
                    celulaAtual.classList.remove('bg-white');
                }
                
                modal.hide();
            });
        });
    </script>
</body>
</html>