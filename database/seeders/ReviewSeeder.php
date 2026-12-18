<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // email => users.id / isbn => books.id の対応表
        $users = User::pluck('id', 'email');
        $books = Book::pluck('id', 'isbn');

        // ISBN ごとに [投稿者の email, rating, comment] を並べる（計32件）
        $reviews = [
            // 吾輩は猫である
            '9784101010014' => [
                ['suzuki@example.com', 4, '猫の視点から見た人間の滑稽さがユーモラスで、明治の作品なのに今読んでも笑えました。'],
                ['tanaka@example.com', 3, '語り口は面白いものの、脱線が多く長いので途中で少し中だるみを感じました。'],
                ['takahashi@example.com', 5, '登場人物たちの高尚ぶった会話が皮肉たっぷりで、読み返すたびに新しい発見があります。'],
            ],
            // 人を動かす
            '9784422100524' => [
                ['yamada@example.com', 5, '「批判も非難もしない」という原則を意識するだけで、職場の会話が穏やかになりました。'],
                ['sato@example.com', 4, '具体的なエピソードが多く読みやすいです。当たり前のことほど実践が難しいと痛感しました。'],
                ['takahashi@example.com', 4, '相手の名前を覚える、聞き手に回るなど、すぐに試せるヒントが詰まっています。'],
            ],
            // リーダブルコード
            '9784873115658' => [
                ['yamada@example.com', 5, '変数名の付け方ひとつでコードの読みやすさが大きく変わると実感。新人研修にも使いたい一冊です。'],
                ['suzuki@example.com', 5, '薄くて読みやすいのに内容が濃いです。コメントに「なぜ」を書く習慣がつきました。'],
                ['tanaka@example.com', 4, 'ネストを浅くする早期リターンの話がすぐ役立ちました。例がもう少し多言語だと嬉しいです。'],
                ['sato@example.com', 4, 'レビューで指摘されがちなポイントが体系的にまとまっていて、チームの共通認識づくりに便利です。'],
            ],
            // 7つの習慣
            '9784863940246' => [
                ['suzuki@example.com', 5, '「重要だが緊急でないこと」に時間を使うという考え方で、毎週の予定の立て方が変わりました。'],
                ['tanaka@example.com', 4, '内容は素晴らしいですが分量が多いので、一度に読まず章ごとに実践しながら読むのがおすすめです。'],
                ['takahashi@example.com', 3, '理念には共感しますが、抽象的な部分が多く、自分の生活に落とし込むのに苦労しました。'],
            ],
            // 坊っちゃん
            '9784101010021' => [
                ['yamada@example.com', 4, '主人公のまっすぐすぎる性格が痛快で、テンポよく一気に読めました。'],
                ['sato@example.com', 5, '清とのやりとりが温かく、最後の一文で胸が熱くなりました。何度読んでも好きな作品です。'],
            ],
            // サピエンス全史
            '9784309226712' => [
                ['tanaka@example.com', 5, '「虚構を信じる力」が人類を発展させたという視点に目から鱗でした。歴史の見方が変わります。'],
                ['sato@example.com', 4, '農業革命が必ずしも人を幸せにしなかったという指摘が印象的。上下巻ですが飽きずに読めました。'],
                ['takahashi@example.com', 4, '壮大なテーマをわかりやすい言葉で語っていて、普段歴史書を読まない人にもすすめやすいです。'],
            ],
            // Clean Code
            '9784048930598' => [
                ['yamada@example.com', 4, '関数は小さく一つのことだけをする、という原則を改めて意識するようになりました。'],
                ['suzuki@example.com', 3, '学ぶことは多いですが、Java の例が中心なので他言語の人は読み替えが必要です。'],
                ['takahashi@example.com', 5, 'テストやエラー処理の章まで含めて、プロとしての姿勢を学べる一冊。手元に置いて読み返しています。'],
            ],
            // 嫌われる勇気
            '9784478025819' => [
                ['suzuki@example.com', 5, '「課題の分離」という考え方で、人間関係の悩みがずいぶん軽くなりました。'],
                ['tanaka@example.com', 4, '対話形式なので難しい心理学の話もすっと入ってきます。青年の反論に共感しながら読みました。'],
                ['sato@example.com', 3, '考え方は興味深いものの、極端に感じる部分もあり、すべてを受け入れるのは難しかったです。'],
            ],
            // 火花
            '9784163902302' => [
                ['yamada@example.com', 3, '芸人の世界の空気感はリアルですが、純文学らしい文体に慣れるまで少し時間がかかりました。'],
                ['takahashi@example.com', 4, '神谷さんという強烈な先輩の存在感がすごい。笑いに人生をかける姿に切なさを覚えました。'],
            ],
            // FACTFULNESS
            '9784822289607' => [
                ['yamada@example.com', 5, '冒頭のクイズで自分の思い込みの強さに驚きました。ニュースの見方が確実に変わります。'],
                ['suzuki@example.com', 4, 'データで世界は良くなっていると示しつつ、楽観しすぎない姿勢にも好感が持てました。'],
                ['tanaka@example.com', 5, '10の本能の整理がわかりやすく、仕事で数字を扱うときの心構えとしても役立っています。'],
            ],
            // コンテナ物語
            '9784822251468' => [
                ['sato@example.com', 4, '箱ひとつが世界経済を変えたという話がドラマチックで、物流への見方が変わりました。'],
                ['takahashi@example.com', 5, '港湾労働者や規制との戦いなど、技術だけでなく社会の変化まで描かれていて読み応えがあります。'],
                ['yamada@example.com', 3, '内容は興味深いですが、数字や固有名詞が多く、後半はやや読み進めにくかったです。'],
            ],
        ];

        foreach ($reviews as $isbn => $bookReviews) {
            foreach ($bookReviews as [$email, $rating, $comment]) {
                Review::create([
                    'user_id' => $users[$email],
                    'book_id' => $books[$isbn],
                    'rating' => $rating,
                    'comment' => $comment,
                ]);
            }
        }
    }
}
