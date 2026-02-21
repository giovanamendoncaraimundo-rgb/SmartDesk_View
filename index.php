<?php
// Inclua seu arquivo de conexão
include 'conexao.php';

// ===================================
// 1. FUNÇÃO DE APOIO
// ===================================
// Garante classes CSS válidas, removendo espaços e acentos.
function sanitize_class($text) {
    $text = strtolower($text);
    $text = str_replace(
        [' ', 'á', 'é', 'í', 'ó', 'ú', 'à', 'è', 'ì', 'ò', 'ù', 'ã', 'õ', 'ç', 'â', 'ê', 'î', 'ô', 'û'], 
        ['', 'a', 'e', 'i', 'o', 'u', 'a', 'e', 'i', 'o', 'u', 'a', 'o', 'c', 'a', 'e', 'i', 'o', 'u'], 
        $text
    );
    return $text;
}

// ===================================
// 2. CONSULTAS PARA OS CARDS VISUAIS
// ===================================
$sql_total = "SELECT COUNT(*) AS total FROM chamados";
$sql_pendente = "SELECT COUNT(*) AS pendente FROM chamados WHERE status = 'Pendente'";
$sql_andamento = "SELECT COUNT(*) AS andamento FROM chamados WHERE status = 'Em andamento'";
$sql_concluido = "SELECT COUNT(*) AS concluido FROM chamados WHERE status = 'Concluído'";
$sql_cancelado = "SELECT COUNT(*) AS cancelado FROM chamados WHERE status = 'Cancelado'";

$total = $conexao->query($sql_total)->fetch_assoc()['total'];
$pendente = $conexao->query($sql_pendente)->fetch_assoc()['pendente'];
$andamento = $conexao->query($sql_andamento)->fetch_assoc()['andamento'];
$concluido = $conexao->query($sql_concluido)->fetch_assoc()['concluido'];
$cancelado = $conexao->query($sql_cancelado)->fetch_assoc()['cancelado'];


// ===================================
// 3. CONSULTAS PARA AS NOVAS TABELAS E GERAL
// ===================================

// Query base para todas as tabelas
$sql_chamados_base = "
    SELECT 
        c.id, c.titulo, c.status, c.data_abertura,
        t.nome AS tecnico_nome, cat.nome AS categoria_nome, p.nome AS prioridade_nome
    FROM 
        chamados c
    INNER JOIN tecnicos t ON c.tecnico_id = t.id
    INNER JOIN categorias cat ON c.categoria_id = cat.id
    INNER JOIN prioridades p ON c.prioridade_id = p.id
";

// Consulta Geral (Todos)
$sql_chamados_geral = $sql_chamados_base . " ORDER BY c.data_abertura DESC";
$resultado_chamados_geral = $conexao->query($sql_chamados_geral);


// Consulta Chamados Pendentes (Tabela específica)
$sql_chamados_pendentes = $sql_chamados_base . " WHERE c.status = 'Pendente' ORDER BY c.data_abertura DESC";
$resultado_chamados_pendentes = $conexao->query($sql_chamados_pendentes);


// Consulta Chamados Em Andamento (Tabela específica)
$sql_chamados_andamento = $sql_chamados_base . " WHERE c.status = 'Em andamento' ORDER BY c.data_abertura DESC";
$resultado_chamados_andamento = $conexao->query($sql_chamados_andamento);


// ===================================
// 4. CONSULTAS PARA OS GRÁFICOS
// ===================================

// Gráfico de Pizza (Status dos Chamados)
$sql_status_chart = "SELECT status, COUNT(*) AS contagem FROM chamados GROUP BY status";
$res_status_chart = $conexao->query($sql_status_chart);
$status_labels = [];
$status_data = [];
while ($row = $res_status_chart->fetch_assoc()) {
    $status_labels[] = $row['status'];
    $status_data[] = $row['contagem'];
}

// Gráfico de Barras (Chamados por Categoria)
$sql_categoria_chart = "
    SELECT 
        cat.nome AS categoria, COUNT(c.id) AS contagem 
    FROM 
        chamados c
    JOIN categorias cat ON c.categoria_id = cat.id
    GROUP BY cat.nome 
    ORDER BY contagem DESC
";
$res_categoria_chart = $conexao->query($sql_categoria_chart);
$categoria_labels = [];
$categoria_data = [];
while ($row = $res_categoria_chart->fetch_assoc()) {
    $categoria_labels[] = $row['categoria'];
    $categoria_data[] = $row['contagem'];
}

$conexao->close();

// Função que renderiza o corpo da tabela para evitar repetição (utiliza a função sanitize_class globalmente)
function render_table_body($resultado) {
    if ($resultado->num_rows > 0):
        while($row = $resultado->fetch_assoc()):
            // Lógica para aplicar a classe de tachado na linha
            $linha_class = '';
            if ($row['status'] == 'Cancelado') {
                $linha_class = 'linha-cancelada';
            } elseif ($row['status'] == 'Concluído') {
                $linha_class = 'linha-concluida';
            }
            
            // Chamando a função global para gerar as classes sem acento/espaço
            $status_class = 'status-' . sanitize_class($row['status']);
            $prioridade_class = 'prioridade-' . sanitize_class($row['prioridade_nome']);
            ?>
            <tr class="<?php echo $linha_class; ?>">
                <td><?php echo $row['id']; ?></td>
                <td><?php echo $row['titulo']; ?></td>
                <td><?php echo $row['tecnico_nome']; ?></td>
                <td><?php echo $row['categoria_nome']; ?></td>
                <td class="<?php echo $status_class; ?>">
                    <?php echo $row['status']; ?>
                </td>
                <td class="<?php echo $prioridade_class; ?>">
                    <?php echo $row['prioridade_nome']; ?>
                </td>
                <td><?php echo date('d/m/Y H:i', strtotime($row['data_abertura'])); ?></td>
            </tr>
        <?php endwhile;
    else: ?>
        <tr><td colspan="7">Nenhum chamado encontrado.</td></tr>
    <?php endif;
}

