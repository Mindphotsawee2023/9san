<?php

namespace Tests\Feature;

use App\Filament\Pages\DisplaySettings;
use App\Models\User;
use App\Support\AdminDisplay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function staff(?array $preferences = null): User
    {
        $user = User::factory()->create(['username' => 'staff', 'role' => User::ROLE_STAFF, 'is_active' => true]);
        $user->forceFill(['ui_preferences' => $preferences])->save();

        return $user;
    }

    public function test_new_accounts_get_the_easy_to_read_look(): void
    {
        $this->actingAs($this->staff());

        $this->get('/admin')
            ->assertOk()
            ->assertSee('html.fi{font-size:112.5%}', false)
            ->assertSee("localStorage.setItem('filament:theme:mode', 'light')", false)
            ->assertSee('html.fi:not(.dark){--gray-400', false)
            ->assertSee('การแสดงผล');
    }

    public function test_login_page_is_light_and_readable_too(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('html.fi{font-size:112.5%}', false)
            ->assertSee("localStorage.setItem('filament:theme:mode', 'light')", false);
    }

    public function test_each_person_saves_their_own_look(): void
    {
        $staff = $this->staff();
        $other = User::factory()->create(['username' => 'other', 'is_active' => true]);
        $this->actingAs($staff);

        Livewire::test(DisplaySettings::class)
            ->assertSet('data.size', 'l')
            ->set('data.size', 'xl')
            ->set('data.mode', 'dark')
            ->set('data.contrast', 'normal')
            ->set('data.tone', 'c')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(DisplaySettings::getUrl());

        $this->assertSame(['mode' => 'dark', 'size' => 'xl', 'contrast' => 'normal', 'tone' => 'c'], $staff->fresh()->ui_preferences);
        $this->assertNull($other->fresh()->ui_preferences);

        $this->get('/admin')
            ->assertSee('html.fi{font-size:125%}', false)
            ->assertSee("localStorage.setItem('filament:theme:mode', 'dark')", false)
            ->assertDontSee('html.fi:not(.dark){--gray-400', false);
    }

    public function test_reset_returns_to_the_recommended_look(): void
    {
        $staff = $this->staff(['mode' => 'dark', 'size' => 'm', 'contrast' => 'normal', 'tone' => 'b']);
        $this->actingAs($staff);

        Livewire::test(DisplaySettings::class)->callAction('reset');

        $this->assertSame(AdminDisplay::DEFAULTS, $staff->fresh()->ui_preferences);
    }

    public function test_unknown_values_fall_back_to_defaults(): void
    {
        $this->assertSame(
            ['mode' => 'dark', 'size' => 'l', 'contrast' => 'high', 'tone' => 'a'],
            AdminDisplay::resolve(['mode' => 'dark', 'size' => '}</style><script>', 'tone' => ['x']]),
        );

        Livewire::actingAs($this->staff())
            ->test(DisplaySettings::class)
            ->set('data.size', 'huge')
            ->call('save')
            ->assertHasErrors(['data.size']);
    }
}
