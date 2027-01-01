# BookShelf 書籍レビューアプリ

## 概要

書籍を登録し、レビューを投稿・共有できる Web アプリケーションです。読んだ本の感想を残し、ほかの人の評価を参考に次に読む本を探せるようにすることを目的としています。

### 実装した機能

| 機能                           | 内容                                                                                               | ログイン |
| ------------------------------ | -------------------------------------------------------------------------------------------------- | -------- |
| 会員登録・ログイン・ログアウト | Laravel Fortify による認証。エラーメッセージは日本語で表示                                         | -        |
| 書籍一覧・詳細                 | 新しい順に10件ずつ表示。詳細ではジャンルとレビューも表示                                           | 不要     |
| 書籍の検索・並び替え           | キーワード（タイトル・著者名）とジャンルで絞り込み、新しい順・古い順・評価順・タイトル順に並び替え | 不要     |
| 書籍の登録・編集・削除         | 編集と削除は登録した本人だけが可能                                                                 | 必要     |
| ISBN 検索                      | 13桁の ISBN から書籍情報を取得し、登録・編集フォームに自動入力（Google Books API）                 | 必要     |
| レビューの投稿・編集・削除     | 5段階の評価とコメント。編集と削除は投稿した本人だけが可能                                          | 必要     |
| お気に入り                     | 書籍のお気に入り登録・解除と、お気に入り一覧                                                       | 必要     |
| レビューへのいいね             | いいねの追加・解除と件数の表示                                                                     | 必要     |
| 評価ランキング                 | レビューの平均評価が高い順に上位10件を表示                                                         | 不要     |
| マイ読書レポート               | 自分のレビューを集計し、件数・平均評価・評価分布・高評価書籍 TOP5・ジャンル別評価傾向を表示        | 必要     |
| 読書計画                       | 書籍ごとに読み終える期日を登録し、進行中・完了・期限切れで管理。操作は本人だけが可能               | 必要     |
| リマインダー通知               | 期日の3日前・当日・3日後にアプリ内で通知。未読件数の表示と既読の操作                               | 必要     |
| ジャンル管理                   | ジャンルの登録・編集・削除と、ジャンル別の書籍一覧。書籍が紐付くジャンルは削除できない             | 必要     |
| 公開 API                       | 外部アプリ向けの書籍 CRUD（JSON）。登録・更新・削除は Sanctum のトークン認証                       | トークン |

## ER図

```mermaid
erDiagram
    users ||--o{ books : "登録する"
    users ||--o{ reviews : "投稿する"
    users ||--o{ favorites : "お気に入りする"
    users ||--o{ review_likes : "いいねする"
    books ||--o{ book_genre : ""
    genres ||--o{ book_genre : ""
    books ||--o{ reviews : ""
    books ||--o{ favorites : ""
    reviews ||--o{ review_likes : ""
    users ||--o{ reading_plans : "計画する"
    books ||--o{ reading_plans : ""
    users ||--o{ notifications : "受け取る"

    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at "NULL可"
        varchar password
        varchar remember_token "NULL可"
        timestamp created_at
        timestamp updated_at
    }

    books {
        bigint id PK
        bigint user_id FK "登録者"
        varchar title
        varchar author
        varchar isbn UK "13桁・NULL可"
        date published_date "NULL可"
        text description "NULL可"
        varchar image_url "NULL可"
        timestamp created_at
        timestamp updated_at
    }

    genres {
        bigint id PK
        varchar name UK
        timestamp created_at
        timestamp updated_at
    }

    book_genre {
        bigint id PK
        bigint book_id FK
        bigint genre_id FK
        timestamp created_at
        timestamp updated_at
    }

    reviews {
        bigint id PK
        bigint user_id FK "投稿者"
        bigint book_id FK
        tinyint rating "1〜5"
        text comment
        timestamp created_at
        timestamp updated_at
    }

    favorites {
        bigint id PK
        bigint user_id FK
        bigint book_id FK
        timestamp created_at
        timestamp updated_at
    }

    review_likes {
        bigint id PK
        bigint user_id FK
        bigint review_id FK
        timestamp created_at
        timestamp updated_at
    }


    reading_plans {
        bigint id PK
        bigint user_id FK "計画者"
        bigint book_id FK
        date target_date "期日"
        varchar status "in_progress / completed / expired"
        timestamp completed_at "NULL可"
        timestamp created_at
        timestamp updated_at
    }

    notifications {
        char id PK "UUID"
        varchar type
        varchar notifiable_type
        bigint notifiable_id "通知先のユーザー"
        text data "JSON"
        timestamp read_at "NULL可"
        timestamp created_at
        timestamp updated_at
    }
```

- 中間テーブル（book_genre・favorites・review_likes）は、2つの外部キーの組み合わせに UNIQUE 制約を付けて二重登録を防ぐ。
- 書籍を削除すると、レビュー・お気に入り・ジャンルの紐付けも削除される（cascade）。レビューを削除すると、そのいいねも削除される。
- 書籍が紐付いているジャンルは削除できない。外部キーは cascade とし、削除の拒否は GenreController@destroy で紐付く書籍数を調べて行う。
- ユーザーまたは書籍を削除すると、読書計画も削除される（cascade）。
- notifications は Laravel 標準の通知テーブル。notifiable_type と notifiable_id で通知先を表すため、外部キー制約はない。

## 環境構築手順

### 必要なもの

- Git
- Docker Desktop（起動しておく）

ポート 80・3306・5173・8080 を使います。ほかのアプリが使っている場合は、先に停止してください。

### 1. リポジトリをクローンする

```bash
git clone https://github.com/tezuka0/bookshelf-app.git
cd bookshelf-app
```