?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help Desk - Dashboard Completo</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Habilita a rolagem suave ao clicar nos links de âncora */
        html {
            scroll-behavior: smooth;
        }
    </style>
</head>
<body>

    <header>
        <h1>💻 Help Desk | Dashboard</h1>
    </header>

    <main class="container">
        <section class="cards-section grid-3">
            <a href="#tabela-geral" class="card-link"> 
                <div class="card card-total">
                    <span class="card-title">TOTAL DE CHAMADOS</span>
                    <span class="card-number"><?php echo $total; ?></span>
                </div>
            </a>
            
            <a href="#tabela-pendentes" class="card-link"> 
                <div class="card card-pendente">
                    <span class="card-title">PENDENTES</span>
                    <span class="card-number"><?php echo $pendente; ?></span>
                </div>
            </a>
            
            <a href="#tabela-andamento" class="card-link"> 
                <div class="card card-andamento">
                    <span class="card-title">EM ANDAMENTO</span>
                    <span class="card-number"><?php echo $andamento; ?></span>
                </div>
            </a>
        </section>

        <section class="cards-section grid-2">
            <div class="card card-concluido">
                <span class="card-title">CONCLUÍDOS</span>
                <span class="card-number"><?php echo $concluido; ?></span>
            </div>
            <div class="card card-cancelado">
                <span class="card-title">CANCELADOS</span>
                <span class="card-number"><?php echo $cancelado; ?></span>
            </div>
        </section>

        <hr>

        <section class="charts-section">
            <h2>📈 Indicadores e Gráficos</h2>
            <div class="charts-container">
                <div class="card chart-card">
                    <h3>Status dos Chamados (Pizza)</h3>
                    <canvas id="statusChart"></canvas>
                </div>
                <div class="card chart-card">
                    <h3>Chamados por Categoria (Barras)</h3>
                    <canvas id="categoriaChart"></canvas>
                </div>
            </div>
        </section>

        <hr>

        <section class="table-section" id="tabela-pendentes">
            <h2>🟡 Tabela de Chamados **Pendentes**</h2>
            <div class="card table-card">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th><th>Título</th><th>Técnico</th><th>Categoria</th><th>Status</th><th>Prioridade</th><th>Data de Abertura</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php render_table_body($resultado_chamados_pendentes); ?>
                    </tbody>
                </table>
            </div>
        </section>
        
        <hr>

        <section class="table-section" id="tabela-andamento">
            <h2>🔵 Tabela de Chamados **Em Andamento**</h2>
            <div class="card table-card">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th><th>Título</th><th>Técnico</th><th>Categoria</th><th>Status</th><th>Prioridade</th><th>Data de Abertura</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php render_table_body($resultado_chamados_andamento); ?>
                    </tbody>
                </table>
            </div>
        </section>

        <hr>
        
        <section class="table-section" id="tabela-geral">
            <h2>📝 Tabela de **Todos os Chamados**</h2>
            <div class="card table-card">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th><th>Título</th><th>Técnico</th><th>Categoria</th><th>Status</th><th>Prioridade</th><th>Data de Abertura</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php render_table_body($resultado_chamados_geral); ?>
                    </tbody>
                </table>
            </div>
        </section>
        
    </main>

    <footer>
        <p>&copy; 2025 Help Desk - Desenvolvido por GIOVANA MENDONÇA RAIMUNDO.</p>
    </footer>

    <script>
        // ... (Seu código JavaScript para os gráficos continua aqui)
        const statusLabels = <?php echo json_encode($status_labels); ?>;
        const statusData = <?php echo json_encode($status_data); ?>;
        const categoriaLabels = <?php echo json_encode($categoria_labels); ?>;
        const categoriaData = <?php echo json_encode($categoria_data); ?>;

        const colors = [
            '#007bff', '#28a745', '#ffc107', '#dc3545', 
            '#6f42c1', '#17a2b8', '#fd7e14'
        ];

        // --- Gráfico de Pizza (Status) ---
        new Chart(document.getElementById('statusChart'), {
            type: 'pie',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusData,
                    backgroundColor: ['#ffc107', '#17a2b8', '#28a745', '#dc3545'], 
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' },
                    title: { display: false }
                }
            }
        });

        // --- Gráfico de Barras (Categoria) ---
        new Chart(document.getElementById('categoriaChart'), {
            type: 'bar',
            data: {
                labels: categoriaLabels,
                datasets: [{
                    label: 'Número de Chamados',
                    data: categoriaData,
                    backgroundColor: colors.slice(0, categoriaData.length),
                    borderColor: colors.slice(0, categoriaData.length).map(c => c.replace('0.2', '1')),
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                scales: { y: { beginAtZero: true } },
                plugins: { legend: { display: false } }
            }
        });
    </script>
</body>
</html>