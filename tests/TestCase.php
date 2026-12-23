<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // テストでは Vite のビルド結果を使わない（npm run build なしで実行できるようにする）
        $this->withoutVite();
    }
}
