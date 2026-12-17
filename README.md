# SGH — Sistema de Gestão de Horários

Sistema desenvolvido para o Único Educacional, destinado à organização e manutenção dos horários escolares.

## Funcionalidades

- Importação de horários via Excel.
- Cadastro de professores, disciplinas e turmas.
- Edição e movimentação de aulas.
- Gestão de provas e substituições.
- Impressão de horários diários e semanais em PDF.
- Exibição dos horários em TV.

## Tecnologias

PHP, MySQL, HTML, CSS e JavaScript.

## Estrutura do projeto

    sgh_horarios/
    ├── api/           # Operações e comunicação com o banco de dados.
    ├── assets/        # Arquivos de estilos e scripts auxiliares.
    ├── config/        # Configurações e conexão com o banco.
    ├── views/         # Telas de cadastro, provas, impressão e TV.
    ├── index.php      # Grade matriz semanal.
    ├── importar.php   # Interface de importação do Excel.
    ├── confirmar.php  # Validação e gravação dos horários.
    ├── leitura.js     # Leitura e tratamento da planilha.
    ├── matriz3.css    # Estilização da grade horária.
    ├── matriz3.js     # Interações e edição da grade.
    ├── pdf3.js        # Geração dos PDFs.
    └── unico.webp     # Logo institucional.

## Ambiente de desenvolvimento

Execução local utilizando XAMPP (Apache e MySQL).

http://localhost/sgh_horarios/

## Status

Em desenvolvimento.
