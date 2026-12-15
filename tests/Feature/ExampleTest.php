<?php

namespace Tests\Feature;

use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(StarterDataSeeder::class);
    }

    public function test_home_page_shows_owner_welcome_and_purposes(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('จากความทรงจำ...สู่พื้นที่แห่งความหมาย')
            ->assertSee('พื้นที่สำหรับการทำงาน')
            ->assertSee('data-fab', false);
    }

    public function test_language_choice_is_remembered(): void
    {
        $this->get('/?lang=en')->assertOk()->assertSee('From memories to a place of meaning');
        $this->get('/')->assertSee('A space to work');
        $this->get('/?lang=zh-CN')->assertOk()->assertSee('从回忆到有意义的空间');
    }

    public function test_display_panel_has_a_text_size_slider(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('ขนาดตัวอักษร')
            ->assertSee('type="range" id="text-size" min="90" max="130" step="5" value="100" data-set-size', false)
            ->assertSee('<label class="fab-label" for="text-size">', false)
            // Saved size is applied in <head> before paint.
            ->assertSee("localStorage.getItem('moments.size')", false);

        $this->get('/?lang=en')->assertSee('Text size')->assertSee('Reset');
        $this->get('/?lang=zh-CN')->assertSee('字体大小')->assertSee('恢复默认');
    }

    public function test_menu_pages_do_not_break(): void
    {
        foreach (['/gallery', '/stories', '/courses', '/contact', '/feedback'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
