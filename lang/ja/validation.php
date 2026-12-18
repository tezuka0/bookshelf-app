<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | バリデーションエラー時のデフォルトメッセージ（日本語）。
    | 文言は設計書（シート2「エラーメッセージの設計」2026/12/16 コーチ回答）に合わせ、
    | 必須エラーは「〇〇は必須です。」、その他は「〇〇は〜で入力してください。」の形式で統一する。
    |
    */

    'accepted' => ':attributeを承認してください。',
    'accepted_if' => ':otherが:valueの場合、:attributeを承認してください。',
    'active_url' => ':attributeは有効なURL形式で入力してください。',
    'after' => ':attributeは:dateより後の日付で入力してください。',
    'after_or_equal' => ':attributeは:date以降の日付で入力してください。',
    'alpha' => ':attributeは英字のみで入力してください。',
    'alpha_dash' => ':attributeは英数字・ハイフン・アンダースコアのみで入力してください。',
    'alpha_num' => ':attributeは英数字のみで入力してください。',
    'array' => ':attributeは配列で指定してください。',
    'ascii' => ':attributeは半角英数字と記号のみで入力してください。',
    'before' => ':attributeは:dateより前の日付で入力してください。',
    'before_or_equal' => ':attributeは:date以前の日付で入力してください。',
    'between' => [
        'array' => ':attributeは:min〜:max個で指定してください。',
        'file' => ':attributeは:min〜:maxKBのファイルを指定してください。',
        'numeric' => ':attributeは:min〜:maxの範囲で入力してください。',
        'string' => ':attributeは:min〜:max文字で入力してください。',
    ],
    'boolean' => ':attributeはtrueかfalseで指定してください。',
    'can' => ':attributeに許可されていない値が含まれています。',
    'confirmed' => ':attributeが確認用の入力と一致しません。',
    'current_password' => 'パスワードが正しくありません。',
    'date' => ':attributeは有効な日付形式で入力してください。',
    'date_equals' => ':attributeは:dateと同じ日付で入力してください。',
    'date_format' => ':attributeは:format形式で入力してください。',
    'decimal' => ':attributeは小数点以下:decimal桁で入力してください。',
    'declined' => ':attributeを拒否してください。',
    'declined_if' => ':otherが:valueの場合、:attributeを拒否してください。',
    'different' => ':attributeと:otherは異なる値で入力してください。',
    'digits' => ':attributeは:digits桁で入力してください。',
    'digits_between' => ':attributeは:min〜:max桁で入力してください。',
    'dimensions' => ':attributeの画像サイズが正しくありません。',
    'distinct' => ':attributeの値が重複しています。',
    'doesnt_end_with' => ':attributeは次のいずれかで終わらないように入力してください：:values',
    'doesnt_start_with' => ':attributeは次のいずれかで始まらないように入力してください：:values',
    'email' => ':attributeはメール形式で入力してください。',
    'ends_with' => ':attributeは次のいずれかで終わるように入力してください：:values',
    'enum' => '選択された:attributeは正しくありません。',
    'exists' => '選択された:attributeは存在しません。',
    'extensions' => ':attributeは次のいずれかの拡張子のファイルを指定してください：:values',
    'file' => ':attributeはファイルを指定してください。',
    'filled' => ':attributeを入力してください。',
    'gt' => [
        'array' => ':attributeは:value個より多く指定してください。',
        'file' => ':attributeは:valueKBより大きいファイルを指定してください。',
        'numeric' => ':attributeは:valueより大きい値で入力してください。',
        'string' => ':attributeは:value文字より多く入力してください。',
    ],
    'gte' => [
        'array' => ':attributeは:value個以上指定してください。',
        'file' => ':attributeは:valueKB以上のファイルを指定してください。',
        'numeric' => ':attributeは:value以上の値で入力してください。',
        'string' => ':attributeは:value文字以上で入力してください。',
    ],
    'hex_color' => ':attributeは有効な16進数カラーコードで入力してください。',
    'image' => ':attributeは画像ファイルを指定してください。',
    'in' => '選択された:attributeは正しくありません。',
    'in_array' => ':attributeは:otherに含まれる値で入力してください。',
    'integer' => ':attributeは整数で入力してください。',
    'ip' => ':attributeは有効なIPアドレスで入力してください。',
    'ipv4' => ':attributeは有効なIPv4アドレスで入力してください。',
    'ipv6' => ':attributeは有効なIPv6アドレスで入力してください。',
    'json' => ':attributeは有効なJSON文字列で入力してください。',
    'lowercase' => ':attributeは小文字で入力してください。',
    'lt' => [
        'array' => ':attributeは:value個より少なく指定してください。',
        'file' => ':attributeは:valueKBより小さいファイルを指定してください。',
        'numeric' => ':attributeは:valueより小さい値で入力してください。',
        'string' => ':attributeは:value文字未満で入力してください。',
    ],
    'lte' => [
        'array' => ':attributeは:value個以下で指定してください。',
        'file' => ':attributeは:valueKB以下のファイルを指定してください。',
        'numeric' => ':attributeは:value以下の値で入力してください。',
        'string' => ':attributeは:value文字以内で入力してください。',
    ],
    'mac_address' => ':attributeは有効なMACアドレスで入力してください。',
    'max' => [
        'array' => ':attributeは:max個以下で指定してください。',
        'file' => ':attributeは:maxKB以下のファイルを指定してください。',
        'numeric' => ':attributeは:max以下の値で入力してください。',
        'string' => ':attributeは:max文字以内で入力してください。',
    ],
    'max_digits' => ':attributeは:max桁以下で入力してください。',
    'mimes' => ':attributeは次の形式のファイルを指定してください：:values',
    'mimetypes' => ':attributeは次の形式のファイルを指定してください：:values',
    'min' => [
        'array' => ':attributeは:min個以上指定してください。',
        'file' => ':attributeは:minKB以上のファイルを指定してください。',
        'numeric' => ':attributeは:min以上の値で入力してください。',
        'string' => ':attributeは:min文字以上で入力してください。',
    ],
    'min_digits' => ':attributeは:min桁以上で入力してください。',
    'missing' => ':attributeは指定しないでください。',
    'missing_if' => ':otherが:valueの場合、:attributeは指定しないでください。',
    'missing_unless' => ':otherが:valueでない場合、:attributeは指定しないでください。',
    'missing_with' => ':valuesが指定されている場合、:attributeは指定しないでください。',
    'missing_with_all' => ':valuesがすべて指定されている場合、:attributeは指定しないでください。',
    'multiple_of' => ':attributeは:valueの倍数で入力してください。',
    'not_in' => '選択された:attributeは正しくありません。',
    'not_regex' => ':attributeの形式が正しくありません。',
    'numeric' => ':attributeは数値で入力してください。',
    'password' => [
        'letters' => ':attributeには英字を1文字以上含めてください。',
        'mixed' => ':attributeには大文字と小文字をそれぞれ1文字以上含めてください。',
        'numbers' => ':attributeには数字を1文字以上含めてください。',
        'symbols' => ':attributeには記号を1文字以上含めてください。',
        'uncompromised' => 'この:attributeは過去に漏洩したことがあります。別の:attributeを入力してください。',
    ],
    'present' => ':attributeを指定してください。',
    'present_if' => ':otherが:valueの場合、:attributeを指定してください。',
    'present_unless' => ':otherが:valueでない場合、:attributeを指定してください。',
    'present_with' => ':valuesが指定されている場合、:attributeを指定してください。',
    'present_with_all' => ':valuesがすべて指定されている場合、:attributeを指定してください。',
    'prohibited' => ':attributeは入力できません。',
    'prohibited_if' => ':otherが:valueの場合、:attributeは入力できません。',
    'prohibited_unless' => ':otherが:valuesでない場合、:attributeは入力できません。',
    'prohibits' => ':attributeを入力する場合、:otherは入力できません。',
    'regex' => ':attributeの形式が正しくありません。',
    'required' => ':attributeは必須です。',
    'required_array_keys' => ':attributeには次の項目を含めてください：:values',
    'required_if' => ':otherが:valueの場合、:attributeは必須です。',
    'required_if_accepted' => ':otherを承認した場合、:attributeは必須です。',
    'required_unless' => ':otherが:valuesでない場合、:attributeは必須です。',
    'required_with' => ':valuesを入力する場合、:attributeは必須です。',
    'required_with_all' => ':valuesをすべて入力する場合、:attributeは必須です。',
    'required_without' => ':valuesを入力しない場合、:attributeは必須です。',
    'required_without_all' => ':valuesをいずれも入力しない場合、:attributeは必須です。',
    'same' => ':attributeと:otherが一致しません。',
    'size' => [
        'array' => ':attributeは:size個で指定してください。',
        'file' => ':attributeは:sizeKBのファイルを指定してください。',
        'numeric' => ':attributeは:sizeで入力してください。',
        'string' => ':attributeは:size文字で入力してください。',
    ],
    'starts_with' => ':attributeは次のいずれかで始まるように入力してください：:values',
    'string' => ':attributeは文字列で入力してください。',
    'timezone' => ':attributeは有効なタイムゾーンで入力してください。',
    'unique' => 'その:attributeは既に使用されています。',
    'uploaded' => ':attributeのアップロードに失敗しました。',
    'uppercase' => ':attributeは大文字で入力してください。',
    'url' => ':attributeは有効なURL形式で入力してください。',
    'ulid' => ':attributeは有効なULIDで入力してください。',
    'uuid' => ':attributeは有効なUUIDで入力してください。',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | 「属性名.ルール名」の形で、特定の項目だけ文言を変える。
    |
    */

    'custom' => [
        // ISBN は文字数ではなく「桁」で案内する（size:13）
        'isbn' => [
            'size' => ':attributeは13桁で入力してください。',
        ],
        // 評価は min:1|max:5 のどちらに違反しても同じ文言にする
        'rating' => [
            'min' => ':attributeは1〜5の整数で入力してください。',
            'max' => ':attributeは1〜5の整数で入力してください。',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | :attribute に入る項目名（日本語）。
    |
    */

    'attributes' => [
        // 会員登録・ログイン（Fortify）
        'name' => 'お名前',
        'email' => 'メールアドレス',
        'password' => 'パスワード',

        // 書籍
        'title' => 'タイトル',
        'author' => '著者名',
        'isbn' => 'ISBN',
        'published_date' => '出版日',
        'description' => '説明',
        'image_url' => '画像URL',
        'genres' => 'ジャンル',
        'genres.*' => 'ジャンル',

        // レビュー
        'rating' => '評価',
        'comment' => 'コメント',
    ],

];
