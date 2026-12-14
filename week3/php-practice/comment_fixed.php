<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<title>コメント投稿</title>
</head>
<body>

<h1>コメント投稿フォーム</h1>

<form method="POST">
  <label>名前:</label>
  <input type="text" name="name"><br>
  <label>コメント:</label>
  <textarea name="comment"></textarea><br>
  <button type="submit">投稿する</button>
</form>

<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // ?? "" : 値が送られてこなかったときにエラーにならず空文字にする
    // trim() : 前後の空白を取り除く（空白だけの入力を「未入力」として扱うため）
    $name    = trim($_POST["name"] ?? "");
    $comment = trim($_POST["comment"] ?? "");

    // 【修正1】「=」は代入、「===」は比較。ここは比較なので === を使う
    if ($name === "") {
        echo "<p>名前を入力してください。</p>";
    // 【修正3】コメントが空のときも投稿させない
    } elseif ($comment === "") {
        echo "<p>コメントを入力してください。</p>";
    } else {
        // 【修正2】入力値は htmlspecialchars() でエスケープしてから出力する（XSS対策）
        echo "<p>" . htmlspecialchars($name, ENT_QUOTES, "UTF-8") . "さんのコメント:</p>";
        echo "<p>" . htmlspecialchars($comment, ENT_QUOTES, "UTF-8") . "</p>";
    }
}
?>

</body>
</html>
