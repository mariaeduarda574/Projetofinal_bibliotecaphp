
<?php
session_start();

require __DIR__ . '/../conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../livros/listar.php');
    exit;
}

$usuario_id = (int) $_SESSION['usuario_id'];
$livro_id = filter_input(INPUT_POST, 'livro_id', FILTER_VALIDATE_INT);

if (!$livro_id || $livro_id <= 0) {
    $_SESSION['mensagem'] = 'Livro inválido.';
    $_SESSION['tipo_mensagem'] = 'error';
    header('Location: ../livros/listar.php');
    exit;
}

// Inicia uma transação
mysqli_begin_transaction($conexao);

try {

    // Bloqueia o registro do livro durante a operação
    $sql = "SELECT quantidade FROM livros WHERE id = ? FOR UPDATE";
    $stmt = mysqli_prepare($conexao, $sql);

    if (!$stmt) {
        throw new Exception('Erro ao consultar o livro.');
    }

    mysqli_stmt_bind_param($stmt, 'i', $livro_id);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);
    $livro = mysqli_fetch_assoc($resultado);

    mysqli_stmt_close($stmt);

    if (!$livro) {
        throw new Exception('Livro não encontrado.');
    }

    if ((int) $livro['quantidade'] <= 0) {
        throw new Exception('Esse livro não possui exemplares disponíveis.');
    }

    // Diminui a quantidade em um exemplar
    $sql = "UPDATE livros
            SET quantidade = quantidade - 1
            WHERE id = ? AND quantidade > 0";

    $stmt = mysqli_prepare($conexao, $sql);

    if (!$stmt) {
        throw new Exception('Erro ao atualizar o estoque.');
    }

    mysqli_stmt_bind_param($stmt, 'i', $livro_id);
    mysqli_stmt_execute($stmt);

    if (mysqli_stmt_affected_rows($stmt) !== 1) {
        mysqli_stmt_close($stmt);
        throw new Exception('Não foi possível atualizar a quantidade.');
    }

    mysqli_stmt_close($stmt);

    // Registra o empréstimo na tabela de reservas
    $sql = "INSERT INTO reservas (usuario_id, livro_id)
            VALUES (?, ?)";

    $stmt = mysqli_prepare($conexao, $sql);

    if (!$stmt) {
        throw new Exception('Erro ao preparar o empréstimo.');
    }

    mysqli_stmt_bind_param($stmt, 'ii', $usuario_id, $livro_id);

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        throw new Exception('Erro ao registrar o empréstimo.');
    }

    mysqli_stmt_close($stmt);

    // Confirma as duas operações
    mysqli_commit($conexao);

    $_SESSION['mensagem'] = 'Empréstimo realizado com sucesso!';
    $_SESSION['tipo_mensagem'] = 'success';

} catch (Exception $e) {

    // Desfaz tudo se alguma etapa falhar
    mysqli_rollback($conexao);

    $_SESSION['mensagem'] = $e->getMessage();
    $_SESSION['tipo_mensagem'] = 'error';
}

header('Location: ../reservas/listar.php');
exit;
?>
