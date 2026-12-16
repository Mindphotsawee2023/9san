<?php

namespace Tests\Feature;

use App\Filament\Resources\PaymentAccounts\Pages\CreatePaymentAccount;
use App\Models\PaymentAccount;
use App\Models\ShowcaseApp;
use App\Models\User;
use App\Support\ThaiNumbers;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Account and PromptPay numbers in their usual form; banks first on the payment pages; QR in a popup. */
class PaymentNumbersTest extends TestCase
{
    use RefreshDatabase;

    // 13-digit IDs: the last digit is a check digit (this one is right, the next is not).
    private const ID_OK = '1103700012346';

    private const ID_BAD = '1103700012345';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(StarterDataSeeder::class);
    }

    public function test_numbers_are_written_in_the_usual_form(): void
    {
        $this->assertSame('123-4-56789-0', ThaiNumbers::account('1234567890'));
        $this->assertSame('123-4-56789-0', ThaiNumbers::account('123-456-789-0'));
        $this->assertSame('123-4-56789-0', ThaiNumbers::account(' 123 4567890 '));
        $this->assertSame('020123456789', ThaiNumbers::account('020123456789'), '12 digits are kept as typed');
        $this->assertSame('0201-2345-6789', ThaiNumbers::account('0201-2345-6789'));
        $this->assertNull(ThaiNumbers::account('  '));

        $this->assertSame('081-234-5678', ThaiNumbers::promptPay('0812345678'));
        $this->assertSame('081-234-5678', ThaiNumbers::promptPay('08-1234-5678'));
        $this->assertSame('1-1037-00012-34-6', ThaiNumbers::promptPay(self::ID_OK));
        $this->assertSame('0-1055-12345-67-8', ThaiNumbers::promptPay('0105512345678'), 'company tax IDs start with 0');
        $this->assertSame('12345', ThaiNumbers::promptPay('12345'));

        $this->assertTrue(ThaiNumbers::isPromptPay('081-234-5678'));
        $this->assertTrue(ThaiNumbers::isPromptPay('021234567'.'8'));
        $this->assertTrue(ThaiNumbers::isPromptPay(self::ID_OK));
        $this->assertFalse(ThaiNumbers::isPromptPay(self::ID_BAD));
        $this->assertFalse(ThaiNumbers::isPromptPay('1812345678'), '10 digits must start with 0');
        $this->assertFalse(ThaiNumbers::isPromptPay('08123456'));
    }

    public function test_admin_form_checks_promptpay_and_saves_the_usual_form(): void
    {
        $this->actingAs(User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]));

        foreach (['08123456', '1812345678', self::ID_BAD, '123456789012345'] as $wrong) {
            Livewire::test(CreatePaymentAccount::class)
                ->fillForm(['bank_code' => 'kbank', 'account_number' => '1234567890', 'promptpay' => $wrong])
                ->call('create')
                ->assertHasFormErrors(['promptpay']);
        }

        Livewire::test(CreatePaymentAccount::class)
            ->fillForm(['bank_code' => 'kbank', 'holder' => 'สวนเรา', 'account_number' => '1234567890', 'promptpay' => '0812345678'])
            ->call('create')
            ->assertHasNoFormErrors();
        Livewire::test(CreatePaymentAccount::class)
            ->fillForm(['bank_code' => 'gsb', 'account_number' => '020123456789', 'promptpay' => self::ID_OK])
            ->call('create')
            ->assertHasNoFormErrors();

        $kbank = PaymentAccount::where('bank_code', 'kbank')->sole();
        $this->assertSame('123-4-56789-0', $kbank->account_number);
        $this->assertSame('081-234-5678', $kbank->promptpay);
        $gsb = PaymentAccount::where('bank_code', 'gsb')->sole();
        $this->assertSame('020123456789', $gsb->account_number);
        $this->assertSame('1-1037-00012-34-6', $gsb->promptpay);
    }

    public function test_payment_page_lists_banks_first_and_shows_qr_in_a_popup(): void
    {
        $app = ShowcaseApp::create(['title' => ['th' => 'แอปขาย'], 'price' => 990, 'is_published' => true]);
        $k1 = PaymentAccount::create(['bank_code' => 'kbank', 'holder' => 'บัญชีหนึ่ง', 'account_number' => '1234567890', 'promptpay' => '0812345678']);
        PaymentAccount::create(['bank_code' => 'kbank', 'holder' => 'บัญชีสอง', 'account_number' => '9876543210']);
        $ttb = PaymentAccount::create(['bank_code' => 'ttb', 'holder' => 'บัญชีสาม', 'account_number' => '1112223334', 'qr_path' => 'payments/qr.png']);
        // Saved before formatting existed: shown in the usual form anyway.
        DB::table('payment_accounts')->where('id', $k1->id)->update(['account_number' => '123-456-789-0']);

        $html = $this->get(route('apps.order', $app))->assertOk()
            ->assertSee('data-pay-banks', false)
            ->assertSee('data-pay-bank="kbank"', false)
            ->assertSee('data-pay-bank="ttb"', false)
            ->assertSee('2 บัญชี')
            ->assertSee('1 บัญชี')
            ->assertSee('เลือกธนาคาร แล้วเลือกบัญชีที่คุณโอนเงินเข้า')
            ->assertSee('123-4-56789-0')
            ->assertDontSee('123-456-789-0')
            ->assertSee('081-234-5678')
            ->assertSee('data-copy="1234567890"', false)
            ->assertSee('data-copy="0812345678"', false)
            ->assertSee('QR Code')
            ->assertSee('แสดง QR')
            ->assertSee('data-qr-open', false)
            ->assertSee('<dialog class="qr-dialog"', false)
            ->assertSee('บันทึกรูป QR')
            ->assertDontSee('class="payment-qr"', false)
            ->getContent();

        // One popup per page; the three accounts sit in two bank groups.
        $this->assertSame(1, substr_count($html, 'data-qr-dialog'));
        $this->assertSame(2, substr_count($html, 'data-pay-group="'));
        $this->assertSame(3, substr_count($html, 'name="payment_account_id"'));
        $this->assertStringContainsString((string) $ttb->id, $html);

        $this->get(route('apps.order', $app).'?lang=en')->assertOk()
            ->assertSee('Accounts: 2')->assertSee('Show QR')->assertSee('Save QR image')->assertSee('KASIKORNBANK');
    }

    public function test_copy_buttons_carry_a_by_hand_fallback(): void
    {
        $app = ShowcaseApp::create(['title' => ['th' => 'แอปขาย'], 'price' => 990, 'is_published' => true]);
        PaymentAccount::create(['bank_code' => 'kbank', 'account_number' => '1234567890', 'promptpay' => '0812345678']);

        $html = $this->get(route('apps.order', $app))->assertOk()
            ->assertSee('data-copy-keys="กด Ctrl+C"', false)
            ->assertSee('data-copy-touch="กดค้างที่ตัวเลข"', false)
            ->assertSee('<span data-copy-text>123-4-56789-0</span>', false)
            ->assertSee('<span data-copy-text>081-234-5678</span>', false)
            ->getContent();
        $this->assertSame(2, substr_count($html, 'data-copy="'));
        $this->assertSame(2, substr_count($html, 'data-copy-text'));
    }

    public function test_the_home_menu_link_opens_the_owners_letter(): void
    {
        $link = '/href="'.preg_quote(route('home').'#welcome', '/').'"\s+data-nav-welcome/';
        $home = $this->get('/')->assertOk()->assertSee('id="welcome"', false)->getContent();
        $this->assertMatchesRegularExpression($link, $home);
        $this->assertMatchesRegularExpression($link, $this->get('/stories')->assertOk()->getContent());
    }

    public function test_a_single_bank_still_shows_its_button_and_the_hint_stays_simple(): void
    {
        $app = ShowcaseApp::create(['title' => ['th' => 'แอปขาย'], 'price' => 990, 'is_published' => true]);
        PaymentAccount::create(['bank_code' => 'scb', 'account_number' => '1234567890']);

        $this->get(route('apps.order', $app))->assertOk()
            ->assertSee('data-pay-bank="scb"', false)
            ->assertDontSee('เลือกธนาคาร แล้วเลือกบัญชีที่คุณโอนเงินเข้า เพื่อให้ตรวจยอด')
            ->assertSee('checked', false);
    }
}
