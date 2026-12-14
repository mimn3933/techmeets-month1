<?php
/**
 * お問い合わせフォーム（1ファイル完結版）
 *
 * 画面の流れ:
 *   1. 最初のアクセス（GET）          → 入力フォームを表示
 *   2. 送信（POST）でエラーあり       → エラーメッセージ付きでフォームを再表示（入力値は残す）
 *   3. 送信（POST）でエラーなし       → 確認画面に入力内容を表示
 *   4. 確認画面で「修正する」を押す   → 入力値を保ったままフォームに戻る
 *   5. 確認画面で「送信する」を押す   → もう一度チェックしてから contact_log.txt に保存し、
 *                                      入力画面へリダイレクトして完了メッセージを表示
 */

// セッション開始（CSRFトークンと完了メッセージをサーバー側に保存するために使う）
session_start();

// 日時を日本時間で記録するためにタイムゾーンを指定（指定しないと環境によってはUTCになる）
date_default_timezone_set('Asia/Tokyo');

// 問い合わせ内容を保存するファイル（このPHPファイルと同じフォルダに作られる）
const LOG_FILE = __DIR__ . '/contact_log.txt';

// ------------------------------------------------------------
// 共通関数
// ------------------------------------------------------------

/**
 * XSS対策用のエスケープ関数
 * - ENT_QUOTES: シングル/ダブルクォート両方をエスケープ（属性値に入れても安全にする）
 * - 'UTF-8'   : 文字コードを明示（文字化けや不正なバイト列による抜け道を防ぐ）
 * 画面に「ユーザーが入力した値」を出すときは必ずこの関数を通す。
 */
function h(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * POSTされた値を安全に取り出す
 * - 存在しないキーや配列が送られてきた場合でも、必ず文字列を返す
 * - 前後の空白（全角スペース含む）を取り除く → 空白だけの入力を「未入力」として扱える
 */
function post(string $key): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    return preg_replace('/\A[\s　]+|[\s　]+\z/u', '', $value) ?? '';
}

/**
 * 文字数を数える（日本語も1文字＝1として数える）
 * strlen() はバイト数を返すため「あ」が3になってしまう。
 * mb_strlen() は mbstring 拡張が有効な環境でしか使えないので、
 * 無効な環境では正規表現（/u = UTF-8モード）で1文字ずつ数えて代用する。
 */
function str_length(string $str): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($str, 'UTF-8');
    }
    return (int) preg_match_all('/./us', $str);
}

/**
 * 問い合わせ内容を contact_log.txt に追記する
 * - FILE_APPEND: 上書きせず、ファイルの末尾に追加する
 * - LOCK_EX    : 書き込み中は他の人が同時に書き込めないようにロックする（内容が混ざるのを防ぐ）
 * 成功したら true、失敗したら false を返す。
 */
function save_contact(array $fields, array $values): bool
{
    $lines   = [];
    $lines[] = '==============================';
    $lines[] = '日時: ' . date('Y-m-d H:i:s');
    foreach ($fields as $key => $field) {
        // 改行コードを \n にそろえる（Windowsの \r\n などが混ざらないように）
        $value = str_replace(["\r\n", "\r"], "\n", $values[$key]);
        if ($key === 'message') {
            // メッセージは複数行あり得るので、各行の先頭に空白2つを付けて字下げする。
            // こうすると、入力に「=====」のような行が含まれていても区切り線と見分けられる。
            $lines[] = $field['label'] . ':';
            $lines[] = '  ' . str_replace("\n", "\n  ", $value);
        } else {
            // 1行の項目に改行が入っていたら（細工された送信など）空白に置き換える
            $lines[] = $field['label'] . ': ' . str_replace("\n", ' ', $value);
        }
    }
    $text = implode("\n", $lines) . "\n\n";

    return file_put_contents(LOG_FILE, $text, FILE_APPEND | LOCK_EX) !== false;
}

// ------------------------------------------------------------
// CSRF対策（他サイトからの不正な送信を防ぐ）
// ------------------------------------------------------------
// セッションにトークンが無ければランダムな値を作って保存する。
// フォームに hidden で埋め込み、送信時に一致するかを確認する。
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

// ------------------------------------------------------------
// 入力項目の定義（項目名 => 表示ラベル、最大文字数）
// 項目を増やしたいときはここに追加するだけで済むようにしている
// ------------------------------------------------------------
$fields = [
    'name'    => ['label' => '名前',           'max' => 50],
    'email'   => ['label' => 'メールアドレス', 'max' => 254],
    'subject' => ['label' => '件名',           'max' => 100],
    'message' => ['label' => 'メッセージ',     'max' => 2000],
];

