<?php

namespace Tests\Feature;

use App\Filament\Resources\CourseMenuItems\Pages\CreateCourseMenuItem;
use App\Filament\Resources\CourseMenuItems\Pages\ListCourseMenuItems;
use App\Filament\Resources\CourseRegistrations\CourseRegistrationResource;
use App\Filament\Resources\CourseRegistrations\Pages\ListCourseRegistrations;
use App\Filament\Resources\CourseRegistrations\Pages\ViewCourseRegistration;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Filament\Resources\Courses\RelationManagers\SessionsRelationManager;
use App\Models\Course;
use App\Models\CourseMenuItem;
use App\Models\CourseRegistration;
use App\Models\CourseSession;
use App\Models\PaymentAccount;
use App\Models\User;
use Database\Seeders\DemoCourseSeeder;
use Database\Seeders\StarterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdminCourseTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $staff;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([StarterDataSeeder::class, DemoCourseSeeder::class]);

        $this->owner = User::factory()->create(['username' => 'owner', 'role' => User::ROLE_OWNER, 'is_active' => true]);
        $this->staff = User::factory()->create(['username' => 'staff', 'role' => User::ROLE_STAFF, 'is_active' => true]);
        $this->course = Course::where('slug', 'life-story-ai')->firstOrFail();
    }

    private function firstSession(): CourseSession
    {
        return $this->course->sessions()->orderBy('date')->firstOrFail();
    }

    private function registration(array $overrides = []): CourseRegistration
    {
        static $n = 0;
        $n++;

        return CourseRegistration::create(array_merge([
            'code' => 'CB-TEST-'.$n,
            'course_id' => $this->course->id,
            'course_session_id' => $this->firstSession()->id,
            'name' => 'ผู้สมัคร '.$n,
            'phone' => '0812345678',
            'status' => 'pending',
            'payment_status' => 'not_required',
        ], $overrides));
    }

    // ------------------------------------------------------------ access

    public function test_staff_read_sign_ups_but_only_the_owner_edits_courses(): void
    {
        $registration = $this->registration();

        $this->actingAs($this->staff);
        $this->get('/admin/course-registrations')->assertOk();
        $this->get('/admin/course-registrations/'.$registration->id)->assertOk();
        foreach (['/admin/courses', '/admin/courses/create', '/admin/instructors', '/admin/course-menu'] as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->actingAs($this->owner);
        foreach (['/admin/courses', '/admin/courses/create', '/admin/courses/'.$this->course->id.'/edit', '/admin/instructors', '/admin/instructors/create', '/admin/course-menu'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_opening_a_sign_up_marks_it_read_and_clears_the_badge(): void
    {
        $registration = $this->registration();
        $this->actingAs($this->staff);

        Livewire::test(ListCourseRegistrations::class)->assertCanSeeTableRecords([$registration]);
        $this->assertSame('1', CourseRegistrationResource::getNavigationBadge());

        Livewire::test(ViewCourseRegistration::class, ['record' => $registration->id]);

        $this->assertNotNull($registration->fresh()->read_at);
        $this->assertNull(CourseRegistrationResource::getNavigationBadge());
    }

    // ------------------------------------------------------------ sign-up actions

    public function test_staff_confirm_seats_and_check_slips_but_cannot_cancel(): void
    {
        Storage::fake('local');
        $slip = UploadedFile::fake()->image('slip.jpg')->store('slips/courses', 'local');
        $registration = $this->registration(['payment_required' => true, 'payment_status' => 'pending', 'amount' => 500, 'slip_path' => $slip]);
        $this->actingAs($this->staff);

        $this->get(route('admin.slips.registration', $registration))->assertOk();

        Livewire::test(ViewCourseRegistration::class, ['record' => $registration->id])
            ->assertActionHidden('cancel')
            ->assertActionHidden('unverifyPayment')
            ->callAction('verifyPayment')
            ->callAction('confirm');

        $registration->refresh();
        $this->assertSame('verified', $registration->payment_status);
        $this->assertSame($this->staff->id, $registration->payment_checked_by);
        $this->assertSame('confirmed', $registration->status);
        $this->assertSame($this->staff->id, $registration->confirmed_by);
    }

    public function test_rejected_slip_and_owner_cancel(): void
    {
        $registration = $this->registration(['payment_required' => true, 'payment_status' => 'pending', 'slip_path' => 'slips/courses/x.jpg']);
        $this->actingAs($this->owner);

        Livewire::test(ViewCourseRegistration::class, ['record' => $registration->id])
            ->callAction('rejectPayment')
            ->callAction('cancel');

        $registration->refresh();
        $this->assertSame('rejected', $registration->payment_status);
        $this->assertSame('cancelled', $registration->status);
    }

    public function test_interested_person_is_placed_in_a_session_with_seats_only(): void
    {
        $session = $this->firstSession();
        $waiting = $this->registration(['status' => 'waitlist', 'course_session_id' => null]);
        $this->actingAs($this->staff);

        Livewire::test(ViewCourseRegistration::class, ['record' => $waiting->id])
            ->callAction('placeInSession', ['session_id' => $session->id])
            ->assertHasNoActionErrors();

        $waiting->refresh();
        $this->assertSame('pending', $waiting->status);
        $this->assertSame($session->id, $waiting->course_session_id);

        // Fill the session, then nobody else fits.
        $session->update(['capacity' => 1]);
        $late = $this->registration(['status' => 'waitlist', 'course_session_id' => null]);
        $this->assertFalse($late->placeInSession($session));
        $this->assertSame('waitlist', $late->fresh()->status);
    }

    // ------------------------------------------------------------ courses

    public function test_owner_creates_a_course_with_translated_agenda_and_a_session(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(CreateCourse::class)
            ->fillForm([
                'title' => ['th' => 'สีน้ำเบื้องต้น', 'en' => 'Watercolour basics', 'zh' => ''],
                'slug' => 'watercolor-basic',
                'price' => 0,
                'capacity' => 8,
                'badge' => 'new',
                'is_published' => true,
                'agendaItems' => [
                    ['start_time' => '09:00', 'end_time' => '10:00', 'activity' => ['th' => 'ทำความรู้จักพู่กัน', 'en' => 'Meet the brushes', 'zh' => '']],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $course = Course::where('slug', 'watercolor-basic')->firstOrFail();
        $this->assertSame(['th' => 'สีน้ำเบื้องต้น', 'en' => 'Watercolour basics'], $course->getTranslations('title'));
        $item = $course->agendaItems()->firstOrFail();
        $this->assertSame(['th' => 'ทำความรู้จักพู่กัน', 'en' => 'Meet the brushes'], $item->getTranslations('activity'));

        // The edit page shows the stored languages and saves a cleared one away.
        Livewire::test(EditCourse::class, ['record' => $course->id])
            ->assertFormSet(fn (array $state) => $this->assertSame('Meet the brushes', collect($state['agendaItems'])->first()['activity']['en']) ?? [])
            ->fillForm(['agendaItems' => [['start_time' => '09:00', 'end_time' => '10:00', 'activity' => ['th' => 'ทำความรู้จักพู่กัน', 'en' => '', 'zh' => '']]]])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(['th' => 'ทำความรู้จักพู่กัน'], $course->agendaItems()->firstOrFail()->getTranslations('activity'));

        Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $course, 'pageClass' => EditCourse::class])
            ->callTableAction('create', data: ['date' => today()->addWeek()->toDateString(), 'capacity' => 8, 'is_active' => true])
            ->assertHasNoTableActionErrors();
        $this->assertSame(1, $course->sessions()->count());

        $this->get(route('courses.show', $course))->assertOk()->assertSee('สีน้ำเบื้องต้น');
    }

    public function test_paid_published_course_needs_a_bank_account(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(CreateCourse::class)
            ->fillForm([
                'title' => ['th' => 'คอร์สมีค่าเรียน', 'en' => '', 'zh' => ''],
                'slug' => 'paid-course',
                'price' => 900,
                'capacity' => 5,
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasFormErrors(['paymentAccounts']);

        // With an active account somewhere, the course falls back to it and can be saved.
        $account = PaymentAccount::create(['bank_name' => 'กสิกรไทย', 'account_number' => '123-4-56789-0']);
        Livewire::test(CreateCourse::class)
            ->fillForm([
                'title' => ['th' => 'คอร์สมีค่าเรียน', 'en' => '', 'zh' => ''],
                'slug' => 'paid-course',
                'price' => 900,
                'capacity' => 5,
                'is_published' => true,
                'paymentAccounts' => [$account->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertSame([$account->id], Course::where('slug', 'paid-course')->sole()->paymentAccounts->modelKeys());
    }

    public function test_courses_and_sessions_with_sign_ups_cannot_be_deleted(): void
    {
        $this->registration();
        $empty = $this->course->sessions()->reorder('date', 'desc')->firstOrFail();
        $this->actingAs($this->owner);

        Livewire::test(ListCourses::class)->assertTableActionHidden('delete', $this->course);

        Livewire::test(SessionsRelationManager::class, ['ownerRecord' => $this->course, 'pageClass' => EditCourse::class])
            ->assertTableActionHidden('delete', $this->firstSession())
            ->callTableAction('delete', $empty);
        $this->assertModelMissing($empty);
    }

    public function test_unsafe_sample_links_never_reach_the_course_page(): void
    {
        $this->course->samples()->create(['kind' => 'video', 'title' => ['th' => 'วิดีโอแปลก'], 'video_url' => 'javascript:alert(1)']);
        $this->course->samples()->create(['kind' => 'video', 'title' => ['th' => 'วิดีโอจริง'], 'video_url' => 'https://example.com/v']);

        $this->get(route('courses.show', $this->course))
            ->assertOk()
            ->assertDontSee('javascript:alert', false)
            ->assertSee('https://example.com/v', false);
    }

    // ------------------------------------------------------------ menu

    public function test_menu_items_get_a_key_and_group_headings_stay(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(CreateCourseMenuItem::class)
            ->fillForm(['group' => 'refreshment', 'price' => 0, 'is_active' => true, 'title' => ['th' => 'ชาดอกไม้', 'en' => '', 'zh' => '']])
            ->call('create')
            ->assertHasNoFormErrors();

        $item = CourseMenuItem::where('title->th', 'ชาดอกไม้')->firstOrFail();
        $this->assertStringStartsWith('item-', $item->key);

        $heading = CourseMenuItem::where('key', 'courseEquipment')->first();
        if ($heading) {
            Livewire::test(ListCourseMenuItems::class)->assertTableActionHidden('delete', $heading);
        }
    }

    // ------------------------------------------------------------ mobile display FAB

    public function test_display_fab_saves_one_choice_at_a_time(): void
    {
        $this->post(route('admin.display.update'), ['size' => 'xl'])->assertForbidden();

        $this->actingAs($this->staff)
            ->from('/admin/course-registrations')
            ->post(route('admin.display.update'), ['size' => 'xl'])
            ->assertRedirect('/admin/course-registrations');
        $this->assertSame(['mode' => 'light', 'size' => 'xl', 'contrast' => 'high', 'tone' => 'a'], $this->staff->fresh()->ui_preferences);

        $this->post(route('admin.display.update'), ['tone' => 'c'])->assertRedirect();
        $this->assertSame('c', $this->staff->fresh()->ui_preferences['tone']);
        $this->assertSame('xl', $this->staff->fresh()->ui_preferences['size']);

        $this->post(route('admin.display.update'), ['size' => 'giant'])->assertSessionHasErrors('size');

        $this->get('/admin')->assertSee('mo-fab-trigger', false)->assertSee('name="tone" value="c" aria-pressed="true"', false);
    }
}
