<?php
session_start();

// Verificar se está logado - REDIRECIONA PARA LOGIN SE NÃO ESTIVER
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

require_once 'conexao.php';

$mensagem = '';
$tipo_mensagem = '';

// Adicionar nova notícia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'adicionar') {
    $titulo = trim($_POST['titulo'] ?? '');
    $noticia = trim($_POST['noticia'] ?? '');
    $imagem = trim($_POST['imagem'] ?? '');
    $autor = $_SESSION['usuario_id'];
    
    if (empty($titulo) || empty($noticia)) {
        $mensagem = 'Preencha todos os campos obrigatórios.';
        $tipo_mensagem = 'erro';
    } else {
        $stmt = $pdo->prepare("INSERT INTO noticias (titulo, noticia, imagem, autor, data) VALUES (?, ?, ?, ?, NOW())");
        if ($stmt->execute([$titulo, $noticia, $imagem, $autor])) {
            $mensagem = 'Notícia publicada com sucesso!';
            $tipo_mensagem = 'sucesso';
            header('refresh:1');
        } else {
            $mensagem = 'Erro ao publicar notícia.';
            $tipo_mensagem = 'erro';
        }
    }
}

// Excluir notícia
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'excluir') {
    $id_noticia = $_POST['id_noticia'] ?? 0;
    $stmt = $pdo->prepare("SELECT autor FROM noticias WHERE id = ?");
    $stmt->execute([$id_noticia]);
    $noticia = $stmt->fetch();
    
    if ($noticia && $noticia['autor'] == $_SESSION['usuario_id']) {
        $stmt = $pdo->prepare("DELETE FROM noticias WHERE id = ?");
        $stmt->execute([$id_noticia]);
        $mensagem = 'Notícia excluída com sucesso!';
        $tipo_mensagem = 'sucesso';
        header('refresh:1');
    }
}

// Buscar notícias
$stmt = $pdo->prepare("SELECT n.*, u.nome as autor_nome FROM noticias n INNER JOIN usuarios u ON n.autor = u.id ORDER BY n.data DESC");
$stmt->execute();
$noticias = $stmt->fetchAll();

