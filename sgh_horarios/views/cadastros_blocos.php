<?php
// views/cadastros_blocos.php
require_once '../config/conexao.php';

try {
    $stmt = $pdo->query("SELECT * FROM sgh_horarios_bloco ORDER BY ordem ASC");
    $blocos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Erro ao carregar os blocos: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-PT">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestão de Intervalos e Tempos - Único Educacional</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Estrutura de Tempos e Intervalos</h2>
            <div>
                <a href="grade_regular.php" class="btn btn-outline-primary me-2">Ver Grade Regular</a>
                <a href="../index.php" class="btn btn-secondary">Voltar ao Painel</a>
            </div>
        </div>

        <div class="row">
            <!-- Formulário de NOVO Bloco -->
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-warning text-dark fw-bold">
                        Novo Bloco de Horário
                    </div>
                    <div class="card-body">
                        <form id="formBloco">
                            <div class="mb-3">
                                <label class="form-label">Tipo de Bloco</label>
                                <select id="tipoBloco" class="form-select">
                                    <option value="Aula">Tempo de Aula</option>
                                    <option value="Intervalo">Intervalo / Recreio</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Descrição (Ex: '1ª Aula' ou 'Recreio')</label>
                                <input type="text" id="descBloco" class="form-control" required>
                            </div>
                            <div class="row">
                                <div class="col-6 mb-3">
                                    <label class="form-label">Hora Início</label>
                                    <input type="time" id="horaInicio" class="form-control" required>
                                </div>
                                <div class="col-6 mb-3">
                                    <label class="form-label">Hora Fim</label>
                                    <input type="time" id="horaFim" class="form-control" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Ordem (Ex: 1, 2, 3...)</label>
                                <input type="number" id="ordemBloco" class="form-control" required>
                            </div>
                            <button type="button" id="btnSalvarBloco" class="btn btn-warning w-100 fw-bold">Registar Horário</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Lista da Estrutura Cadastrada -->
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-white fw-bold">
                        Estrutura Atual da Grade
                    </div>
                    <div class="card-body p-0 table-responsive">
                        <table class="table table-hover mb-0 align-middle text-center">
                            <thead class="table-light">
                                <tr>
                                    <th>Ordem</th>
                                    <th>Tipo</th>
                                    <th>Descrição</th>
                                    <th>Horário</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(count($blocos) > 0): ?>
                                    <?php foreach ($blocos as $b): ?>
                                        <tr class="<?= $b['tipo'] === 'Intervalo' ? 'table-secondary text-muted fw-bold' : '' ?>">
                                            <td><?= $b['ordem'] ?>º</td>
                                            <td>
                                                <span class="badge <?= $b['tipo'] === 'Intervalo' ? 'bg-secondary' : 'bg-primary' ?>">
                                                    <?= strtoupper($b['tipo']) ?>
                                                </span>
                                            </td>
                                            <td><?= htmlspecialchars($b['descricao']) ?></td>
                                            <td><?= date('H:i', strtotime($b['hora_inicio'])) ?> - <?= date('H:i', strtotime($b['hora_fim'])) ?></td>
                                            <td>
                                                <!-- Botões Editar e Excluir com os dados embutidos (data-attributes) -->
                                                <button class="btn btn-sm btn-outline-primary btn-editar-bloco" 
                                                    data-id="<?= $b['id'] ?>"
                                                    data-ordem="<?= $b['ordem'] ?>"
                                                    data-tipo="<?= $b['tipo'] ?>"
                                                    data-desc="<?= htmlspecialchars($b['descricao']) ?>"
                                                    data-inicio="<?= date('H:i', strtotime($b['hora_inicio'])) ?>"
                                                    data-fim="<?= date('H:i', strtotime($b['hora_fim'])) ?>"
                                                >Editar</button>
                                                
                                                <button class="btn btn-sm btn-outline-danger btn-excluir-bloco" data-id="<?= $b['id'] ?>">Excluir</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="5" class="p-4 text-muted">Nenhum horário cadastrado.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de EDIÇÃO de Bloco -->
    <div class="modal fade" id="modalEditarBloco" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header bg-primary text-white">
            <h5 class="modal-title">Editar Horário</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" id="editIdBloco">
            
            <div class="mb-3">
                <label class="form-label">Tipo de Bloco</label>
                <select id="editTipoBloco" class="form-select">
                    <option value="Aula">Tempo de Aula</option>
                    <option value="Intervalo">Intervalo / Recreio</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Descrição</label>
                <input type="text" id="editDescBloco" class="form-control" required>
            </div>
            <div class="row">
                <div class="col-6 mb-3">
                    <label class="form-label">Hora Início</label>
                    <input type="time" id="editHoraInicio" class="form-control" required>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label">Hora Fim</label>
                    <input type="time" id="editHoraFim" class="form-control" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label">Ordem na Grade</label>
                <input type="number" id="editOrdemBloco" class="form-control" required>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
            <button type="button" class="btn btn-primary" id="btnSalvarEdicao">Guardar Alterações</button>
          </div>
        </div>
      </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // --- 1. SALVAR NOVO BLOCO ---
        document.getElementById('btnSalvarBloco').addEventListener('click', function() {
            const tipo = document.getElementById('tipoBloco').value;
            const desc = document.getElementById('descBloco').value;
            const inicio = document.getElementById('horaInicio').value;
            const fim = document.getElementById('horaFim').value;
            const ordem = document.getElementById('ordemBloco').value;

            if(!desc || !inicio || !fim || !ordem) { alert("Por favor, preencha todos os campos."); return; }

            fetch('../api/salvar_bloco.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ tipo: tipo, descricao: desc, hora_inicio: inicio, hora_fim: fim, ordem: ordem })
            }).then(res => res.json()).then(dados => {
                if(dados.status === 'sucesso') { location.reload(); } else { alert('Erro: ' + dados.msg); }
            });
        });

        // --- 2. EXCLUIR BLOCO ---
        document.querySelectorAll('.btn-excluir-bloco').forEach(botao => {
            botao.addEventListener('click', function() {
                if(confirm("Tem a certeza que deseja excluir este horário?")) {
                    const id = this.getAttribute('data-id');
                    
                    fetch('../api/excluir_bloco.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ id: id })
                    }).then(res => res.json()).then(dados => {
                        if(dados.status === 'sucesso') { location.reload(); } 
                        else { alert(dados.msg); } // Mostra o erro se já houver aula na grade
                    });
                }
            });
        });

        // --- 3. ABRIR MODAL DE EDIÇÃO ---
        document.querySelectorAll('.btn-editar-bloco').forEach(botao => {
            botao.addEventListener('click', function() {
                document.getElementById('editIdBloco').value = this.getAttribute('data-id');
                document.getElementById('editTipoBloco').value = this.getAttribute('data-tipo');
                document.getElementById('editDescBloco').value = this.getAttribute('data-desc');
                document.getElementById('editHoraInicio').value = this.getAttribute('data-inicio');
                document.getElementById('editHoraFim').value = this.getAttribute('data-fim');
                document.getElementById('editOrdemBloco').value = this.getAttribute('data-ordem');
                
                new bootstrap.Modal(document.getElementById('modalEditarBloco')).show();
            });
        });

        // --- 4. SALVAR EDIÇÃO ---
        document.getElementById('btnSalvarEdicao').addEventListener('click', function() {
            const id = document.getElementById('editIdBloco').value;
            const tipo = document.getElementById('editTipoBloco').value;
            const desc = document.getElementById('editDescBloco').value;
            const inicio = document.getElementById('editHoraInicio').value;
            const fim = document.getElementById('editHoraFim').value;
            const ordem = document.getElementById('editOrdemBloco').value;

            fetch('../api/editar_bloco.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: id, tipo: tipo, descricao: desc, hora_inicio: inicio, hora_fim: fim, ordem: ordem })
            }).then(res => res.json()).then(dados => {
                if(dados.status === 'sucesso') { location.reload(); } else { alert('Erro: ' + dados.msg); }
            });
        });
    </script>
</body>
</html>