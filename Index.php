<?php
// config.php - Configurações do sistema
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configurações do banco - ALTERE ESTES VALORES!
define('DB_HOST', 'localhost');
define('DB_NAME', 'shivmodd_fucku');
define('DB_USER', 'root');
define('DB_PASS', '');
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/');

session_start();

// Conexão com banco de dados
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Erro de conexão: " . $e->getMessage());
}

// Funções auxiliares
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['a_level']) && $_SESSION['a_level'] >= 99;
}

function redirect($url) {
    header("Location: " . $url);
    exit;
}

// Roteamento
$page = isset($_GET['page']) ? $_GET['page'] : 'login';
$action = isset($_GET['action']) ? $_GET['action'] : '';

// Logout
if (isset($_GET['logout'])) {
    session_destroy();
    redirect('?page=login');
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Painel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: Arial, sans-serif; }
        body { background: #f4f4f4; }
        
        /* Login */
        .login-container { max-width: 400px; margin: 50px auto; padding: 20px; background: white; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .login-container h2 { text-align: center; margin-bottom: 20px; color: #333; }
        .login-container input { width: 100%; padding: 12px; margin: 8px 0; border: 1px solid #ddd; border-radius: 4px; font-size: 16px; }
        .login-container button { width: 100%; padding: 12px; background: #007bff; color: white; border: none; border-radius: 4px; font-size: 16px; cursor: pointer; margin-top: 10px; }
        .login-container button:hover { background: #0056b3; }
        
        /* Mensagens */
        .error { background: #f8d7da; color: #721c24; padding: 10px; border-radius: 4px; margin-bottom: 15px; border: 1px solid #f5c6cb; }
        .success { background: #d4edda; color: #155724; padding: 10px; border-radius: 4px; margin-bottom: 15px; border: 1px solid #c3e6cb; }
        
        /* Header */
        .header { background: #2c3e50; color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
        .user-info { display: flex; align-items: center; gap: 15px; }
        .user-info a { color: white; text-decoration: none; padding: 8px 15px; background: #e74c3c; border-radius: 4px; }
        
        /* Conteúdo */
        .container { padding: 20px; max-width: 1200px; margin: 0 auto; }
        .section { background: white; padding: 20px; margin: 20px 0; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        
        /* Tabelas */
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table, th, td { border: 1px solid #ddd; }
        th, td { padding: 12px; text-align: left; }
        th { background: #f8f9fa; }
        
        /* Produtos */
        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px; margin-top: 15px; }
        .product-card { border: 1px solid #ddd; padding: 15px; border-radius: 8px; text-align: center; }
        .product-card img { max-width: 100px; height: auto; border-radius: 4px; margin-bottom: 10px; }
        
        /* Botões */
        .btn { display: inline-block; padding: 10px 15px; background: #27ae60; color: white; text-decoration: none; border-radius: 4px; margin-top: 10px; }
        .btn-admin { background: #e74c3c; color: white; padding: 12px 20px; text-decoration: none; border-radius: 4px; display: inline-block; }
        
        /* Forms */
        form { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
        form input { padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        form button { padding: 8px 15px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
    </style>
</head>
<body>
    <?php
    // Página de Login
    if ($page == 'login' && !isLoggedIn()):
        if ($_POST) {
            $name = trim($_POST['name']);
            $password = trim($_POST['password']);
            
            if (!empty($name) && !empty($password)) {
                $passwordHash = hash('sha256', $password);
                
                try {
                    $sql = $pdo->prepare("SELECT * FROM account_login WHERE name = ? AND password = ?");
                    $sql->execute([$name, $passwordHash]);
                    $user = $sql->fetch();
                    
                    if ($user) {
                        if ($user['ban'] == 1) {
                            $error = "Usuário banido! Motivo: " . ($user['motivo_ban'] ?? 'Não especificado');
                        } else {
                            $_SESSION['user_id'] = $user['id'];
                            $_SESSION['user_name'] = $user['name'];
                            $_SESSION['a_level'] = $user['a_level'];
                            $_SESSION['user_credits'] = $user['credits'];
                            redirect('?page=dashboard');
                        }
                    } else {
                        $error = "Usuário ou senha inválidos!";
                    }
                } catch(PDOException $e) {
                    $error = "Erro no sistema: " . $e->getMessage();
                }
            } else {
                $error = "Preencha todos os campos!";
            }
        }
    ?>
    <div class="login-container">
        <h2>Login do Sistema</h2>
        <?php if(isset($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="text" name="name" placeholder="Usuário" required value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
            <input type="password" name="password" placeholder="Senha" required>
            <button type="submit">Entrar</button>
        </form>
        <div style="margin-top: 15px; font-size: 12px; color: #666; text-align: center;">
            <strong>Teste:</strong> Horusmod/0987 (Admin) ou Shiva/0987 (User)
        </div>
    </div>

    <?php
    // Dashboard
    elseif ($page == 'dashboard' && isLoggedIn()):
        $user_id = $_SESSION['user_id'];
        
        try {
            // Carregar dados do usuário
            $sql_user = $pdo->prepare("SELECT * FROM account_login WHERE id = ?");
            $sql_user->execute([$user_id]);
            $user = $sql_user->fetch();
            
            // Carregar tokens do usuário
            $tokens = $pdo->prepare("SELECT * FROM tokens WHERE Username = ?");
            $tokens->execute([$user['name']]);
            $user_tokens = $tokens->fetchAll();
            
            // Carregar produtos
            $products = $pdo->query("SELECT * FROM products WHERE status = 'ON'")->fetchAll();
            
        } catch(PDOException $e) {
            $error = "Erro ao carregar dados: " . $e->getMessage();
        }
    ?>
    <div class="header">
        <h1>Bem-vindo, <?php echo htmlspecialchars($user['name']); ?></h1>
        <div class="user-info">
            <span>Créditos: <?php echo number_format($user['credits']); ?></span>
            <a href="?logout=true">Sair</a>
        </div>
    </div>

    <div class="container">
        <?php if(isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="section">
            <h2>Meus Tokens</h2>
            <?php if(empty($user_tokens)): ?>
                <p>Nenhum token encontrado.</p>
            <?php else: ?>
                <table>
                    <tr>
                        <th>Usuário</th>
                        <th>Data Início</th>
                        <th>Data Fim</th>
                        <th>Dias Restantes</th>
                        <th>Status</th>
                    </tr>
                    <?php foreach($user_tokens as $token): 
                        $endDate = new DateTime($token['EndDate']);
                        $now = new DateTime();
                        $daysLeft = $now->diff($endDate)->format('%a');
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($token['Username']); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($token['StartDate'])); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($token['EndDate'])); ?></td>
                        <td><?php echo $daysLeft; ?> dias</td>
                        <td>
                            <?php if($token['ban'] == 1): ?>
                                <span style="color: red;">Banido</span>
                            <?php elseif($token['pause'] == 1): ?>
                                <span style="color: orange;">Pausado</span>
                            <?php else: ?>
                                <span style="color: green;">Ativo</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>

        <div class="section">
            <h2>Produtos Disponíveis</h2>
            <div class="products-grid">
                <?php foreach($products as $product): ?>
                <div class="product-card">
                    <img src="<?php echo htmlspecialchars($product['img']); ?>" 
                         alt="<?php echo htmlspecialchars($product['gamename']); ?>"
                         onerror="this.src='https://via.placeholder.com/100?text=Image'">
                    <h3><?php echo htmlspecialchars($product['gamename']); ?></h3>
                    <p>Versão: <?php echo htmlspecialchars($product['version']); ?></p>
                    <p>Modo: <?php echo htmlspecialchars($product['mode']); ?></p>
                    <p>Atualizado: <?php echo date('d/m/Y', strtotime($product['last_update'])); ?></p>
                    <a href="<?php echo htmlspecialchars($product['download']); ?>" class="btn" target="_blank">Download</a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if(isAdmin()): ?>
        <div class="section">
            <a href="?page=admin" class="btn-admin">Painel Administrativo</a>
        </div>
        <?php endif; ?>
    </div>

    <?php
    // Painel Admin
    elseif ($page == 'admin' && isAdmin()):
        // Ações administrativas
        if ($_POST) {
            if (isset($_POST['add_credits'])) {
                $user_id = intval($_POST['user_id']);
                $credits = intval($_POST['credits']);
                
                if ($credits > 0) {
                    try {
                        $sql = $pdo->prepare("UPDATE account_login SET credits = credits + ? WHERE id = ?");
                        $sql->execute([$credits, $user_id]);
                        
                        // Log da ação
                        $user_sql = $pdo->prepare("SELECT name FROM account_login WHERE id = ?");
                        $user_sql->execute([$user_id]);
                        $target_user = $user_sql->fetch();
                        
                        $log_sql = $pdo->prepare("INSERT INTO logs_admin (action, username, cliente, data, info_adicional) VALUES (?, ?, ?, NOW(), ?)");
                        $log_sql->execute([
                            'Creditos adicionados', 
                            $_SESSION['user_name'], 
                            $target_user['name'], 
                            "Quantidade: $credits"
                        ]);
                        
                        $success = "Créditos adicionados com sucesso!";
                    } catch(PDOException $e) {
                        $error = "Erro: " . $e->getMessage();
                    }
                }
            }
        }
        
        try {
            $users = $pdo->query("SELECT * FROM account_login ORDER BY id")->fetchAll();
            $logs = $pdo->query("SELECT * FROM logs_admin ORDER BY id DESC LIMIT 50")->fetchAll();
            $all_tokens = $pdo->query("SELECT * FROM tokens ORDER BY id DESC")->fetchAll();
        } catch(PDOException $e) {
            $error = "Erro ao carregar dados: " . $e->getMessage();
        }
    ?>
    <div class="header">
        <h1>Painel Administrativo</h1>
        <div class="user-info">
            <a href="?page=dashboard">Voltar</a>
            <a href="?logout=true">Sair</a>
        </div>
    </div>

    <div class="container">
        <?php if(isset($success)): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if(isset($error)): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="section">
            <h2>Gerenciar Usuários</h2>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>Email</th>
                    <th>Créditos</th>
                    <th>Nível</th>
                    <th>Status</th>
                    <th>Ações</th>
                </tr>
                <?php foreach($users as $user): ?>
                <tr>
                    <td><?php echo $user['id']; ?></td>
                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                    <td><?php echo number_format($user['credits']); ?></td>
                    <td><?php echo $user['a_level']; ?></td>
                    <td><?php echo ($user['ban'] == 1) ? 'Banido' : 'Ativo'; ?></td>
                    <td>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <input type="number" name="credits" placeholder="Créditos" min="1" required style="width: 100px;">
                            <button type="submit" name="add_credits">Adicionar</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <div class="section">
            <h2>Todos os Tokens</h2>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Usuário</th>
                    <th>Início</th>
                    <th>Fim</th>
                    <th>Vendedor</th>
                    <th>Status</th>
                </tr>
                <?php foreach($all_tokens as $token): ?>
                <tr>
                    <td><?php echo $token['id']; ?></td>
                    <td><?php echo htmlspecialchars($token['Username']); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($token['StartDate'])); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($token['EndDate'])); ?></td>
                    <td><?php echo htmlspecialchars($token['Vendedor']); ?></td>
                    <td>
                        <?php if($token['ban'] == 1): ?>
                            <span style="color: red;">Banido</span>
                        <?php elseif($token['pause'] == 1): ?>
                            <span style="color: orange;">Pausado</span>
                        <?php else: ?>
                            <span style="color: green;">Ativo</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <div class="section">
            <h2>Logs do Sistema</h2>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Ação</th>
                    <th>Usuário</th>
                    <th>Cliente</th>
                    <th>Data</th>
                    <th>Info</th>
                </tr>
                <?php foreach($logs as $log): ?>
                <tr>
                    <td><?php echo $log['id']; ?></td>
                    <td><?php echo htmlspecialchars($log['action']); ?></td>
                    <td><?php echo htmlspecialchars($log['username']); ?></td>
                    <td><?php echo htmlspecialchars($log['cliente']); ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($log['data'])); ?></td>
                    <td><?php echo htmlspecialchars($log['info_adicional']); ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    </div>

    <?php
    // Acesso negado
    else:
        if (!isLoggedIn()) {
            redirect('?page=login');
        } else {
            echo "<div class='error'>Acesso negado ou página não encontrada. <a href='?page=dashboard'>Voltar</a></div>";
        }
    endif;
    ?>
</body>
</html>