// Estatísticas
$total_noticias = $pdo->query("SELECT COUNT(*) as total FROM noticias")->fetch()['total'];
$total_usuarios = $pdo->query("SELECT COUNT(*) as total FROM usuarios")->fetch()['total'];
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - EcoFinanças</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar">
        <div class="navbar-brand">
            <i class="fas fa-wallet"></i>
            EcoFinanças
        </div>
        <div class="navbar-info">
            <span class="usuario-nome">
                <i class="fas fa-user-circle"></i>
                <?= htmlspecialchars($_SESSION['usuario_nome']) ?>
            </span>
            <a href="logout.php" class="btn btn-ghost btn-sm">
                <i class="fas fa-sign-out-alt"></i>
                Sair
            </a>
        </div>
    </nav>

    <!-- Container Principal -->
    <div class="dashboard-container">
        <!-- Cards de Estatísticas -->
        <div class="stats-grid">
            <div class="stat-card animate-fadeIn">
                <div class="stat-icon" style="background: linear-gradient(135deg, #66bb6a, #43a047);">
                    <i class="fas fa-newspaper"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $total_noticias ?></h3>
                    <p>Notícias Publicadas</p>
                </div>
            </div>
            <div class="stat-card animate-fadeIn" style="animation-delay: 0.1s;">
                <div class="stat-icon" style="background: linear-gradient(135deg, #42a5f5, #1e88e5);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $total_usuarios ?></h3>
                    <p>Usuários Cadastrados</p>
                </div>
            </div>
            <div class="stat-card animate-fadeIn" style="animation-delay: 0.2s;">
                <div class="stat-icon" style="background: linear-gradient(135deg, #ffa726, #fb8c00);">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-info">
                    <h3><?= count($noticias) ?></h3>
                    <p>Notícias Recentes</p>
                </div>
            </div>
        </div>

        <!-- Formulário de Nova Notícia -->
        <div class="card animate-scaleIn" style="margin-bottom: 2rem;">
            <div class="card-header">
                <span><i class="fas fa-plus-circle"></i> Nova Notícia</span>
            </div>
            <div class="card-body">
                <?php if ($mensagem): ?>
                    <div class="alert alert-<?= $tipo_mensagem ?>">
                        <i class="fas fa-<?= $tipo_mensagem === 'sucesso' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                        <span><?= htmlspecialchars($mensagem) ?></span>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="noticia-form">
                    <div class="form-row">
                        <div class="form-group" style="flex: 2;">
                            <label for="titulo" class="form-label">
                                <i class="fas fa-heading"></i> Título *
                            </label>
                            <input type="text" id="titulo" name="titulo" class="form-control" 
                                placeholder="Digite o título da notícia" required>
                        </div>
                        <div class="form-group" style="flex: 1;">
                            <label for="imagem" class="form-label">
                                <i class="fas fa-image"></i> URL da Imagem
                            </label>
                            <input type="url" id="imagem" name="imagem" class="form-control" placeholder="https://...">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="noticia" class="form-label">
                            <i class="fas fa-align-left"></i> Conteúdo *
                        </label>
                        <textarea id="noticia" name="noticia" class="form-control" 
                            placeholder="Escreva o conteúdo da notícia..." rows="4" required></textarea>
                    </div>
                    <div class="form-actions">
                        <button type="submit" name="acao" value="adicionar" class="btn btn-success">
                            <i class="fas fa-paper-plane"></i> Publicar Notícia
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Lista de Notícias -->
        <div class="card animate-scaleIn">
            <div class="card-header">
                <span><i class="fas fa-list"></i> Últimas Notícias</span>
                <span class="badge"><?= count($noticias) ?> notícias</span>
            </div>
            <div class="card-body">
                <?php if (empty($noticias)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>Nenhuma notícia publicada</h3>
                        <p>Seja o primeiro a compartilhar uma notícia!</p>
                    </div>
                <?php else: ?>
                    <div class="noticias-grid">
                        <?php foreach ($noticias as $noticia): ?>
                            <div class="noticia-card">
                                <?php if ($noticia['imagem']): ?>
                                    <div class="noticia-imagem">
                                        <img src="<?= htmlspecialchars($noticia['imagem']) ?>" 
                                            alt="<?= htmlspecialchars($noticia['titulo']) ?>" 
                                            onerror="this.style.display='none'">
                                    </div>
                                <?php endif; ?>
                                <div class="noticia-conteudo">
                                    <div class="noticia-header">
                                        <h3 class="noticia-titulo"><?= htmlspecialchars($noticia['titulo']) ?></h3>
                                        <div class="noticia-meta">
                                            <span class="noticia-autor">
                                                <i class="fas fa-user"></i>
                                                <?= htmlspecialchars($noticia['autor_nome']) ?>
                                            </span>
                                            <span class="noticia-data">
                                                <i class="fas fa-calendar"></i>
                                                <?= date('d/m/Y H:i', strtotime($noticia['data'])) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <p class="noticia-texto"><?= nl2br(htmlspecialchars($noticia['noticia'])) ?></p>
                                    <div class="noticia-footer">
                                        <?php if ($noticia['autor'] == $_SESSION['usuario_id']): ?>
                                            <form method="POST" action="" style="display: inline;" 
                                                onsubmit="return confirm('Tem certeza que deseja excluir esta notícia?')">
                                                <input type="hidden" name="acao" value="excluir">
                                                <input type="hidden" name="id_noticia" value="<?= $noticia['id'] ?>">
                                                <button type="submit" class="btn btn-ghost btn-sm text-error">
                                                    <i class="fas fa-trash"></i> Excluir
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        const textarea = document.getElementById('noticia');
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = this.scrollHeight + 'px';
        });
        // Atualização automática a cada 30 segundos
        setInterval(function() { location.reload(); }, 30000);
    </script>
</body>
</html>