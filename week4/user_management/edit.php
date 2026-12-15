<?php
/**
 * ユーザー編集（Update）
 *   GET  edit.php?id=1 → 既存データをフォームに表示
 *   POST               → 入力チェック → エラーがあればフォーム再表示 / なければ更新して一覧へ
 */
require_once 'db.php';

// 編集対象のID（GETでもPOSTでも受け取る）
$id = filter_var($_POST['id'] ?? $_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false) {
    header('Location: index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = post('name');
    $email = post('email');
    $age   = post('age');

    $errors = validate_user($name, $email, $age);

    if (empty($errors)) {
        // プリペアドステートメントで更新
        $stmt = $conn->prepare('UPDATE users SET username = ?, email = ?, age = ? WHERE id = ?');
        $ageInt = (int)$age;
        $stmt->bind_param('ssii', $name, $email, $ageInt, $id);
        try {
            $stmt->execute();
            $stmt->close();
            $conn->close();

            header('Location: index.php?msg=updated');
            exit;
        } catch (mysqli_sql_exception $e) {
            // ユーザー名・メールの重複はエラーメッセージとして表示
            $errors = duplicate_errors($e);
            $stmt->close();
        }
    }
} else {
    // 既存データを取得（プリペアドステートメント）
    $stmt = $conn->prepare('SELECT username AS name, email, age FROM users WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // 存在しないIDなら一覧へ戻す
    if ($user === null) {
        $conn->close();
        header('Location: index.php');
        exit;
    }

    $name  = $user['name'];
    $email = $user['email'];
    $age   = (string)$user['age'];
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ユーザー編集 | ユーザー管理システム</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <header class="page-header">
        <h1>ユーザー編集</h1>
    </header>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <p>入力内容に誤りがあります。</p>
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= h($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="edit.php" method="post" class="user-form" novalidate>
        <input type="hidden" name="id" value="<?= h($id) ?>">
        <div class="form-group">
            <label for="name">ユーザー名</label>
            <input type="text" id="name" name="name" value="<?= h($name) ?>"
                   class="<?= isset($errors['name']) ? 'is-invalid' : '' ?>">
        </div>
        <div class="form-group">
            <label for="email">メールアドレス</label>
            <input type="email" id="email" name="email" value="<?= h($email) ?>"
                   class="<?= isset($errors['email']) ? 'is-invalid' : '' ?>">
        </div>
        <div class="form-group">
            <label for="age">年齢</label>
            <input type="number" id="age" name="age" min="0" max="150" value="<?= h($age) ?>"
                   class="<?= isset($errors['age']) ? 'is-invalid' : '' ?>">
        </div>
        <div class="form-actions">
            <a href="index.php" class="btn">一覧に戻る</a>
            <button type="submit" class="btn btn-primary">更新する</button>
        </div>
    </form>
</div>
</body>
</html>
