# BookShelf 書籍レビューアプリ

## 概要

（作成中）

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
        varchar isbn UK "13桁"
        date published_date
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
```

- 中間テーブル（book_genre・favorites・review_likes）は、2つの外部キーの組み合わせに UNIQUE 制約を付けて二重登録を防ぐ。
- 書籍を削除すると、レビュー・お気に入り・ジャンルの紐付けも削除される（cascade）。レビューを削除すると、そのいいねも削除される。
- 書籍が紐付いているジャンルは削除できない。外部キーは cascade とし、削除の拒否は GenreController@destroy で紐付く書籍数を調べて行う。

## 環境構築手順

（作成中）

## 使用技術

（作成中）

## APIエンドポイント一覧

| メソッド | URI                  | 説明                                                                   | 成功時 |
| -------- | -------------------- | ---------------------------------------------------------------------- | ------ |
| GET      | /api/v1/books        | 書籍一覧（`keyword`・`genre_id`・`page`・`per_page` で検索・絞り込み） | 200    |
| GET      | /api/v1/books/{book} | 書籍詳細（ジャンル・レビューつき）                                     | 200    |
| POST     | /api/v1/books        | 書籍登録                                                               | 201    |
| PUT      | /api/v1/books/{book} | 書籍更新                                                               | 200    |
| DELETE   | /api/v1/books/{book} | 書籍削除                                                               | 204    |

認証は不要です。存在しない ID は 404、バリデーションエラーは 422 を JSON で返します。

## 開発環境URL

（作成中）

## 作成者

（作成中）
