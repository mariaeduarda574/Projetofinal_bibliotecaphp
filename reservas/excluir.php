
<?php
require __DIR__ . '/../livros/verifica_login.php';
require __DIR__ . '/../conexao.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: listar.php');
    exit;
}

$usuario_id = (int) $_SESSION['usuario_id'];
$reserva_id = filter_input(INPUT_POST, 'reserva_id', FILTER_VALIDATE_INT);

if (!$reserva_id || $reserva_id <= 0) {
    $_SESSION['mensagem'] = 'Empréstimo inválido.';
    $_SESSION['tipo_mensagem'] = 'error';
    header('Location: listar.php');
    exit;
}

mysqli_begin_transaction($conexao);

try {

    // Localiza o empréstimo e bloqueia o registro
    $sql = "SELECT livro_id
            FROM reservas
            WHERE id = ? AND usuario_id = ?
            FOR UPDATE";

    $stmt = mysqli_prepare($conexao, $sql);

    if (!$stmt) {
        throw new Exception('Erro ao consultar o empréstimo.');
    }

    mysqli_stmt_bind_param($stmt, 'ii', $reserva_id, $usuario_id);
    mysqli_stmt_execute($stmt);

    $resultado = mysqli_stmt_get_result($stmt);
    $reserva = mysqli_fetch_assoc($resultado);

    mysqli_stmt_close($stmt);

    if (!$reserva) {
        throw new Exception('Empréstimo não encontrado.');
    }

    $livro_id = (int) $reserva['livro_id'];

    // Remove o empréstimo
    $sql = "DELETE FROM reservas
            WHERE id = ? AND usuario_id = ?";

    $stmt = mysqli_prepare($conexao, $sql);

    if (!$stmt) {
        throw new Exception('Erro ao preparar a devolução.');
    }

    mysqli_stmt_bind_param($stmt, 'ii', $reserva_id, $usuario_id);

    if (!mysqli_stmt_execute($stmt) ||
        mysqli_stmt_affected_rows($stmt) !== 1) {
        mysqli_stmt_close($stmt);
        throw new Exception('Não foi possível realizar a devolução.');
    }

    mysqli_stmt_close($stmt);

    // Devolve um exemplar ao estoque
    $sql = "UPDATE livros
            SET quantidade = quantidade + 1
            WHERE id = ?";

    $stmt = mysqli_prepare($conexao, $sql);

    if (!$stmt) {
        throw new Exception('Erro ao atualizar o estoque.');
    }

    mysqli_stmt_bind_param($stmt, 'i', $livro_id);

    if (!mysqli_stmt_execute($stmt) ||
        mysqli_stmt_affected_rows($stmt) !== 1) {
        mysqli_stmt_close($stmt);
        throw new Exception('Não foi possível atualizar a quantidade.');
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conexao);

    $_SESSION['mensagem'] = 'Livro devolvido com sucesso!';
    $_SESSION['tipo_mensagem'] = 'success';

} catch (Exception $e) {

    mysqli_rollback($conexao);

    $_SESSION['mensagem'] = $e->getMessage();
    $_SESSION['tipo_mensagem'] = 'error';
}

header('Location: listar.php');
exit;
?>
