<?php
/**
 * 商品削除（Delete）
 * 一覧画面の削除ボタン（確認ダイアログでOK）からPOSTで呼ばれる。
 * 画面は持たず、削除後に一覧へリダイレクトする。
 */
require_once 'db.php';

// GETでのアクセス（URL直打ちなど）では削除しない
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false) {
    header('Location: index.php');
    exit;
}

// プリペアドステートメントで削除
$stmt = $conn->prepare('DELETE FROM products WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();
$conn->close();

header('Location: index.php?msg=deleted');
exit;
