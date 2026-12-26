<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;

trait IsolatedRefreshDatabase
{
    use RefreshDatabase {
        restoreInMemoryDatabase as private restoreCachedDatabase;
    }

    protected function restoreInMemoryDatabase(): void
    {
        $this->restoreCachedDatabase();
        self::verifyDatabase($this->app);
    }

    protected function beforeRefreshingDatabase(): void
    {
        self::verifyDatabase($this->app);
    }
}
