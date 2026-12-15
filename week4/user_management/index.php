<?php
/**
 * ユーザー一覧（Read）
 * 全ユーザーを登録日の新しい順に表示する。
 */
require_once 'db.php';

// 登録日の新しい順に全件取得（プリペアドステートメント）
$stmt = $conn->prepare('SELECT id, username AS name, email, age, created_at FROM users ORDER BY created_at DESC, id DESC');
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

// 登録・更新・削除後の完了メッセージ
$messages = [
    'created' => 'ユーザーを登録しました。',
    'updated' => 'ユーザー情報を更新しました。',
    'deleted' => 'ユーザーを削除しました。',
];
$msg = $messages[$_GET['msg'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ユーザー一覧 | ユーザー管理システム</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <header class="page-header">
        <h1>ユーザー一覧</h1>
        <a href="create.php" class="btn btn-primary">＋ 新規登録</a>
    </header>

    <?php if ($msg !== ''): ?>
        <p class="alert alert-success"><?= h($msg) ?></p>
    <?php endif; ?>

    <?php if (empty($users)): ?>
        <p class="empty">ユーザーが登録されていません。</p>
    <?php else: ?>
        <table class="user-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>ユーザー名</th>
                    <th>メールアドレス</th>
                    <th>年齢</th>
                    <th>登録日</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= h($user['id']) ?></td>
                        <td><?= h($user['name']) ?></td>
                        <td><?= h($user['email']) ?></td>
                        <td><?= h($user['age']) ?></td>
                        <td><?= h(date('Y/m/d H:i', strtotime($user['created_at']))) ?></td>
                        <td class="actions">
                            <a href="edit.php?id=<?= h($user['id']) ?>" class="btn btn-small">編集</a>
                            <!-- 削除はPOSTで送る（URLを踏んだだけで消えないように） -->
                            <!-- 名前は data-name 属性で渡す（JSの中に直接埋め込まないことで安全に扱える） -->
                            <form action="delete.php" method="post" data-name="<?= h($user['name']) ?>"
                                  onsubmit="return confirm('「' + this.dataset.name + '」を削除します。よろしいですか？');">
                                <input type="hidden" name="id" value="<?= h($user['id']) ?>">
                                <button type="submit" class="btn btn-small btn-danger">削除</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
</body>
</html>
