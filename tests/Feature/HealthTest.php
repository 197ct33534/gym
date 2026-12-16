<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Livewire\LivewireManager;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_home_loads_built_assets(): void
    {
        $this->get('/')->assertOk()->assertSee('FIT90')->assertSee('/build/assets/');
    }

    public function test_application_boots_with_livewire(): void
    {
        $this->assertInstanceOf(LivewireManager::class, app('livewire'));
        $this->get('/up')->assertOk();
    }

    public function test_database_is_reachable(): void
    {
        $this->assertSame(1, (int) DB::scalar('SELECT 1'));

        if (DB::getDriverName() === 'mysql') {
            $this->assertSame('fit90_test', DB::getDatabaseName());
            $this->assertStringStartsWith('8.', DB::scalar('SELECT VERSION()'));
        }
    }
}
