<?php
/**
 * 商品編集（Update）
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
    $name     = post('name');
    $price    = post('price');
    $stock    = post('stock');
    $category = post('category');

    $errors = validate_product($name, $price, $stock, $category);

    if (empty($errors)) {
        // プリペアドステートメントで更新
        $stmt = $conn->prepare('UPDATE products SET name = ?, price = ?, stock = ?, category = ? WHERE id = ?');
        $stockInt    = (int)$stock;                          // 空なら0になる
        $categoryVal = $category === '' ? null : $category;  // 空ならNULL（未分類）
        $stmt->bind_param('ssisi', $name, $price, $stockInt, $categoryVal, $id);
        $stmt->execute();
        $stmt->close();
        $conn->close();

        header('Location: index.php?msg=updated');
        exit;
    }
} else {
    // 既存データを取得（プリペアドステートメント）
    $stmt = $conn->prepare('SELECT name, price, stock, category FROM products WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $product = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // 存在しないIDなら一覧へ戻す
    if ($product === null) {
        $conn->close();
        header('Location: index.php');
        exit;
    }

    $name     = $product['name'];
    $price    = $product['price'];
    $stock    = (string)$product['stock'];
    $category = $product['category'] ?? '';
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
    <title>商品編集 | 在庫管理システム</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <header class="page-header">
        <h1>商品編集</h1>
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

    <form action="edit.php" method="post" class="data-form" novalidate>
        <input type="hidden" name="id" value="<?= h($id) ?>">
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
            <button type="submit" class="btn btn-primary">更新する</button>
        </div>
    </form>
</div>
</body>
</html>
