<?php

namespace Tests\Feature;

use App\Filament\Resources\Areas\Pages\EditArea;
use App\Filament\Resources\PaymentAccounts\Pages\CreatePaymentAccount;
use App\Filament\Resources\PaymentAccounts\Pages\EditPaymentAccount;
use App\Filament\Resources\PaymentAccounts\Pages\ListPaymentAccounts;
use App\Filament\Resources\ShowcaseApps\Pages\EditShowcaseApp;
use App\Models\AppOrder;
use App\Models\Area;
use App\Models\Booking;
use App\Models\Course;
use App\Models\PaymentAccount;
use App\Models\Setting;
use App\Models\ShowcaseApp;
use App\Models\TimeSlot;
use App\Models\User;
use App\Support\Banks;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentAccountTest extends TestCase
{
    use RefreshDatabase;

    // Thursday 7 Jan 2027 is an open day.
    private const OPEN_DAY = '2027-01-07';

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed(StarterDataSeeder::class);
        $this->travelTo(Carbon::parse('2027-01-06 08:00', 'Asia/Bangkok'));
        $this->owner = User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]);
    }

    private function account(string $bank, string $number, array $extra = []): PaymentAccount
    {
        return PaymentAccount::create(['bank_name' => $bank, 'account_number' => $number] + $extra);
    }

    private function area(string $code): Area
    {
        return Area::where('code', $code)->firstOrFail();
    }

    private function booking(array $overrides = []): array
    {
        preg_match('/name="policy_hash" value="([a-f0-9]+)"/', $this->get('/reserve')->getContent(), $m);

        return array_merge([
            'area_id' => $this->area('w1')->id,
            'date' => self::OPEN_DAY,
            'time_slot_id' => TimeSlot::where('code', 'h10')->firstOrFail()->id,
            'guests' => 1,
            'has_pets' => 'no',
            'customer_name' => 'คุณสมใจ ใจดี',
            'phone' => '081-234-5678',
            'consent' => '1',
            'cancellation_accepted' => '1',
            'policy_hash' => $m[1],
        ], $overrides);
    }

    // ------------------------------------------------------------------
    // Admin: the accounts list
    // ------------------------------------------------------------------

    public function test_only_the_owner_manages_accounts_and_the_old_page_redirects(): void
    {
        $staff = User::factory()->create(['username' => 'staff', 'role' => User::ROLE_STAFF, 'is_active' => true]);
        $this->actingAs($staff)->get('/admin/payment-accounts')->assertForbidden();

        $this->actingAs($this->owner);
        $this->get('/admin/payment-accounts')->assertOk()->assertSee('บัญชีรับชำระเงิน');
        $this->get('/admin/payment-account')->assertRedirect('/admin/payment-accounts');
    }

    public function test_owner_adds_several_accounts_with_validation(): void
    {
        $this->actingAs($this->owner);

        // Needs a number, PromptPay or a QR; numbers only digits, spaces and dashes.
        Livewire::test(CreatePaymentAccount::class)
            ->fillForm(['bank_code' => 'kbank'])
            ->call('create')
            ->assertHasFormErrors(['account_number']);
        Livewire::test(CreatePaymentAccount::class)
            ->fillForm(['bank_code' => 'kbank', 'account_number' => '123<script>'])
            ->call('create')
            ->assertHasFormErrors(['account_number']);

        // A bank must be picked; "อื่น ๆ" needs a typed name; unknown codes are refused.
        Livewire::test(CreatePaymentAccount::class)
            ->fillForm(['account_number' => '123'])
            ->call('create')
            ->assertHasFormErrors(['bank_code']);
        Livewire::test(CreatePaymentAccount::class)
            ->fillForm(['bank_code' => Banks::OTHER, 'account_number' => '123'])
            ->call('create')
            ->assertHasFormErrors(['bank_name']);
        Livewire::test(CreatePaymentAccount::class)
            ->fillForm(['bank_code' => 'fakebank', 'account_number' => '123'])
            ->call('create')
            ->assertHasFormErrors(['bank_code']);

        Livewire::test(CreatePaymentAccount::class)
            ->fillForm(['bank_code' => 'kbank', 'holder' => 'สวนเรา', 'account_number' => '123-4-56789-0'])
            ->call('create')
            ->assertHasNoFormErrors();
        Livewire::test(CreatePaymentAccount::class)
            ->fillForm(['bank_code' => Banks::OTHER, 'bank_name' => 'พร้อมเพย์', 'promptpay' => '0812345678', 'sort_order' => 1])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame(2, PaymentAccount::count());
        $kbank = PaymentAccount::where('bank_code', 'kbank')->sole();
        $this->assertSame('ธนาคารกสิกรไทย', $kbank->bank_name);
        $this->assertSame('ธนาคารกสิกรไทย (KBank) · 123-4-56789-0 · สวนเรา', $kbank->label());
        $other = PaymentAccount::where('bank_name', 'พร้อมเพย์')->sole();
        $this->assertNull($other->bank_code);
        $this->assertNull($other->bankLogo());
        Livewire::test(ListPaymentAccounts::class)->assertCanSeeTableRecords(PaymentAccount::all());
    }

    public function test_every_listed_bank_has_a_logo_and_names(): void
    {
        $this->assertSame(['ktb', 'ttb', 'scb', 'kbank', 'bbl', 'baac', 'lhb', 'gsb'], array_keys(Banks::LIST));
        foreach (Banks::LIST as $code => $bank) {
            $this->assertFileExists(public_path('images/banks/'.$code.'.png'));
            $this->assertStringStartsWith('ธนาคาร', $bank['th']);
            $this->assertNotEmpty($bank['en']);
            $this->assertNotEmpty($bank['abbr']);
        }
    }

    public function test_old_typed_bank_names_are_matched_to_the_list(): void
    {
        $this->assertSame('kbank', Banks::guess('กสิกรไทย'));
        $this->assertSame('ttb', Banks::guess('ธนาคารทหารไทย'));
        $this->assertSame('ttb', Banks::guess('ธนชาต'));
        $this->assertSame('bbl', Banks::guess('บัวหลวง'));
        $this->assertSame('ktb', Banks::guess('ธ.กรุงไทย'));
        $this->assertSame('baac', Banks::guess('ธกส'));
        $this->assertSame('lhb', Banks::guess('LH Bank'));
        $this->assertNull(Banks::guess('พร้อมเพย์'));
        $this->assertNull(Banks::guess('กรุงศรี'));
        $this->assertNull(Banks::guess(''));

        // The migration fills bank_code for such accounts and leaves the rest alone.
        $kbank = $this->account('กสิกรไทย', '111');
        $other = $this->account('พร้อมเพย์', '222');
        PaymentAccount::query()->update(['bank_code' => null]);
        $migration = require database_path('migrations/2026_12_18_000001_add_bank_code_to_payment_accounts.php');
        $migration->down();
        $migration->up();
        $this->assertSame(['kbank', 'ธนาคารกสิกรไทย'], [$kbank->fresh()->bank_code, $kbank->fresh()->bank_name]);
        $this->assertSame([null, 'พร้อมเพย์'], [$other->fresh()->bank_code, $other->fresh()->bank_name]);
    }

    public function test_editing_an_account_without_a_listed_bank_shows_other(): void
    {
        $this->actingAs($this->owner);
        $other = $this->account('กรุงศรีอยุธยา', '333');

        Livewire::test(EditPaymentAccount::class, ['record' => $other->getRouteKey()])
            ->assertSchemaStateSet(['bank_code' => Banks::OTHER, 'bank_name' => 'กรุงศรีอยุธยา'])
            ->fillForm(['bank_code' => 'scb'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['scb', 'ธนาคารไทยพาณิชย์'], [$other->fresh()->bank_code, $other->fresh()->bank_name]);
    }

    public function test_customers_see_the_bank_logo_and_name_in_their_language(): void
    {
        $app = ShowcaseApp::create(['title' => ['th' => 'แอปขาย', 'en' => 'Sale App'], 'price' => 100, 'is_published' => true]);
        PaymentAccount::create(['bank_code' => 'kbank', 'account_number' => '123-4']);
        PaymentAccount::create(['bank_name' => 'กรุงศรีอยุธยา', 'account_number' => '567-8']);

        $this->get(route('apps.order', $app))->assertOk()
            ->assertSee('images/banks/kbank.png')->assertSee('ธนาคารกสิกรไทย')->assertSee('KBank')
            ->assertSee('กรุงศรีอยุธยา');

        $this->withSession(['locale' => 'en'])->get(route('apps.order', $app))->assertOk()
            ->assertSee('KASIKORNBANK')->assertDontSee('ธนาคารกสิกรไทย');
    }

    public function test_a_replaced_qr_is_deleted_but_files_elsewhere_are_kept(): void
    {
        $this->actingAs($this->owner);
        Storage::disk('public')->put('payments/old.png', 'x');
        Storage::disk('public')->put('courses/qr/course.png', 'x');
        $account = $this->account('กสิกรไทย', '123', ['qr_path' => 'payments/old.png']);
        $copied = $this->account('กรุงเทพ', '456', ['qr_path' => 'courses/qr/course.png']);

        $account->update(['qr_path' => null]);
        Storage::disk('public')->assertMissing('payments/old.png');

        // A QR copied from a course (outside payments/) is never deleted.
        $copied->delete();
        Storage::disk('public')->assertExists('courses/qr/course.png');
    }

    public function test_migration_copies_the_old_account_and_course_bank_details(): void
    {
        Setting::put('payments', 'account', ['bank_name' => 'กสิกรไทย', 'holder' => 'สวน', 'account' => '123', 'promptpay' => null, 'qr' => null]);
        $courses = Course::query()->get();
        $first = Course::create(['title' => ['th' => 'ก'], 'slug' => 'k1', 'price' => 100, 'capacity' => 5, 'bank_name' => 'กรุงเทพ', 'bank_holder' => 'ครู', 'bank_account' => '111']);
        $same = Course::create(['title' => ['th' => 'ข'], 'slug' => 'k2', 'price' => 100, 'capacity' => 5, 'bank_name' => 'กรุงเทพ', 'bank_holder' => 'ครู', 'bank_account' => '111']);
        $blank = Course::create(['title' => ['th' => 'ค'], 'slug' => 'k3', 'price' => 0, 'capacity' => 5, 'bank_name' => ' ', 'bank_account' => '']);

        $migration = require database_path('migrations/2026_12_17_000001_create_payment_accounts.php');
        (new \ReflectionMethod($migration, 'copyExistingAccounts'))->invoke($migration);

        $this->assertSame(['กสิกรไทย', 'กรุงเทพ'], PaymentAccount::orderBy('id')->pluck('bank_name')->all());
        $shared = PaymentAccount::where('bank_name', 'กรุงเทพ')->sole();
        $this->assertEqualsCanonicalizing([$first->id, $same->id], $shared->courses()->pluck('courses.id')->all());
        $this->assertSame(0, $blank->paymentAccounts()->count());
        $this->assertSame($courses->count() + 3, Course::count());
    }

    // ------------------------------------------------------------------
    // Which accounts are offered
    // ------------------------------------------------------------------

    public function test_offered_accounts_follow_the_choice_with_a_fallback(): void
    {
        $a = $this->account('กสิกรไทย', '111');
        $b = $this->account('กรุงเทพ', '222', ['sort_order' => 5]);
        $off = $this->account('ปิดแล้ว', '333', ['is_active' => false]);
        $empty = PaymentAccount::create(['bank_name' => 'ไม่มีเลข']);
        $area = $this->area('w1');

        // Nothing chosen: every active account that can take money, in order.
        $this->assertSame([$a->id, $b->id], $area->offeredPaymentAccounts()->modelKeys());

        $area = $area->fresh();
        $area->paymentAccounts()->attach($b);
        $this->assertSame([$b->id], $area->offeredPaymentAccounts()->modelKeys());

        // Chosen accounts all switched off: back to every active account.
        $area = $area->fresh();
        $area->paymentAccounts()->sync([$off->id, $empty->id]);
        $this->assertSame([$a->id, $b->id], $area->offeredPaymentAccounts()->modelKeys());

        // Deleting an area removes its links.
        $area->paymentAccounts()->sync([$a->id]);
        $area->delete();
        $this->assertSame(0, $a->areas()->count());
    }

    public function test_owner_picks_accounts_for_an_area_and_an_app(): void
    {
        $this->actingAs($this->owner);
        $a = $this->account('กสิกรไทย', '111');
        $b = $this->account('กรุงเทพ', '222');
        $area = $this->area('w2');
        $app = ShowcaseApp::create(['title' => ['th' => 'แอป'], 'price' => 100, 'is_published' => true]);

        Livewire::test(EditArea::class, ['record' => $area->getRouteKey()])
            ->fillForm(['paymentAccounts' => [$b->id]])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame([$b->id], $area->fresh()->paymentAccounts->modelKeys());

        Livewire::test(EditShowcaseApp::class, ['record' => $app->getRouteKey()])
            ->fillForm(['paymentAccounts' => [$a->id, $b->id]])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $app->fresh()->paymentAccounts->modelKeys());
    }

    // ------------------------------------------------------------------
    // Customers choose the account they pay into
    // ------------------------------------------------------------------

    public function test_booking_requires_one_of_the_areas_accounts(): void
    {
        $a = $this->account('กสิกรไทย', '111-1');
        $b = $this->account('กรุงเทพ', '222-2');
        $this->area('w1')->paymentAccounts()->attach($a);
        $this->area('w2')->paymentAccounts()->attach($b);

        // Each account is tagged with the areas that offer it; w3 and w4 chose none, so they offer both.
        [$w1, $w2, $w3, $w4] = array_map(fn ($code) => $this->area($code)->id, ['w1', 'w2', 'w3', 'w4']);
        $this->get('/reserve')->assertOk()
            ->assertSee('data-areas="'."$w1,$w3,$w4".'"', false)
            ->assertSee('data-areas="'."$w2,$w3,$w4".'"', false)
            ->assertSee('เลือกบัญชีที่โอนเงิน');

        $this->post('/reserve', $this->booking())->assertSessionHasErrors('payment_account_id');
        // Another area's account is refused.
        $this->post('/reserve', $this->booking(['payment_account_id' => $b->id]))->assertSessionHasErrors('payment_account_id');
        $this->assertSame(0, Booking::count());

        $this->post('/reserve', $this->booking([
            'payment_account_id' => $a->id,
            'slip' => UploadedFile::fake()->image('slip.jpg'),
        ]))->assertRedirect('/reserve/done');

        $booking = Booking::sole();
        $this->assertSame($a->id, $booking->payment_account_id);
        $this->assertSame('กสิกรไทย · 111-1', $booking->payment_account_label);
        $this->get('/reserve/done')->assertOk()->assertSee('กสิกรไทย · 111-1');
    }

    public function test_a_refused_booking_leaves_no_slip_behind(): void
    {
        $a = $this->account('กสิกรไทย', '111-1');
        $this->area('w1')->paymentAccounts()->attach($a);

        $this->post('/reserve', $this->booking(['payment_account_id' => 999, 'slip' => UploadedFile::fake()->image('slip.jpg')]))
            ->assertSessionHasErrors('payment_account_id');
        $this->assertSame([], Storage::disk('local')->allFiles('slips'));
    }

    public function test_booking_without_any_account_still_works(): void
    {
        $this->post('/reserve', $this->booking())->assertRedirect('/reserve/done');
        $this->assertNull(Booking::sole()->payment_account_id);
    }

    public function test_unpaid_booking_shows_the_chosen_account_again(): void
    {
        $a = $this->account('กสิกรไทย', '5555555555', ['promptpay' => '0812345678', 'qr_path' => 'payments/qr.png']);
        $this->post('/reserve', $this->booking(['payment_account_id' => $a->id]))->assertRedirect('/reserve/done');

        // Numbers in the usual form, copied as digits; the QR opens in the popup.
        $this->get('/reserve/done')->assertSee('555-5-55555-5')->assertSee('data-copy="5555555555"', false)
            ->assertSee('081-234-5678')
            ->assertSee('แสดง QR')
            ->assertSee('data-qr-open', false)
            ->assertSee('<dialog class="qr-dialog"', false)
            ->assertDontSee('class="payment-qr"', false);
    }

    public function test_app_order_refuses_accounts_the_app_does_not_offer(): void
    {
        $a = $this->account('กสิกรไทย', '111');
        $b = $this->account('กรุงเทพ', '222');
        $off = $this->account('ปิดแล้ว', '333', ['is_active' => false]);
        $app = ShowcaseApp::create(['title' => ['th' => 'แอปขาย'], 'price' => 500, 'is_published' => true]);
        $app->paymentAccounts()->attach([$a->id, $off->id]);

        $this->get(route('apps.order', $app))->assertOk()->assertSee('111')->assertDontSee('ปิดแล้ว')->assertDontSee('กรุงเทพ');

        $order = fn ($id) => $this->post(route('apps.order.store', $app), [
            'customer_name' => 'สมชาย ใจดี', 'phone' => '0812345678', 'email' => 'a@example.com',
            'payment_account_id' => $id, 'slip' => UploadedFile::fake()->image('s.jpg'), 'consent' => '1',
        ]);
        foreach ([$b->id, $off->id, null, 'x'] as $id) {
            $order($id)->assertSessionHasErrors('payment_account_id');
        }
        $this->assertSame(0, AppOrder::count());
        $this->assertSame([], Storage::disk('local')->allFiles('slips'));

        $order($a->id)->assertRedirect(route('apps.order.done', $app));
        $this->assertSame('กสิกรไทย · 111', AppOrder::sole()->payment_account_label);
    }

    public function test_without_accounts_paid_items_cannot_be_bought(): void
    {
        $app = ShowcaseApp::create(['title' => ['th' => 'แอปขาย'], 'price' => 500, 'is_published' => true]);
        $this->get(route('apps.order', $app))->assertNotFound();

        $this->account('ปิดแล้ว', '333', ['is_active' => false]);
        $this->assertFalse($app->fresh()->canBeOrdered());

        $this->account('กสิกรไทย', '111');
        $this->assertTrue($app->fresh()->canBeOrdered());
    }

    public function test_account_details_are_escaped_on_the_page(): void
    {
        $a = $this->account('<b>ธนาคาร</b>', '111', ['holder' => '<script>alert(1)</script>']);
        $app = ShowcaseApp::create(['title' => ['th' => 'แอปขาย'], 'price' => 500, 'is_published' => true]);

        $this->get(route('apps.order', $app))->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_the_area_picker_scrolls_past_four_areas(): void
    {
        $shown = Area::where('is_active', true)->whereNull('archived_at')->count();
        $this->assertLessThanOrEqual(4, $shown);
        $this->get('/reserve')->assertOk()
            ->assertSee('data-area-grid', false)
            ->assertDontSee('class="area-grid is-scroll"', false);

        foreach (range($shown + 1, 6) as $i) {
            Area::create(['code' => "zz-area-{$i}", 'name' => ['th' => "พื้นที่ทดสอบ {$i}"], 'description' => ['th' => str_repeat('คำอธิบายยาวมาก ', 30)], 'capacity' => 2, 'sort_order' => 100 + $i]);
        }
        $this->get('/reserve')->assertOk()
            ->assertSee('class="area-grid is-scroll"', false)
            ->assertSee('พื้นที่ทดสอบ 6');
    }
}