### 2. PHP のパッケージをインストールする

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
    laravelsail/php82-composer:latest \
    composer install
```

### 3. `.env` を作成する

```bash
cp .env.example .env
```

`.env` を開き、データベースの接続情報を次の内容に書き換えます。`DB_HOST` は `127.0.0.1` ではなく、コンテナ名の `mysql` です。

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

ISBN 検索で使う Google Books API のキーも設定します。[Google Cloud Console](https://console.cloud.google.com/) で Books API を有効にし、API キーを作成してください。空のままでも、ISBN 検索以外の機能は動作します。

```env
GOOGLE_BOOKS_API_KEY=取得したAPIキー
```

### 4. コンテナを起動する

```bash
./vendor/bin/sail up -d
```

初回はイメージの作成に数分かかります。

Apple シリコンの Mac で `no matching manifest for linux/arm64/v8` というエラーが出た場合は、`compose.yaml` の `mysql` に `platform: 'linux/amd64'` を追加してください。

### 5. アプリケーションキーを生成する

```bash
./vendor/bin/sail artisan key:generate
```

### 6. テーブルを作成し、初期データを入れる

```bash
./vendor/bin/sail artisan migrate --seed
```

データベースに接続できないというエラー（`Connection refused` など）が出た場合は、MySQL の起動が終わっていません。30秒ほど待ってからもう一度実行してください。

データを初期状態に戻したいときは、次のコマンドを使います。

```bash
./vendor/bin/sail artisan migrate:fresh --seed
```

### 7. フロントエンドを準備する

```bash
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

`npm run dev` は、画面を表示する間は実行したままにしてください。

### 8. 動作を確認する

http://localhost を開くと、書籍一覧が表示されます。次の初期ユーザーでログインできます。

| メールアドレス     | パスワード |
| ------------------ | ---------- |
| yamada@example.com | password   |

### 日次バッチ（読書計画の期限切れとリマインダー通知）

毎日 20:00 に `reading-plans:run-daily` を実行し、期日を過ぎた計画を期限切れに変更してから、リマインダー通知を送ります。開発環境でスケジュールを動かすには、次のコマンドを実行したままにしてください。

```bash
./vendor/bin/sail artisan schedule:work
```

20:00 を待たずに確認したいときは、直接実行できます。

```bash
./vendor/bin/sail artisan reading-plans:run-daily
```

初期データを入れた当日に実行すると、山田太郎（yamada@example.com）の計画1件が期限切れになり、通知が3件届きます。通知の対象は期日との日付の一致で選ぶため、1日1回の実行では同じ通知は重複しません（手動で同じ日に2回実行した場合は、もう一度届きます）。

### テストの実行

```bash
./vendor/bin/sail artisan test
./vendor/bin/sail artisan test --coverage
```

テストは専用のデータベース `testing` を使うため、開発用のデータは変わりません。

## 使用技術

| 分類           | 技術                                       |
| -------------- | ------------------------------------------ |
| 言語           | PHP 8.5                                    |
| フレームワーク | Laravel 10                                 |
| 認証           | Laravel Fortify、Laravel Sanctum（API）    |
| データベース   | MySQL 8.4                                  |
| フロントエンド | Blade、Tailwind CSS 3、Alpine.js 3、Vite 5 |
| 外部 API       | Google Books API                           |
| 開発環境       | Docker、Laravel Sail、phpMyAdmin           |
| テスト         | PHPUnit 10                                 |
| コード整形     | Laravel Pint                               |

## APIエンドポイント一覧

| メソッド | URI                  | 説明                                                                   | 認証 | 成功時 |
| -------- | -------------------- | ---------------------------------------------------------------------- | ---- | ------ |
| GET      | /api/v1/books        | 書籍一覧（`keyword`・`genre_id`・`page`・`per_page` で検索・絞り込み） | 不要 | 200    |
| GET      | /api/v1/books/{book} | 書籍詳細（ジャンル・レビューつき）                                     | 不要 | 200    |
| POST     | /api/v1/books        | 書籍登録（トークンのユーザーが登録者になる）                           | 必要 | 201    |
| PUT      | /api/v1/books/{book} | 書籍更新（登録者本人のみ）                                             | 必要 | 200    |
| DELETE   | /api/v1/books/{book} | 書籍削除（登録者本人のみ）                                             | 必要 | 204    |

エラーは JSON で返します。

| ステータス | 返る場合                           |
| ---------- | ---------------------------------- |
| 401        | トークンがない、または正しくない   |
| 403        | 他人の書籍を更新・削除しようとした |
| 404        | 書籍が存在しない                   |
| 422        | 入力内容に誤りがある               |

### 認証のしかた

認証には Laravel Sanctum の API トークンを使います。次のコマンドで、初期ユーザーのトークンを発行できます。

```bash
./vendor/bin/sail artisan tinker --execute='echo App\Models\User::where("email", "yamada@example.com")->first()->createToken("api")->plainTextToken;'
```

表示されたトークンを、`Authorization` ヘッダーに付けて送ります。

```bash
curl -X DELETE -H "Authorization: Bearer 発行したトークン" http://localhost/api/v1/books/1
```

初期データの登録者はランダムに決まるため、トークンのユーザーが登録していない書籍では 403 が返ります。

## 開発環境URL

| 画面             | URL                           |
| ---------------- | ----------------------------- |
| アプリケーション | http://localhost              |
| 会員登録         | http://localhost/register     |
| ログイン         | http://localhost/login        |
| 公開 API         | http://localhost/api/v1/books |
| phpMyAdmin       | http://localhost:8080         |

## 作成者

手塚 誉幸
