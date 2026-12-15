<?php
/**
 * DB接続処理と共通関数
 *
 * 各ページの先頭で require_once 'db.php'; して使う。
 * 接続に成功すると $conn（mysqli オブジェクト）が使えるようになる。
 */

// 日時を日本時間で扱う
date_default_timezone_set('Asia/Tokyo');

// 接続情報（docker-compose.yml の設定に合わせる）
const DB_HOST = '127.0.0.1';
const DB_USER = 'root';
const DB_PASS = 'root';
const DB_NAME = 'myapp_db';
const DB_PORT = 3306;

// エラー時に例外を投げるようにする（エラーの見落とし防止）
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    // 日本語が文字化けしないように文字コードを指定
    $conn->set_charset('utf8mb4');
} catch (mysqli_sql_exception $e) {
    // 接続情報などの詳細は画面に出さない
    error_log($e->getMessage());
    exit('データベースに接続できませんでした。');
}

/**
 * XSS対策用のエスケープ関数
 * 画面に値を出すときは必ずこの関数を通す。
 */
function h($str): string
{
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/**
 * 入力値のチェック（登録・編集で共通）
 * エラーがあればメッセージの配列を返す。なければ空の配列。
 */
function validate_user(string $name, string $email, string $age): array
{
    $errors = [];

    if ($name === '') {
        $errors['name'] = 'ユーザー名を入力してください。';
    } elseif (iconv_strlen($name, 'UTF-8') > 50) { // 文字数で数える（mbstring 拡張が無い環境でも動く）
        $errors['name'] = 'ユーザー名は50文字以内で入力してください。';
    }

    if ($email === '') {
        $errors['email'] = 'メールアドレスを入力してください。';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $errors['email'] = 'メールアドレスの形式が正しくありません。';
    }

    if ($age === '') {
        $errors['age'] = '年齢を入力してください。';
    } elseif (!ctype_digit($age) || (int)$age > 150) {
        $errors['age'] = '年齢は0〜150の数字で入力してください。';
    }

    return $errors;
}

/**
 * 登録・更新で UNIQUE 制約（ユーザー名・メールの重複）に引っかかったときのエラーを作る
 * 重複以外のエラーはそのまま投げ直す。
 */
function duplicate_errors(mysqli_sql_exception $e): array
{
    if ($e->getCode() !== 1062) { // 1062 = Duplicate entry
        throw $e;
    }
    if (str_contains($e->getMessage(), "'username'")) {
        return ['name' => 'このユーザー名はすでに登録されています。'];
    }
    return ['email' => 'このメールアドレスはすでに登録されています。'];
}

/**
 * POSTされた値を文字列として取り出す（前後の空白は削除）
 */
function post(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}
