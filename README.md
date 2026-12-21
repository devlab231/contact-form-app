# COACHTECH お問い合わせフォーム

## 概要
COACHTECH の確認テストでお問い合わせフォームを作成しました。

ユーザーはお問い合わせフォームからお問い合わせを送信でき、
管理者はログイン後にお問い合わせ情報の閲覧・検索・削除・CSVエクスポートを行うことができます。

また、REST APIによるお問い合わせ情報の取得・登録・更新・削除機能を実装しています。

### 主な実装機能

- お問い合わせフォーム（入力・確認・送信・完了画面表示）
- 管理者認証（ユーザー登録・ログイン・ログアウト）
- お問い合わせ情報の一覧表示・詳細表示・削除
- 検索・フィルタリング
- ページネーション
- タグマスタ管理（追加・削除・編集）
- CSVエクスポート
- REST APIによるCRUD操作
- PHPUnitによる単体テスト・機能テスト
- バリデーション
  - お問い合わせフォーム確認・送信
  - お問い合わせ送信（タグ）
  - お問い合わせ検索・一覧
  - タグマスタ管理
  - CSVエクスポート
  - お問い合わせ検索・一覧API
  - お問い合わせ作成・更新API
  - 管理者登録
  - ログイン/ログアウト

## ER図

```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string remember_token
        timestamp created_at
        timestamp updated_at
    }

    categories {
        bigint id PK
        string content
        timestamp created_at
        timestamp updated_at
    }

    contacts {
        bigint id PK
        bigint category_id FK
        string first_name
        string last_name
        tinyint gender
        string email
        string tel
        string address
        string building
        string detail
        timestamp created_at
        timestamp updated_at
    }

    tags {
        bigint id PK
        string name
        timestamp created_at
        timestamp updated_at
    }

    contact_tag {
        bigint id PK
        bigint contact_id FK "UNIQUE(contact_id, tag_id)"
        bigint tag_id FK "UNIQUE(contact_id, tag_id)"
        timestamp created_at
        timestamp updated_at
    }

    categories ||--o{ contacts : "1対多"
    contacts ||--o{ contact_tag : "1対多"
    tags ||--o{ contact_tag : "1対多"
```

※ 本ER図は課題のテーブル仕様に基づいて作成しています。usersテーブルのLaravel Fortify導入に伴う追加カラムは省略しています。

## 環境構築手順

### 動作環境

- Docker Desktop / Docker Compose
- 開発環境は Laravel Sail で構築します（PHP コンテナ・MySQL・phpMyAdmin を起動）
- Windows 環境では WSL2 を使用します。

### 1. リポジトリのクローン

```bash
git clone https://github.com/devlab231/contact-form-app.git
cd contact-form-app
```

### 2. 環境変数ファイルの作成

```bash
cp .env.example .env
```

.env ファイルを開き、データベースの接続情報を以下のように変更してください。

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

>重要: DB_HOST は localhost や 127.0.0.1 ではなく、Dockerコンテナ名である mysql を指定してください。

### 3. Composer依存パッケージのインストール（初回のみ）

`vendor/` がまだ無いため、初回のみ Docker 経由で Composer を実行します。

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    composer install --ignore-platform-reqs
```

### 4. Sailのエイリアス設定（推奨）

```bash
alias sail='./vendor/bin/sail'
```

以降のコマンドはこのエイリアス前提で記載します（未設定の場合は `./vendor/bin/sail` に読み替えてください）。

### 5. コンテナの起動

```bash
sail up -d
```

コンテナの起動状態を確認します。

```bash
sail ps
```

#### ※M1/M2/M3 Mac（Apple Silicon）をお使いの方

Apple Silicon搭載のMacでは、`sail up -d`実行時に以下のエラーが発生することがあります：

```
no matching manifest for linux/arm64/v8
```

解決方法: `compose.yaml`を開き、mysqlサービスに`platform: 'linux/amd64'`を追加してください。
```
mysql:
    platform: 'linux/amd64'  # ← この行を追加
    ports:
```

### 6. アプリケーションキーの生成

```bash
sail artisan key:generate
```

### 7. マイグレーションとシーディングの実行

以下のコマンドでテーブルを作成し、初期データを投入します。

```bash
sail artisan migrate --seed
```

### 8. NPM依存パッケージのインストール（初回のみ）

本プロジェクトでは、フロントエンドのスタイリングにTailwind CSSを使用します。

> 重要: sail npm install を実行する前に、必ずSailコンテナが起動していることを確認してください。

```bash
sail npm install
```

### 9. Vite開発サーバーの起動

```bash
sail npm run dev
```

注意: sail npm run dev は実行したままにしておく必要があります。

### 10. 動作確認

ブラウザから以下のURLにアクセスし、
お問い合わせフォームが表示されることを確認してください。

- お問い合わせフォーム：http://localhost
- phpMyAdmin：http://localhost:8080

### 11. Dockerコンテナの停止

開発環境を停止する場合は、以下のコマンドを実行してください。

```bash
sail down
```

## 使用技術

- PHP 8.5 / Laravel 10
- MySQL 8.4
- Laravel Fortify（認証）
- Blade + Tailwind CSS 3.4 + Vite
- PHPUnit（単体テスト・機能テスト）
- Laravel Pint（コードフォーマット）
- Docker / Docker Compose（Laravel Sail）
- phpMyAdmin（データベース管理）

## APIエンドポイント一覧

| HTTPメソッド | URI | 説明 | 認証 |
| -------- | ---- | ---- | ---- |
| GET | /api/v1/contacts | お問い合わせ一覧（検索・ページネーション付き） | 不要 |
| GET | /api/v1/contacts/{contact} | お問い合わせ詳細（カテゴリ・タグ含む） | 不要 |
| POST | /api/v1/contacts | お問い合わせ新規作成 | 不要 |
| PUT | /api/v1/contacts/{contact} | お問い合わせ更新 | 不要 |
| DELETE | /api/v1/contacts/{contact} | お問い合わせ削除 | 不要 |

## 開発環境URL

| 画面・機能 | HTTPメソッド | URL |
| ---- | ---- | ---- |
| お問い合わせフォーム入力ページ | GET | http://localhost/ |
| お問い合わせフォーム確認ページ | POST | http://localhost/contacts/confirm |
| サンクスページ | GET | http://localhost/thanks |
| 管理画面 | GET | http://localhost/admin |
| お問い合わせ詳細ページ | GET | http://localhost/admin/contacts/{contact} |
| タグ編集ページ | GET | http://localhost/admin/tags/{tag}/edit |
| ログイン画面 | GET | http://localhost/login |
| 管理者登録画面 | GET | http://localhost/register |
| エクスポート機能 | GET | http://localhost/contacts/export |
| phpMyAdmin | GET | http://localhost:8080/ |

※ お問い合わせフォーム確認ページは、入力ページからのPOSTリクエストによって表示されます。

※ 管理画面、お問い合わせ詳細ページ、タグ編集ページ、CSVエクスポート機能の利用にはログインが必要です。

※ {contact}、{tag}には対象データのIDを指定してください。

※ エクスポート機能では、クエリパラメータによる検索条件の指定が可能です。条件未指定時は全件を新着順で出力します。

## ログインアカウント

`sail artisan migrate --seed` 後、以下の固定アカウントが使えます。

| ユーザー名 | メールアドレス | パスワード |
| ---- | ---- | ---- |
| Test User | test@example.com | password | 

## テスト

以下のコマンドで単体テストおよび機能テストを実行できます。

```bash
sail artisan test                  # 全テスト実行
sail artisan test --filter=Xxx    # クラス名・メソッド名で絞り込み
sail artisan test --coverage      # カバレッジを表示して全テスト実行
```
※ カバレッジの取得には、Xdebugなどのカバレッジドライバを有効にする必要があります。

## 作成者

xxxx