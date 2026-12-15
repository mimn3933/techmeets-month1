<?php
/**
 * 商品一覧（Read）
 *   index.php?category=文房具 → カテゴリで絞り込み
 *   index.php?sort=stock_desc → 在庫の多い順 / stock_asc → 在庫の少ない順
 *   何も指定しなければ全商品を登録日の新しい順に表示する。
 */
require_once 'db.php';

// 絞り込み・並び替えの条件をURLから受け取る
$category = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
$sort     = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : '';

// 並び順の候補（ORDER BY には ? が使えないので、決められた文字列の中から選ぶ）
$sortOptions = [
    ''           => ['label' => '登録日の新しい順', 'sql' => 'created_at DESC, id DESC'],
    'stock_desc' => ['label' => '在庫の多い順',     'sql' => 'stock DESC, id DESC'],
    'stock_asc'  => ['label' => '在庫の少ない順',   'sql' => 'stock ASC, id DESC'],
];
if (!isset($sortOptions[$sort])) {
    $sort = ''; // 想定外の値は無視して既定の並び順にする
}
$orderBy = $sortOptions[$sort]['sql'];

// 商品を取得（カテゴリ指定があれば WHERE で絞り込む。値は ? で渡す）
if ($category !== '') {
    $stmt = $conn->prepare("SELECT id, name, price, stock, category, created_at FROM products WHERE category = ? ORDER BY {$orderBy}");
    $stmt->bind_param('s', $category);
} else {
    $stmt = $conn->prepare("SELECT id, name, price, stock, category, created_at FROM products ORDER BY {$orderBy}");
}
$stmt->execute();
$products = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// 絞り込み用のカテゴリ一覧
$categories = get_categories($conn);
$conn->close();

// 追加・更新・削除後の完了メッセージ
$messages = [
    'created' => '商品を追加しました。',
    'updated' => '商品情報を更新しました。',
    'deleted' => '商品を削除しました。',
];
$msg = $messages[$_GET['msg'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>商品一覧 | 在庫管理システム</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <header class="page-header">
        <h1>商品一覧</h1>
        <a href="create.php" class="btn btn-primary">＋ 商品を追加</a>
    </header>

    <?php if ($msg !== ''): ?>
        <p class="alert alert-success"><?= h($msg) ?></p>
    <?php endif; ?>

    <!-- 絞り込み・並び替えフォーム（GETで送るので条件がURLに残る） -->
    <form action="index.php" method="get" class="filter-form">
        <label>
            カテゴリ
            <select name="category">
                <option value="">すべて</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= h($c) ?>" <?= $c === $category ? 'selected' : '' ?>><?= h($c) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            並び順
            <select name="sort">
                <?php foreach ($sortOptions as $value => $option): ?>
                    <option value="<?= h($value) ?>" <?= $value === $sort ? 'selected' : '' ?>><?= h($option['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit" class="btn">表示</button>
        <a href="index.php" class="btn">リセット</a>
    </form>

    <?php if (empty($products)): ?>
        <p class="empty">商品が登録されていません。</p>
    <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>商品名</th>
                    <th>カテゴリ</th>
                    <th class="num">価格</th>
                    <th class="num">在庫数</th>
                    <th>登録日</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td><?= h($product['id']) ?></td>
                        <td><?= h($product['name']) ?></td>
                        <td><?= h($product['category'] ?? '') ?></td>
                        <td class="num"><?= h(format_price($product['price'])) ?></td>
                        <!-- 在庫0は赤字で目立たせる -->
                        <td class="num <?= (int)$product['stock'] === 0 ? 'out-of-stock' : '' ?>"><?= h($product['stock']) ?></td>
                        <td><?= h(date('Y/m/d H:i', strtotime($product['created_at']))) ?></td>
                        <td class="actions">
                            <a href="edit.php?id=<?= h($product['id']) ?>" class="btn btn-small">編集</a>
                            <!-- 削除はPOSTで送る（URLを踏んだだけで消えないように） -->
                            <!-- 商品名は data-name 属性で渡す（JSの中に直接埋め込まないことで安全に扱える） -->
                            <form action="delete.php" method="post" data-name="<?= h($product['name']) ?>"
                                  onsubmit="return confirm('「' + this.dataset.name + '」を削除します。よろしいですか？');">
                                <input type="hidden" name="id" value="<?= h($product['id']) ?>">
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
