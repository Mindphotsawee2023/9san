<?php

namespace Tests\Feature;

use App\Filament\Resources\AppOrders\Pages\ListAppOrders;
use App\Filament\Resources\AppOrders\Pages\ViewAppOrder;
use App\Filament\Resources\ShowcaseApps\Pages\EditShowcaseApp;
use App\Filament\Resources\ShowcaseApps\Pages\ListShowcaseApps;
use App\Filament\Resources\ShowcaseApps\Widgets\AppOrderStats;
use App\Filament\Widgets\AppSalesStats;
use App\Models\AppOrder;
use App\Models\PaymentAccount;
use App\Models\ShowcaseApp;
use App\Models\User;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AppOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(StarterDataSeeder::class);
        $this->owner = User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]);
    }

    private function app(float $price = 990, bool $published = true): ShowcaseApp
    {
        return ShowcaseApp::create(['title' => ['th' => 'แอปขาย', 'en' => 'Sale App'], 'price' => $price, 'is_published' => $published]);
    }

    private ?PaymentAccount $account = null;

    private function withAccount(): PaymentAccount
    {
        return $this->account = PaymentAccount::create(['bank_name' => 'กสิกรไทย', 'holder' => 'สวนเรา', 'account_number' => '123-4-56789-0', 'promptpay' => '0812345678']);
    }

    private function orderData(array $override = []): array
    {
        return array_merge([
            'payment_account_id' => $this->account?->id,
            'customer_name' => 'สมชาย ใจดี',
            'phone' => '081-234-5678',
            'email' => 'buyer@example.com',
            'line_id' => '@somchai',
            'note' => 'ขอใบเสร็จด้วย',
            'slip' => UploadedFile::fake()->image('slip.jpg'),
            'consent' => '1',
        ], $override);
    }

    public function test_price_is_shown_and_order_button_needs_a_payment_account(): void
    {
        $app = $this->app(1290);
        $free = ShowcaseApp::create(['title' => ['th' => 'แอปฟรี'], 'price' => 0, 'is_published' => true]);

        $this->get('/apps')->assertOk()->assertSee('1,290 บาท')->assertSee('ฟรี');
        $this->get('/apps/'.$app->slug)->assertOk()->assertSee('1,290 บาท')->assertDontSee(route('apps.order', $app));
        $this->get(route('apps.order', $app))->assertNotFound();

        $this->withAccount();
        $this->get('/apps/'.$app->slug)->assertSee(route('apps.order', $app));
        $this->get('/apps/'.$free->slug)->assertDontSee(route('apps.order', $free));
        $this->get(route('apps.order', $free))->assertNotFound();
        $this->get(route('apps.order', $app))->assertOk()->assertSee('123-4-56789-0')->assertSee('LINE ID')->assertSee('1,290 บาท');
    }

    public function test_visitor_orders_with_a_slip_and_sees_the_order_code(): void
    {
        $this->withAccount();
        $app = $this->app();

        $this->post(route('apps.order.store', $app), $this->orderData())
            ->assertRedirect(route('apps.order.done', $app));

        $order = AppOrder::sole();
        $this->assertMatchesRegularExpression('/^APP-\d{6}-[2-9A-HJ-NP-Z]{5}$/', $order->code);
        $this->assertSame('pending', $order->status);
        $this->assertSame('@somchai', $order->line_id);
        $this->assertSame('แอปขาย', $order->app_title);
        $this->assertEquals(990, (float) $order->amount);
        $this->assertNotNull($order->consent_at);
        $this->assertSame($this->account->id, $order->payment_account_id);
        $this->assertSame('กสิกรไทย · 123-4-56789-0 · สวนเรา', $order->payment_account_label);
        Storage::disk('local')->assertExists($order->slip_path);
        $this->assertStringStartsWith(AppOrder::SLIP_DIR.'/', $order->slip_path);
        Storage::disk('public')->assertMissing($order->slip_path);

        $this->get(route('apps.order.done', $app))->assertOk()->assertSee($order->code)->assertSee('รอตรวจสลิป')->assertSee('กสิกรไทย · 123-4-56789-0');
    }

    public function test_very_long_email_stops_at_the_length_rule(): void
    {
        $this->withAccount();
        $app = $this->app();

        // bail: the length rule fails first, so the slower email check never runs.
        $this->post(route('apps.order.store', $app), $this->orderData(['email' => str_repeat('a', 5000).'@example.com']))
            ->assertSessionHasErrors(['email' => __('validation.max.string', ['attribute' => __('อีเมล'), 'max' => 150])]);
        $this->assertSame(0, AppOrder::count());
    }

    public function test_order_form_requires_slip_contact_and_consent(): void
    {
        $this->withAccount();
        $app = $this->app();

        $this->post(route('apps.order.store', $app), $this->orderData(['slip' => null, 'email' => 'nope', 'consent' => null, 'line_id' => 'bad id!']))
            ->assertSessionHasErrors(['slip', 'email', 'consent', 'line_id']);
        $this->post(route('apps.order.store', $app), $this->orderData(['slip' => UploadedFile::fake()->create('x.exe', 10)]))
            ->assertSessionHasErrors(['slip']);
        $this->post(route('apps.order.store', $app), $this->orderData(['line_id' => '']))->assertSessionHasNoErrors();

        // Honeypot: nothing is stored.
        $this->post(route('apps.order.store', $app), $this->orderData(['website' => 'spam.example']))->assertRedirect(route('apps.show', $app));
        $this->assertSame(1, AppOrder::count());

        // Unpublished apps cannot be ordered.
        $hidden = $this->app(500, false);
        $this->post(route('apps.order.store', $hidden), $this->orderData())->assertNotFound();
    }

    public function test_done_page_without_an_order_goes_back_to_the_app(): void
    {
        $app = $this->app();
        $this->get(route('apps.order.done', $app))->assertRedirect(route('apps.show', $app));
    }

    public function test_owner_confirms_payment_cancels_and_sees_the_slip(): void
    {
        $this->withAccount();
        $app = $this->app();
        $this->post(route('apps.order.store', $app), $this->orderData());
        $order = AppOrder::sole();

        $staff = User::factory()->create(['username' => 'staff', 'role' => User::ROLE_STAFF, 'is_active' => true]);
        $this->actingAs($staff)->get('/admin/app-orders')->assertForbidden();
        $this->actingAs($staff)->get(route('admin.slips.app-order', $order))->assertForbidden();

        $this->actingAs($this->owner);
        $this->get('/admin/app-orders')->assertOk()->assertSee('สมชาย ใจดี');
        $this->get(route('admin.slips.app-order', $order))->assertOk();

        Livewire::test(ListAppOrders::class)->assertCanSeeTableRecords([$order]);
        Livewire::test(ViewAppOrder::class, ['record' => $order->getRouteKey()])
            ->assertSee('@somchai')
            ->callAction('markPaid');
        $order->refresh();
        $this->assertSame('paid', $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame($this->owner->id, $order->checked_by);

        Livewire::test(ViewAppOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('cancel', ['reason' => 'ลูกค้าขอยกเลิก']);
        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('ลูกค้าขอยกเลิก', $order->cancel_reason);

        Livewire::test(ViewAppOrder::class, ['record' => $order->getRouteKey()])->callAction('reopen');
        $this->assertSame('pending', $order->refresh()->status);

        // Deleting an order removes its private slip.
        $path = $order->slip_path;
        $order->delete();
        Storage::disk('local')->assertMissing($path);
    }

    public function test_order_stats_appear_in_admin_only(): void
    {
        $app = $this->app(1000);
        foreach (['paid', 'paid', 'pending', 'cancelled'] as $i => $status) {
            AppOrder::create([
                'code' => 'APP-TEST-'.$i, 'showcase_app_id' => $app->id, 'app_title' => 'แอปขาย', 'amount' => 1000,
                'customer_name' => 'ลูกค้า '.$i, 'phone' => '0812345678', 'email' => 'c'.$i.'@example.com',
                'status' => $status, 'paid_at' => $status === 'paid' ? now() : null, 'consent_at' => now(),
            ]);
        }

        $this->actingAs($this->owner);
        Livewire::test(ListShowcaseApps::class)
            ->assertCanSeeTableRecords([$app])
            ->assertSee('4 (2)')
            ->assertSee('รายได้ 2,000 บาท');
        $this->get('/admin/showcase-apps/'.$app->slug.'/edit')->assertOk();
        Livewire::test(AppOrderStats::class, ['record' => $app])
            ->assertSee('สถิติการสั่งซื้อ')
            ->assertSee('รอตรวจสลิป 1 รายการ')
            ->assertSee('2,000 ฿');
        Livewire::test(AppSalesStats::class)->assertSee('รายได้จากการขายแอป')->assertSee('2,000 ฿')->assertSee('รอตรวจสลิป');
        $this->get('/admin')->assertOk();

        $this->get('/apps/'.$app->slug)->assertOk()->assertDontSee('รายได้')->assertDontSee('สถิติการสั่งซื้อ');
    }

    public function test_owner_sets_the_price_in_admin(): void
    {
        $this->actingAs($this->owner);
        $app = $this->app(0);

        Livewire::test(EditShowcaseApp::class, ['record' => $app->getRouteKey()])
            ->fillForm(['price' => 2500])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertEquals(2500, (float) $app->refresh()->price);

        Livewire::test(EditShowcaseApp::class, ['record' => $app->getRouteKey()])
            ->fillForm(['price' => -5])
            ->call('save')
            ->assertHasFormErrors(['price']);
    }
}
