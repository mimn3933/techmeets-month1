<?php
/**
 * 商品追加（Create）
 *   GET  → 空のフォームを表示
 *   POST → 入力チェック → エラーがあればフォーム再表示 / なければ登録して一覧へ
 */
require_once 'db.php';

$name     = '';
$price    = '';
$stock    = '';
$category = '';
$errors   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = post('name');
    $price    = post('price');
    $stock    = post('stock');
    $category = post('category');

    $errors = validate_product($name, $price, $stock, $category);

    if (empty($errors)) {
        // プリペアドステートメントで登録（? に値を後から割り当てるのでSQLインジェクションを防げる）
        $stmt = $conn->prepare('INSERT INTO products (name, price, stock, category) VALUES (?, ?, ?, ?)');
        $stockInt    = (int)$stock;                          // 空なら0になる
        $categoryVal = $category === '' ? null : $category;  // 空ならNULL（未分類）
        // s=文字列, i=整数（価格は小数の誤差を避けるため文字列のまま渡す）
        $stmt->bind_param('ssis', $name, $price, $stockInt, $categoryVal);
        $stmt->execute();
        $stmt->close();
        $conn->close();

        // 再読み込みで二重登録されないようにリダイレクト
        header('Location: index.php?msg=created');
        exit;
    }
}

// カテゴリ入力欄の候補
$categories = get_categories($conn);
$conn->close();
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>商品追加 | 在庫管理システム</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <header class="page-header">
        <h1>商品追加</h1>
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

    <form action="create.php" method="post" class="data-form" novalidate>
        <div class="form-group">
            <label for="name">商品名 <span class="required">必須</span></label>
            <input type="text" id="name" name="name" value="<?= h($name) ?>"
                   class="<?= isset($errors['name']) ? 'is-invalid' : '' ?>">
        </div>
        <div class="form-group">
            <label for="price">価格（円） <span class="required">必須</span></label>
            <input type="number" id="price" name="price" min="0" step="0.01" value="<?= h($price) ?>"
                   class="<?= isset($errors['price']) ? 'is-invalid' : '' ?>">
        </div>
        <div class="form-group">
            <label for="stock">在庫数</label>
            <input type="number" id="stock" name="stock" min="0" value="<?= h($stock) ?>" placeholder="空欄なら0"
                   class="<?= isset($errors['stock']) ? 'is-invalid' : '' ?>">
        </div>
        <div class="form-group">
            <label for="category">カテゴリ</label>
            <!-- list 属性で既存カテゴリを入力候補に出す（新しいカテゴリも入力できる） -->
            <input type="text" id="category" name="category" list="category-list" value="<?= h($category) ?>"
                   class="<?= isset($errors['category']) ? 'is-invalid' : '' ?>">
            <datalist id="category-list">
                <?php foreach ($categories as $c): ?>
                    <option value="<?= h($c) ?>">
                <?php endforeach; ?>
            </datalist>
        </div>
        <div class="form-actions">
            <a href="index.php" class="btn">一覧に戻る</a>
            <button type="submit" class="btn btn-primary">追加する</button>
        </div>
    </form>
</div>
</body>
</html>
