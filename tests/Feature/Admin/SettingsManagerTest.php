<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\SettingsManager;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsManagerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_render_the_settings_page(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'avatar' => 'avatars/admin.jpg',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('Nom du site')
            ->assertSee('storage/avatars/admin.jpg?v=');
    }

    public function test_admin_can_save_store_settings(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin);

        Livewire::test(SettingsManager::class)
            ->set('siteName', 'Atelier Élégance')
            ->call('saveSettings')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('settings', [
            'key' => 'site_name',
            'value' => 'Atelier Élégance',
        ]);
    }
}
