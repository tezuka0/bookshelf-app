<?php

namespace Tests\Unit\Models;

use App\Models\Book;
use App\Models\Genre;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenreTest extends TestCase
{
    use RefreshDatabase;

    // books：ジャンルが付いた書籍だけを取得できる
    public function test_books_returns_books_of_the_genre(): void
    {
        $genre = Genre::factory()->create();
        $book = Book::factory()->hasAttached($genre)->create();
        Book::factory()->hasAttached(Genre::factory())->create();

        $this->assertSame([$book->id], $genre->books->pluck('id')->all());
    }
}
