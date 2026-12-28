<?php

namespace Tests\Feature;

use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Models\Course;
use App\Models\CourseRegistration;
use App\Models\CourseSession;
use App\Models\PaymentAccount;
use App\Models\User;
use App\Support\Ticket;
use Database\Seeders\DemoCourseSeeder;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/** Single (per person) and group (per group of N people, N seats) prices for a course. */
class CourseGroupPriceTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    private PaymentAccount $account;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2027-01-06 08:00', 'Asia/Bangkok'));
        $this->seed([StarterDataSeeder::class, DemoCourseSeeder::class]);
        $this->course = Course::where('slug', 'life-story-ai')->firstOrFail();
        $this->account = PaymentAccount::create(['bank_name' => 'กสิกรไทย', 'holder' => 'Pannee Khon', 'account_number' => '123-4-56789-0']);
        $this->course->paymentAccounts()->attach($this->account);
    }

    private function prices(string $mode, float $single = 119, float $group = 400, ?int $size = 4): void
    {
        $this->course->update(['price_mode' => $mode, 'price' => $single, 'group_price' => $group, 'group_size' => $size, 'badge' => 'none']);
        $this->course->refresh();
    }

    private function firstSession(): CourseSession
    {
        return $this->course->sessions()->orderBy('date')->firstOrFail();
    }

    private function signUp(array $overrides = [])
    {
        return $this->post('/courses/life-story-ai/register', array_merge([
            'course_session_id' => $this->firstSession()->id,
            'name' => 'สมใจ ใจดี',
            'phone' => '0812345678',
            'consent' => '1',
            'payment_account_id' => $this->account->id,
            'slip' => UploadedFile::fake()->image('slip.jpg'),
        ], $overrides));
    }

    private function holdSeats(int $seats): void
    {
        CourseRegistration::create([
            'code' => 'CB-HOLD-'.$seats, 'course_id' => $this->course->id, 'course_session_id' => $this->firstSession()->id,
            'name' => 'มีที่ แล้ว', 'phone' => '0800000000', 'status' => 'confirmed', 'payment_status' => 'not_required',
            'pricing' => $seats > 1 ? 'group' : 'single', 'seats' => $seats,
        ]);
    }

    // ---------------------------------------------------------------- pages

    public function test_both_prices_show_as_tags_with_the_group_saving(): void
    {
        $this->prices('both');

        foreach (['/courses', '/courses/life-story-ai'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('รับ 6 ท่าน/รอบ')
                ->assertDontSee('กลุ่มละ 6 ท่าน')
                ->assertSee('ราคาเดี่ยว')
                ->assertSeeInOrder(['<strong>119</strong>', 'บาท/ท่าน'], false)
                ->assertSee('ราคากลุ่ม 4 ท่าน')
                ->assertSeeInOrder(['<strong>400</strong>', 'บาท/กลุ่ม'], false)
                // 4 × 119 = 476; 400 saves 15.9%, shown rounded down.
                ->assertSee('ประหยัด 15%');
        }

        // The form asks which, and opens on single.
        $this->get('/courses/life-story-ai')
            ->assertSee('มาคนเดียวหรือมาเป็นกลุ่ม')
            ->assertSee('name="pricing" value="single"', false)
            ->assertSee('name="pricing" value="group"', false)
            ->assertSee('<span data-pay-amount>119</span>', false);
    }

    public function test_one_price_shows_one_tag_and_no_choice(): void
    {
        $this->prices('single', 750);
        $this->get('/courses')->assertSee('ราคาเดี่ยว')->assertDontSee('ราคากลุ่ม')->assertDontSee('ประหยัด');
        $this->get('/courses/life-story-ai')->assertDontSee('name="pricing"', false)->assertSee('<span data-pay-amount>750</span>', false);

        $this->prices('group', 0, 1000, 3);
        $this->get('/courses')->assertSee('ราคากลุ่ม 3 ท่าน')->assertDontSee('ราคาเดี่ยว')->assertDontSee('ประหยัด');
        $this->get('/courses/life-story-ai')
            ->assertDontSee('name="pricing"', false)
            ->assertSee('หลักสูตรนี้รับสมัครเป็นกลุ่ม กลุ่มละ 3 ท่าน ราคา 1,000 บาท/กลุ่ม')
            ->assertSee('<span data-pay-amount>1,000</span>', false);
    }

    public function test_a_group_price_that_saves_nothing_shows_no_saving(): void
    {
        $this->prices('both', 100, 400, 4);
        $this->get('/courses')->assertSee('ราคากลุ่ม 4 ท่าน')->assertDontSee('ประหยัด');
    }

    public function test_free_course_shows_no_price_tags(): void
    {
        $this->prices('free', 0, 0, null);
        $this->get('/courses')->assertSee('เรียนฟรี')->assertDontSee('price-tags', false);
        $this->get('/courses/life-story-ai')->assertSee('เรียนฟรี')->assertDontSee('price-tags', false)->assertDontSee('name="pricing"', false);
    }

    // ---------------------------------------------------------------- signing up

    public function test_a_group_signs_up_for_the_group_price_and_takes_its_seats(): void
    {
        $this->prices('both');

        $this->signUp(['pricing' => 'group'])->assertRedirect('/courses/registered');

        $reg = CourseRegistration::sole();
        $this->assertSame(['group', 4, '400.00'], [$reg->pricing, $reg->seats, $reg->amount]);
        $this->assertTrue($reg->payment_required);
        $this->assertSame(400.0, $reg->slipExpectedAmount(), 'SlipOK checks the slip against the group price');
        $this->assertSame(2, $this->firstSession()->seatsLeft());

        $this->get('/courses/registered')->assertSee('สมัครแบบกลุ่ม 4 ท่าน')->assertSee('400');
        $this->get('/courses')->assertSee('เหลือ 2 ที่')->assertSee('<b>4</b> ผู้สมัคร', false);
        $this->assertSame(4, Ticket::fromRegistration($reg)['guests']);
    }

    public function test_one_person_signs_up_for_the_single_price(): void
    {
        $this->prices('both');

        $this->signUp(['pricing' => 'single'])->assertRedirect('/courses/registered');

        $reg = CourseRegistration::sole();
        $this->assertSame(['single', 1, '119.00'], [$reg->pricing, $reg->seats, $reg->amount]);
        $this->assertSame(5, $this->firstSession()->seatsLeft());
        $this->assertNull(Ticket::fromRegistration($reg)['guests']);
    }

    public function test_a_group_is_refused_when_the_session_has_too_few_seats(): void
    {
        $this->prices('both');
        $this->holdSeats(3); // 6 − 3 = 3 left, a group needs 4

        $this->signUp(['pricing' => 'group'])->assertSessionHasErrors('course_session_id');
        $this->assertSame(1, CourseRegistration::count());
        Storage::disk('local')->assertDirectoryEmpty('slips/courses');

        // One person still fits.
        $this->signUp(['pricing' => 'single'])->assertRedirect('/courses/registered');
        $this->assertSame(2, $this->firstSession()->seatsLeft());
    }

    public function test_the_choice_is_required_and_must_be_known(): void
    {
        $this->prices('both');

        $this->signUp()->assertSessionHasErrors('pricing');
        $this->signUp(['pricing' => 'vip'])->assertSessionHasErrors('pricing');
        $this->signUp(['pricing' => ['group']])->assertSessionHasErrors('pricing');
        $this->assertSame(0, CourseRegistration::count());
    }

    public function test_the_price_and_seats_always_come_from_the_course(): void
    {
        // A course with one price ignores a posted choice, and posted amounts or seats.
        $this->prices('single', 750);
        $this->signUp(['pricing' => 'group', 'amount' => 1, 'seats' => 1, 'group_price' => 1])->assertRedirect('/courses/registered');
        $reg = CourseRegistration::sole();
        $this->assertSame(['single', 1, '750.00'], [$reg->pricing, $reg->seats, $reg->amount]);

        $reg->delete();
        $this->prices('both');
        $this->signUp(['pricing' => 'group', 'amount' => 1, 'seats' => 1])->assertRedirect('/courses/registered');
        $reg = CourseRegistration::sole();
        $this->assertSame(['group', 4, '400.00'], [$reg->pricing, $reg->seats, $reg->amount]);
    }

    public function test_a_group_only_course_signs_up_groups_and_hides_sessions_too_small(): void
    {
        $this->prices('group', 0, 1000, 4);

        $this->signUp()->assertRedirect('/courses/registered');
        $reg = CourseRegistration::sole();
        $this->assertSame(['group', 4, '1000.00'], [$reg->pricing, $reg->seats, $reg->amount]);

        // The first session now has 2 left: it cannot take another group.
        $this->signUp()->assertSessionHasErrors('course_session_id');
        $html = $this->get('/courses/life-story-ai')->getContent();
        $this->assertMatchesRegularExpression('/value="'.$this->firstSession()->id.'"[^>]*data-left="2"[^>]*disabled/', $html);
    }

    public function test_interest_form_cannot_choose_a_price(): void
    {
        $this->prices('both');
        $this->course->sessions()->delete();

        $this->post('/courses/life-story-ai/interest', ['name' => 'สมใจ ใจดี', 'phone' => '0812345678', 'consent' => '1', 'pricing' => 'group'])
            ->assertSessionHasErrors('pricing');
    }

    public function test_placing_someone_waiting_uses_the_course_price_and_its_own_sessions(): void
    {
        $this->prices('group', 0, 1000, 4);
        $waiting = CourseRegistration::create([
            'code' => 'CB-WAIT', 'course_id' => $this->course->id, 'name' => 'รอ อยู่', 'phone' => '0811111111',
            'status' => 'waitlist', 'payment_status' => 'not_required',
        ]);

        // A session of another course is refused.
        $other = Course::create(['title' => ['th' => 'อื่น'], 'slug' => 'other', 'capacity' => 10, 'is_published' => true]);
        $otherSession = CourseSession::create(['course_id' => $other->id, 'date' => '2027-02-01', 'capacity' => 10, 'is_active' => true]);
        $this->assertFalse($waiting->placeInSession($otherSession));

        // A session with too few seats for a group is refused.
        $this->holdSeats(3);
        $this->assertFalse($waiting->placeInSession($this->firstSession()));

        $second = $this->course->sessions()->reorder('date', 'desc')->firstOrFail();
        $this->assertTrue($waiting->placeInSession($second));
        $waiting->refresh();
        $this->assertSame(['pending', 'group', 4, '1000.00', true], [$waiting->status, $waiting->pricing, $waiting->seats, $waiting->amount, $waiting->payment_required]);

        // Once placed it cannot be placed again (its seat and price stay).
        $this->assertFalse($waiting->placeInSession($this->firstSession()));
    }

    // ---------------------------------------------------------------- admin

    public function test_owner_sets_the_prices_and_bad_ones_are_refused(): void
    {
        $this->actingAs(User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]));

        Livewire::test(EditCourse::class, ['record' => $this->course->id])
            ->assertFormSet(['price_mode' => 'free'])
            ->assertFormFieldHidden('price')
            ->assertFormFieldHidden('group_price')
            ->fillForm(['price_mode' => 'both'])
            ->assertFormFieldVisible('price')
            ->assertFormFieldVisible('group_price')
            ->assertFormFieldVisible('group_size')
            ->fillForm(['price' => 119, 'group_price' => 400, 'group_size' => 4])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->course->refresh();
        $this->assertSame(['both', '119.00', '400.00', 4], [$this->course->price_mode, $this->course->price, $this->course->group_price, $this->course->group_size]);

        // More people per group than seats per session (6).
        Livewire::test(EditCourse::class, ['record' => $this->course->id])
            ->fillForm(['group_size' => 7])->call('save')->assertHasFormErrors(['group_size']);
        // A group of one is no group.
        Livewire::test(EditCourse::class, ['record' => $this->course->id])
            ->fillForm(['group_size' => 1])->call('save')->assertHasFormErrors(['group_size']);
        // A group price above everyone paying single (4 × 119 = 476).
        Livewire::test(EditCourse::class, ['record' => $this->course->id])
            ->fillForm(['group_price' => 500])->call('save')->assertHasFormErrors(['group_price']);
        // Zero or missing prices.
        Livewire::test(EditCourse::class, ['record' => $this->course->id])
            ->fillForm(['price' => 0])->call('save')->assertHasFormErrors(['price']);
        Livewire::test(EditCourse::class, ['record' => $this->course->id])
            ->fillForm(['group_price' => null])->call('save')->assertHasFormErrors(['group_price']);
        // A mode not on the list.
        Livewire::test(EditCourse::class, ['record' => $this->course->id])
            ->fillForm(['price_mode' => 'vip'])->call('save')->assertHasFormErrors(['price_mode']);
        $this->course->refresh();
        $this->assertSame(['both', '119.00', '400.00', 4], [$this->course->price_mode, $this->course->price, $this->course->group_price, $this->course->group_size]);

        // Single only: the group price is cleared, so it cannot come back.
        Livewire::test(EditCourse::class, ['record' => $this->course->id])
            ->fillForm(['price_mode' => 'single'])
            ->assertFormFieldHidden('group_price')
            ->call('save')
            ->assertHasNoFormErrors();
        $this->course->refresh();
        $this->assertSame(['single', '119.00', '0.00', null], [$this->course->price_mode, $this->course->price, $this->course->group_price, $this->course->group_size]);

        // Free clears everything.
        Livewire::test(EditCourse::class, ['record' => $this->course->id])
            ->fillForm(['price_mode' => 'free'])->call('save')->assertHasNoFormErrors();
        $this->course->refresh();
        $this->assertSame(['free', '0.00'], [$this->course->price_mode, $this->course->price]);
        $this->assertTrue($this->course->isFree());
    }

    public function test_a_mode_whose_price_is_missing_falls_back_to_what_is_on_offer(): void
    {
        $this->course->update(['price_mode' => 'both', 'price' => 0, 'group_price' => 400, 'group_size' => 4]);
        $this->assertSame('group', $this->course->fresh()->price_mode);

        $this->course->update(['price_mode' => 'group', 'group_price' => 0]);
        $this->assertSame('free', $this->course->fresh()->price_mode);
        $this->assertTrue($this->course->fresh()->isFree());
    }
}
