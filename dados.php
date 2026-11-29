<?php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'jogo');
define('DB_USER', 'root');
define('DB_PASS', ''); // Padrão do XAMPP é senha vazia

define('FILE_USUARIOS', __DIR__ . '/usuários.txt');
define('FILE_PERGUNTAS', __DIR__ . '/perguntas.txt');

function getConexao(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    migrarArquivosTxtSeNecessario($pdo);

    return $pdo;
}

function migrarArquivosTxtSeNecessario(PDO $pdo): void {
    $totalUsuarios = (int)$pdo->query('SELECT COUNT(*) FROM usuários')->fetchColumn();
    if ($totalUsuarios === 0 && file_exists(FILE_USUARIOS)) {
        $conteudo = trim((string)file_get_contents(FILE_USUARIOS));
        $usuarios = $conteudo !== '' ? (json_decode($conteudo, true) ?? []) : [];
        if (is_array($usuarios) && count($usuarios) > 0) {
            $stmt = $pdo->prepare('INSERT INTO usuários (nome, email) VALUES (:nome, :email)');
            foreach ($usuarios as $u) {
                if (!empty($u['nome']) && !empty($u['email'])) {
                    $stmt->execute([
                        ':nome' => (string)$u['nome'],
                        ':email' => (string)$u['email'],
                    ]);
                }
            }
        }
    }

    $totalPerguntas = (int)$pdo->query('SELECT COUNT(*) FROM perguntas')->fetchColumn();
    if ($totalPerguntas === 0 && file_exists(FILE_PERGUNTAS)) {
        $conteudo = trim((string)file_get_contents(FILE_PERGUNTAS));
        $perguntas = $conteudo !== '' ? (json_decode($conteudo, true) ?? []) : [];
        if (is_array($perguntas) && count($perguntas) > 0) {
            $pdo->beginTransaction();
            try {
                $stmtP = $pdo->prepare('
                    INSERT INTO perguntas (tipo, enunciado, resposta_texto)
                    VALUES (:tipo, :enunciado, :resposta_texto)
                ');
                $stmtO = $pdo->prepare('
                    INSERT INTO opcoes_pergunta (pergunta_id, ordem, texto, correta)
                    VALUES (:pergunta_id, :ordem, :texto, :correta)
                ');

                foreach ($perguntas as $p) {
                    $tipo = ($p['tipo'] ?? 'multipla_escolha') === 'texto' ? 'texto' : 'multipla_escolha';
                    $enunciado = trim((string)($p['enunciado'] ?? ''));
                    if ($enunciado === '') continue;

                    if ($tipo === 'texto') {
                        $stmtP->execute([
                            ':tipo' => 'texto',
                            ':enunciado' => $enunciado,
                            ':resposta_texto' => (string)($p['resposta_texto'] ?? ''),
                        ]);
                    } else {
                        $stmtP->execute([
                            ':tipo' => 'multipla_escolha',
                            ':enunciado' => $enunciado,
                            ':resposta_texto' => null,
                        ]);
                        $perguntaId = (int)$pdo->lastInsertId();
                        $opcoes = $p['opcoes'] ?? [];
                        $corretaIdx = (int)($p['correta'] ?? 0);

                        foreach (array_values($opcoes) as $idx => $textoOpcao) {
                            $stmtO->execute([
                                ':pergunta_id' => $perguntaId,
                                ':ordem' => $idx,
                                ':texto' => (string)$textoOpcao,
                                ':correta' => ($idx === $corretaIdx) ? 1 : 0,
                            ]);
                        }
                    }
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
            }
        }
    }
}

function responderJson($dados, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}
