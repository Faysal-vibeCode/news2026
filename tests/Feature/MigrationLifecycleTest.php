<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Verifies P02-T03, P02-T04, and P02-T05 against the isolated disposable test database.
 */
class MigrationLifecycleTest extends TestCase
{
    private function assertIsolatedTestDatabase(): void
    {
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('news_app_test', DB::connection()->getDatabaseName());
    }

    public function test_p02_t03_t04_t05_migrations_can_rollback_and_reapply_cleanly_on_test_database(): void
    {
        $this->assertIsolatedTestDatabase();

        $exitFresh = Artisan::call('migrate:fresh', ['--no-interaction' => true]);
        $this->assertSame(0, $exitFresh);

        $this->assertTrue(Schema::hasTable('articles'));
        $this->assertTrue(Schema::hasTable('audit_logs'));
        $this->assertTrue(Schema::hasTable('article_duplicate_keys'));

        $steps = DB::table('migrations')->where('migration', '>=', '2026_12_04_000105_create_articles_tables')->count();
        $exitRollback = Artisan::call('migrate:rollback', ['--step' => $steps, '--no-interaction' => true]);
        $this->assertSame(0, $exitRollback);

        $this->assertFalse(Schema::hasTable('audit_logs'));
        $this->assertFalse(Schema::hasTable('articles'));
        $this->assertFalse(Schema::hasTable('article_duplicate_keys'));
        $this->assertTrue(Schema::hasTable('users'));

        $exitReapply = Artisan::call('migrate', ['--no-interaction' => true]);
        $this->assertSame(0, $exitReapply);

        $this->assertTrue(Schema::hasTable('articles'));
        $this->assertTrue(Schema::hasTable('social_attempts'));
        $this->assertTrue(Schema::hasTable('audit_logs'));
        $this->assertTrue(Schema::hasIndex('article_duplicate_keys', ['term', 'translation_id'], 'primary'));
    }
}
