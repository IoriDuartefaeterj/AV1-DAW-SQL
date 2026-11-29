<?php
require_once 'dados.php';

function montarPerguntaCompleta(array $row, PDO $pdo): array {
    $pergunta = [
        'id' => (int)$row['id'],
        'tipo' => $row['tipo'],
        'enunciado' => $row['enunciado'],
    ];

    if ($row['tipo'] === 'multipla_escolha') {
        $stmt = $pdo->prepare('
            SELECT ordem, texto, correta
            FROM opcoes_pergunta
            WHERE pergunta_id = :id
            ORDER BY ordem ASC
        ');
        $stmt->execute([':id' => (int)$row['id']]);
        $opcoesRows = $stmt->fetchAll();

        $opcoes = [];
        $correta = 0;
        foreach ($opcoesRows as $i => $op) {
            $opcoes[] = $op['texto'];
            if ((int)$op['correta'] === 1) {
                $correta = $i;
            }
        }

        $pergunta['opcoes'] = $opcoes;
        $pergunta['correta'] = $correta;
    } else {
        $pergunta['resposta_texto'] = $row['resposta_texto'] ?? '';
    }

    return $pergunta;
}

function listarTodasPerguntas(PDO $pdo): array {
    $rows = $pdo->query('SELECT id, tipo, enunciado, resposta_texto FROM perguntas ORDER BY id ASC')->fetchAll();
    return array_map(fn($r) => montarPerguntaCompleta($r, $pdo), $rows);
}

try {
    $pdo = getConexao();
    $metodo = $_SERVER['REQUEST_METHOD'];

    if ($metodo === 'GET') {
        if (isset($_GET['id']) && $_GET['id'] !== '') {
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare('SELECT id, tipo, enunciado, resposta_texto FROM perguntas WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();

            if (!$row) {
                responderJson(['erro' => 'Pergunta não encontrada.'], 404);
            }

            responderJson(['pergunta' => montarPerguntaCompleta($row, $pdo)]);
        }

        responderJson(['perguntas' => listarTodasPerguntas($pdo)]);
    }

    if ($metodo === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = $_POST;
        }

        $acao = $input['acao'] ?? '';

        if ($acao === 'excluir') {
            $id = (int)($input['id'] ?? 0);
            $stmt = $pdo->prepare('DELETE FROM perguntas WHERE id = :id');
            $stmt->execute([':id' => $id]);

            if ($stmt->rowCount() === 0) {
                responderJson(['erro' => 'Pergunta não encontrada para exclusão.'], 404);
            }

            responderJson([
                'mensagem' => 'Pergunta e respostas excluídas com sucesso!',
                'perguntas' => listarTodasPerguntas($pdo),
            ]);
        }

        $tipo = $input['tipo'] ?? 'multipla_escolha';
        $enunciado = trim($input['enunciado'] ?? '');

        if (!in_array($tipo, ['multipla_escolha', 'texto'], true)) {
            responderJson(['erro' => 'Tipo de pergunta inválido.'], 400);
        }

        if ($enunciado === '') {
            responderJson(['erro' => 'O enunciado é obrigatório.'], 400);
        }

        $opcoes = [];
        $correta = 0;
        $respostaTexto = null;

        if ($tipo === 'multipla_escolha') {
            $opcoes = array_values(array_map('trim', $input['opcoes'] ?? []));
            $correta = (int)($input['correta'] ?? 0);

            if (count($opcoes) < 2 || in_array('', $opcoes, true)) {
                responderJson(['erro' => 'Preencha todas as opções de múltipla escolha.'], 400);
            }
            if ($correta < 0 || $correta >= count($opcoes)) {
                $correta = 0;
            }
        } else {
            $respostaTexto = trim($input['resposta_texto'] ?? '');
            if ($respostaTexto === '') {
                responderJson(['erro' => 'A resposta esperada de texto é obrigatória.'], 400);
            }
        }

        if ($acao === 'criar') {
            $pdo->beginTransaction();
            try {
                $stmtP = $pdo->prepare('
                    INSERT INTO perguntas (tipo, enunciado, resposta_texto)
                    VALUES (:tipo, :enunciado, :resposta_texto)
                ');
                $stmtP->execute([
                    ':tipo' => $tipo,
                    ':enunciado' => $enunciado,
                    ':resposta_texto' => $respostaTexto,
                ]);
                $novoId = (int)$pdo->lastInsertId();

                if ($tipo === 'multipla_escolha') {
                    $stmtO = $pdo->prepare('
                        INSERT INTO opcoes_pergunta (pergunta_id, ordem, texto, correta)
                        VALUES (:pergunta_id, :ordem, :texto, :correta)
                    ');
                    foreach ($opcoes as $idx => $textoOpcao) {
                        $stmtO->execute([
                            ':pergunta_id' => $novoId,
                            ':ordem' => $idx,
                            ':texto' => $textoOpcao,
                            ':correta' => ($idx === $correta) ? 1 : 0,
                        ]);
                    }
                }

                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }

            responderJson([
                'mensagem' => 'Pergunta criada com sucesso!',
                'id' => $novoId,
                'perguntas' => listarTodasPerguntas($pdo),
            ], 201);
        }

        if ($acao === 'editar') {
            $id = (int)($input['id'] ?? 0);

            $stmtCheck = $pdo->prepare('SELECT id FROM perguntas WHERE id = :id');
            $stmtCheck->execute([':id' => $id]);
            if (!$stmtCheck->fetch()) {
                responderJson(['erro' => 'Pergunta não encontrada para edição.'], 404);
            }

            $pdo->beginTransaction();
            try {
                $stmtU = $pdo->prepare('
                    UPDATE perguntas
                    SET tipo = :tipo, enunciado = :enunciado, resposta_texto = :resposta_texto
                    WHERE id = :id
                ');
                $stmtU->execute([
                    ':tipo' => $tipo,
                    ':enunciado' => $enunciado,
                    ':resposta_texto' => $respostaTexto,
                    ':id' => $id,
                ]);

                $stmtDel = $pdo->prepare('DELETE FROM opcoes_pergunta WHERE pergunta_id = :pergunta_id');
                $stmtDel->execute([':pergunta_id' => $id]);

                if ($tipo === 'multipla_escolha') {
                    $stmtO = $pdo->prepare('
                        INSERT INTO opcoes_pergunta (pergunta_id, ordem, texto, correta)
                        VALUES (:pergunta_id, :ordem, :texto, :correta)
                    ');
                    foreach ($opcoes as $idx => $textoOpcao) {
                        $stmtO->execute([
                            ':pergunta_id' => $id,
                            ':ordem' => $idx,
                            ':texto' => $textoOpcao,
                            ':correta' => ($idx === $correta) ? 1 : 0,
                        ]);
                    }
                }

                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }

            responderJson([
                'mensagem' => 'Pergunta atualizada com sucesso!',
                'perguntas' => listarTodasPerguntas($pdo),
            ]);
        }

        responderJson(['erro' => 'Ação inválida.'], 400);
    }

    responderJson(['erro' => 'Método não permitido.'], 405);
} catch (Throwable $e) {
    responderJson(['erro' => 'Erro no banco de dados: ' . $e->getMessage()], 500);
}
