<?php
/**
 * ユーザー登録（Create）
 *   GET  → 空のフォームを表示
 *   POST → 入力チェック → エラーがあればフォーム再表示 / なければ登録して一覧へ
 */
require_once 'db.php';

$name   = '';
$email  = '';
$age    = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = post('name');
    $email = post('email');
    $age   = post('age');

    $errors = validate_user($name, $email, $age);

    if (empty($errors)) {
        // プリペアドステートメントで登録（? に値を後から割り当てるのでSQLインジェクションを防げる）
        $stmt = $conn->prepare('INSERT INTO users (username, email, age) VALUES (?, ?, ?)');
        $ageInt = (int)$age;
        $stmt->bind_param('ssi', $name, $email, $ageInt); // s=文字列, i=整数
        try {
            $stmt->execute();
            $stmt->close();
            $conn->close();

            // 再読み込みで二重登録されないようにリダイレクト
            header('Location: index.php?msg=created');
            exit;
        } catch (mysqli_sql_exception $e) {
            // ユーザー名・メールの重複はエラーメッセージとして表示
            $errors = duplicate_errors($e);
            $stmt->close();
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ユーザー登録 | ユーザー管理システム</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <header class="page-header">
        <h1>ユーザー登録</h1>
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

    <form action="create.php" method="post" class="user-form" novalidate>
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
            <button type="submit" class="btn btn-primary">登録する</button>
        </div>
    </form>
</div>
</body>
</html>
