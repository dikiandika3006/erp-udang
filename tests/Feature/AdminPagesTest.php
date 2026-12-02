<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Smoke test: semua halaman admin bisa dibuka oleh super admin (database test di-seed data demo).
 * Jalankan: php artisan test --filter=AdminPagesTest
 */
class AdminPagesTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_all_admin_pages_render(): void
    {
        $admin = User::where('email', 'admin@erp-udang.test')->firstOrFail();
        $this->actingAs($admin);

        $failures = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! str_starts_with($uri, 'admin') || ! in_array('GET', $route->methods()) || str_contains($uri, 'logout')) {
                continue;
            }
            if (str_contains($uri, '{record}')) {
                $model = $route->getAction('controller');
                $resource = $model && method_exists(explode('@', $model)[0], 'getResource') ? explode('@', $model)[0]::getResource() : null;
                $record = $resource ? $resource::getModel()::query()->first() : null;
                if (! $record) {
                    continue;
                }
                $uri = str_replace('{record}', $record->getRouteKey(), $uri);
            }
            if (str_contains($uri, '{')) {
                continue;
            }
            $res = $this->get('/' . $uri);
            if (! in_array($res->status(), [200, 302, 403])) {
                $failures[] = $uri . ' => ' . $res->status() . ' ' . substr(strip_tags((string) $res->exception?->getMessage()), 0, 300);
            }
        }

        $this->assertSame([], $failures, implode("\n", $failures));
    }
}
