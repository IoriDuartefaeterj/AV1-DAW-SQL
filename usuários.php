<?php
require_once 'dados.php';

function listarTodosUsuarios(PDO $pdo): array {
    return $pdo->query('SELECT id, nome, email FROM usuários ORDER BY id ASC')->fetchAll();
}

try {
    $pdo = getConexao();
    $metodo = $_SERVER['REQUEST_METHOD'];

    if ($metodo === 'GET') {
        if (isset($_GET['id']) && $_GET['id'] !== '') {
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare('SELECT id, nome, email FROM usuários WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $usuario = $stmt->fetch();

            if (!$usuario) {
                responderJson(['erro' => 'Usuário não encontrado.'], 404);
            }

            responderJson(['usuário' => $usuario]);
        }

        responderJson(['usuários' => listarTodosUsuarios($pdo)]);
    }

    if ($metodo === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        $acao = $input['acao'] ?? '';

        if ($acao === 'excluir') {
            $id = (int)($input['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM usuários WHERE id = :id');
            $stmt->execute([':id' => $id]);

            if ($stmt->rowCount() === 0) {
                responderJson(['erro' => 'Usuário não encontrado para exclusão.'], 404);
            }

            responderJson([
                'mensagem' => 'Usuário excluído com sucesso!',
                'usuarios' => listarTodosUsuarios($pdo),
            ]);
        }

        $nome = trim($input['nome'] ?? '');
        $email = trim($input['email'] ?? '');

        if ($nome === '' || $email === '') {
            responderJson(['erro' => 'Nome e e-mail são obrigatórios.'], 400);
        }

        if ($acao === 'criar') {
            $stmt = $pdo->prepare('INSERT INTO usuários (nome, email) VALUES (:nome, :email)');
            $stmt->execute([
                ':nome' => $nome,
                ':email' => $email,
            ]);

            responderJson([
                'mensagem' => 'Usuário cadastrado com sucesso!',
                'id' => (int)$pdo->lastInsertId(),
                'usuários' => listarTodosUsuarios($pdo),
            ], 201);
        }

        if ($acao === 'editar') {
            $id = (int)($input['id'] ?? 0);
            $stmt = $pdo->prepare('UPDATE usuários SET nome = :nome, email = :email WHERE id = :id');
            $stmt->execute([
                ':nome' => $nome,
                ':email' => $email,
                ':id' => $id,
            ]);

            if ($stmt->rowCount() === 0) {
                responderJson(['erro' => 'Usuário não encontrado para edição.'], 404);
            }

            responderJson([
                'mensagem' => 'Usuário atualizado com sucesso!',
                'usuarios' => listarTodosUsuarios($pdo),
            ]);
        }

        responderJson(['erro' => 'Ação inválida.'], 400);
    }

    responderJson(['erro' => 'Método não permitido.'], 405);
} catch (Throwable $e) {
    responderJson(['erro' => 'Erro no banco de dados: ' . $e->getMessage()], 500);
}