// 入力値とエラーメッセージを入れる配列（最初は空）
$values = array_fill_keys(array_keys($fields), '');
$errors = [];

// 表示する画面: 'form'（入力画面） or 'confirm'（確認画面）
$mode = 'form';

// ------------------------------------------------------------
// 完了メッセージ（フラッシュメッセージ）の取り出し
// ------------------------------------------------------------
// 送信完了後はリダイレクトするため、メッセージを普通の変数で渡せない。
// そこでセッションに一時的に入れておき、次の画面で1回だけ取り出して消す。
$flash = '';
if (isset($_SESSION['flash'])) {
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']); // 消しておくので、再読み込みしても二度は表示されない
}

// ------------------------------------------------------------
// POST送信されたときの処理
// ------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 1) CSRFトークンのチェック
    //    hash_equals はタイミング攻撃に強い文字列比較関数
    $postedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($postedToken) || !hash_equals($csrfToken, $postedToken)) {
        $errors['form'] = '不正な送信です。もう一度フォームから送信してください。';
    }

    // 2) 入力値を取り出す
    foreach ($fields as $key => $_) {
        $values[$key] = post($key);
    }

    // 3) 確認画面の「修正する」ボタンで戻ってきた場合は、バリデーションせずフォームを表示
    $isBack = isset($_POST['back']);

    if (!$isBack && empty($errors)) {
        // 4) バリデーション（入力チェック）
        foreach ($fields as $key => $field) {
            if ($values[$key] === '') {
                // 必須チェック
                $errors[$key] = $field['label'] . 'を入力してください。';
            } elseif (str_length($values[$key]) > $field['max']) {
                // 文字数チェック（極端に長いデータを防ぐ）
                $errors[$key] = $field['label'] . 'は' . $field['max'] . '文字以内で入力してください。';
            }
        }

        // メールアドレスの形式チェック（未入力エラーが無い場合のみ）
        // filter_var + FILTER_VALIDATE_EMAIL は PHP 標準のメール形式チェック
        if (!isset($errors['email']) && filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'メールアドレスの形式が正しくありません。（例: taro@example.com）';
        }

        // 5) エラーが無ければ…
        if (empty($errors)) {
            if (isset($_POST['send'])) {
                // 5-a) 確認画面の「送信する」ボタン → 保存してリダイレクト
                if (save_contact($fields, $values)) {
                    $_SESSION['flash'] = 'お問い合わせを受け付けました。';
                    // PRG（Post/Redirect/Get）パターン:
                    // POSTの後にGETでページを開き直させることで、ブラウザの再読み込みで
                    // 同じ内容がもう一度POSTされる（＝二重保存される）のを防ぐ。
                    // 303 は「POSTの結果として、別のURLをGETで開いてください」という意味。
                    header('Location: ' . basename(__FILE__), true, 303);
                    exit; // リダイレクト後に下のHTMLを出力しないよう、ここで処理を終える
                }
                // 保存に失敗した場合は、入力値を残したままフォームにエラーを表示
                $errors['form'] = '送信に失敗しました。時間をおいてもう一度お試しください。';
            } else {
                // 5-b) 入力画面の「確認画面へ」ボタン → 確認画面を表示
                $mode = 'confirm';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $mode === 'confirm' ? '入力内容の確認' : 'お問い合わせ' ?></title>
    <style>
        /* ---------- 全体のレイアウト ---------- */
        * { box-sizing: border-box; }
        body {
            font-family: "Hiragino Sans", "Yu Gothic", "Meiryo", sans-serif;
            background: #f4f6f8;
            color: #333;
            margin: 0;
            padding: 32px 16px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: #fff;
            padding: 32px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }
        h1 { font-size: 1.5rem; margin-top: 0; }

        /* ---------- フォーム部品 ---------- */
        .field { margin-bottom: 20px; }
        label { display: block; font-weight: bold; margin-bottom: 6px; }
        .required {
            font-size: 0.75rem; color: #fff; background: #e74c3c;
            padding: 2px 6px; border-radius: 3px; margin-left: 6px;
        }
        input[type="text"], input[type="email"], textarea {
            width: 100%; padding: 10px; font-size: 1rem;
            border: 1px solid #ccc; border-radius: 4px;
        }
        textarea { height: 160px; resize: vertical; }
        /* エラーがある項目は枠を赤くして目立たせる */
        .has-error input, .has-error textarea { border-color: #e74c3c; background: #fff5f5; }
        .error-text { color: #e74c3c; font-size: 0.875rem; margin: 6px 0 0; }
        .error-box {
            background: #fdecea; color: #c0392b; border: 1px solid #f5c6cb;
            padding: 12px; border-radius: 4px; margin-bottom: 20px;
        }

        /* ---------- ボタン ---------- */
        .buttons { display: flex; gap: 12px; }
        button {
            padding: 12px 24px; font-size: 1rem; border: none;
            border-radius: 4px; cursor: pointer;
        }
        .btn-primary { background: #3498db; color: #fff; }
        .btn-primary:hover { background: #2980b9; }
        .btn-secondary { background: #bdc3c7; color: #333; }
        .btn-secondary:hover { background: #a6acaf; }

        /* ---------- 確認画面の表 ---------- */
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; vertical-align: top; }
        th { width: 30%; background: #f9fafb; }
        /* 改行を含むメッセージもそのまま表示し、長い英数字は折り返す */
        td { white-space: pre-wrap; word-break: break-all; }
        .success {
            background: #eafaf1; color: #1e8449; border: 1px solid #c3e6cb;
            padding: 12px; border-radius: 4px; margin-bottom: 20px;
        }
    </style>
</head>
<body>
<div class="container">

<?php if ($mode === 'confirm'): ?>
    <!-- ================= 確認画面 ================= -->
    <h1>入力内容の確認</h1>
    <p class="success">以下の内容でよろしいですか？</p>

    <table>
        <?php foreach ($fields as $key => $field): ?>
            <tr>
                <th><?= h($field['label']) ?></th>
                <!-- ユーザーの入力値は必ず h() でエスケープして表示 -->
                <td><?= h($values[$key]) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>

    <!--
        入力値を hidden で持ち回る。
        - 「修正する」: 入力画面に戻ったときに値が消えないようにするため
        - 「送信する」: 保存する値をサーバーに届けるため
        ※ hidden の値は送信前に書き換えられる可能性があるので、送信時もPHP側で再チェックしている
        どちらのボタンが押されたかは、button の name（back / send）で判別する。
    -->
    <form action="" method="post">
        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
        <?php foreach ($fields as $key => $_): ?>
            <input type="hidden" name="<?= h($key) ?>" value="<?= h($values[$key]) ?>">
        <?php endforeach; ?>
        <div class="buttons">
            <button type="submit" name="back" value="1" class="btn-secondary">修正する</button>
            <button type="submit" name="send" value="1" class="btn-primary">送信する</button>
        </div>
    </form>

<?php else: ?>
    <!-- ================= 入力画面 ================= -->
    <h1>お問い合わせ</h1>

    <?php if ($flash !== ''): ?>
        <!-- 送信完了後のリダイレクト先で1回だけ表示されるメッセージ -->
        <p class="success"><?= h($flash) ?></p>
    <?php endif; ?>

    <?php if (isset($errors['form'])): ?>
        <!-- CSRFトークン不一致など、フォーム全体のエラー -->
        <p class="error-box"><?= h($errors['form']) ?></p>
    <?php elseif (!empty($errors)): ?>
        <p class="error-box">入力内容にエラーがあります。赤字の項目をご確認ください。</p>
    <?php endif; ?>

    <!--
        novalidate: ブラウザ側のチェックをあえて無効にし、PHP側のバリデーションが
        確実に動くことを確認できるようにしている（本番では外してもOK）。
        ※ブラウザのチェックは簡単に回避できるため、サーバー側のチェックは必須。
    -->
    <form action="" method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">

        <?php foreach ($fields as $key => $field): ?>
            <div class="field<?= isset($errors[$key]) ? ' has-error' : '' ?>">
                <label for="<?= h($key) ?>">
                    <?= h($field['label']) ?><span class="required">必須</span>
                </label>

                <?php if ($key === 'message'): ?>
                    <!-- メッセージ欄は複数行入力できる textarea -->
                    <textarea id="<?= h($key) ?>" name="<?= h($key) ?>"
                              maxlength="<?= $field['max'] ?>" required><?= h($values[$key]) ?></textarea>
                <?php else: ?>
                    <!-- エラーで戻ったときも入力値が残るよう value に値を入れる（もちろんエスケープ） -->
                    <input type="<?= $key === 'email' ? 'email' : 'text' ?>"
                           id="<?= h($key) ?>" name="<?= h($key) ?>"
                           value="<?= h($values[$key]) ?>"
                           maxlength="<?= $field['max'] ?>" required>
                <?php endif; ?>

                <?php if (isset($errors[$key])): ?>
                    <p class="error-text"><?= h($errors[$key]) ?></p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="buttons">
            <button type="submit" class="btn-primary">確認画面へ</button>
        </div>
    </form>
<?php endif; ?>

</div>
</body>
</html>
