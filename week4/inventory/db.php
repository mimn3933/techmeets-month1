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
 * 入力値のチェック（追加・編集で共通）
 * エラーがあればメッセージの配列を返す。なければ空の配列。
 * 必須は「商品名」と「価格」。在庫数とカテゴリは空でもOK。
 */
function validate_product(string $name, string $price, string $stock, string $category): array
{
    $errors = [];

    if ($name === '') {
        $errors['name'] = '商品名を入力してください。';
    } elseif (iconv_strlen($name, 'UTF-8') > 100) { // 文字数で数える（mbstring 拡張が無い環境でも動く）
        $errors['name'] = '商品名は100文字以内で入力してください。';
    }

    if ($price === '') {
        $errors['price'] = '価格を入力してください。';
    } elseif (!preg_match('/\A\d{1,8}(\.\d{1,2})?\z/', $price)) {
        // DBの price は DECIMAL(10,2) なので、整数部8桁・小数2桁まで
        $errors['price'] = '価格は0以上の数字（小数は2桁まで）で入力してください。';
    }

    // 在庫数は空なら0として扱うので、入力があるときだけチェック
    if ($stock !== '' && (!ctype_digit($stock) || (int)$stock > 2147483647)) {
        $errors['stock'] = '在庫数は0以上の整数で入力してください。';
    }

    if (iconv_strlen($category, 'UTF-8') > 50) {
        $errors['category'] = 'カテゴリは50文字以内で入力してください。';
    }

    return $errors;
}

/**
 * 登録済みのカテゴリ一覧を取得する（絞り込みや入力候補に使う）
 */
function get_categories(mysqli $conn): array
{
    $stmt = $conn->prepare(
        "SELECT DISTINCT category FROM products WHERE category IS NOT NULL AND category <> '' ORDER BY category"
    );
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return array_column($rows, 'category');
}

/**
 * 価格を「¥1,200」の形にする（小数があるときだけ小数2桁まで表示）
 */
function format_price(string $price): string
{
    $decimals = ((float)$price == floor((float)$price)) ? 0 : 2;
    return '¥' . number_format((float)$price, $decimals);
}

/**
 * POSTされた値を文字列として取り出す（前後の空白は削除）
 */
function post(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}
