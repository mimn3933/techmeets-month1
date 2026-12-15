# Week 4 基本課題: ユーザー管理システム

PHP + MySQL で作った CRUD（登録・一覧・編集・削除）アプリケーションです。

## 機能

| 機能 | ファイル | 内容 |
| --- | --- | --- |
| 一覧（Read） | `index.php` | 全ユーザーを登録日の新しい順にテーブル表示 |
| 登録（Create） | `create.php` | ユーザー名・メール・年齢を入力して登録。未入力時はエラー表示 |
| 編集（Update） | `edit.php` | 既存データをフォームに表示し、変更内容を保存 |
| 削除（Delete） | `delete.php` | 確認ダイアログでOKを押すと削除 |
| DB接続 | `db.php` | 接続処理と共通関数（`h()`、入力チェック） |

## セキュリティ対策

- **SQLインジェクション対策**: すべてのSQL文でプリペアドステートメント（`prepare` → `bind_param` → `execute`）を使用
- **XSS対策**: 画面に出す値はすべて `htmlspecialchars()`（`h()` 関数）でエスケープ
- 削除は POST で受け付け、URL を開いただけでは削除されないようにしている

## 環境構築

### 1. コンテナを起動

```bash
cd ~/techmeets/month1/week4
docker compose up -d
```

- MySQL: `127.0.0.1:3306`（root / root, DB名 `myapp_db`）
- phpMyAdmin: http://localhost:8080

### 2. テーブルを作成

phpMyAdmin の SQL タブなどで以下を実行します（すでに `users` テーブルがあれば不要）。

```sql
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    email      VARCHAR(100) NOT NULL UNIQUE,
    age        INT DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

ユーザー名とメールアドレスは UNIQUE なので、重複して登録・更新しようとするとエラーメッセージを表示します。

### 3. PHP のビルトインサーバーで起動

```bash
cd user_management
php -S localhost:8000
```

ブラウザで http://localhost:8000 を開きます。

## ファイル構成

```
week4/
├── docker-compose.yml
├── user_management/
│   ├── db.php          # DB接続処理（接続情報を含む）
│   ├── index.php       # ユーザー一覧
│   ├── create.php      # ユーザー登録
│   ├── edit.php        # ユーザー編集
│   ├── delete.php      # ユーザー削除
│   └── style.css       # スタイル
└── README.md
```

## 学んだこと

- データが追加・変更・削除される様子を確認できた
