<?php

namespace Tests\Feature;

use App\Filament\Resources\CourseMenuGroups\Pages\CreateCourseMenuGroup;
use App\Filament\Resources\CourseMenuGroups\Pages\ListCourseMenuGroups;
use App\Filament\Resources\CourseMenuItems\CourseMenuItemResource;
use App\Filament\Resources\CourseMenuItems\Pages\CreateCourseMenuItem;
use App\Filament\Resources\CourseMenuItems\Pages\EditCourseMenuItem;
use App\Filament\Resources\CourseMenuItems\Pages\ListCourseMenuItems;
use App\Filament\Resources\CourseRegistrations\CourseRegistrationResource;
use App\Filament\Resources\CourseRegistrations\Pages\ListCourseRegistrations;
use App\Filament\Resources\CourseRegistrations\Pages\ViewCourseRegistration;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Filament\Resources\Courses\RelationManagers\SessionsRelationManager;
use App\Filament\Resources\Instructors\Pages\EditInstructor;
use App\Filament\Resources\Instructors\Pages\ListInstructors;
use App\Models\Course;
use App\Models\CourseMenuGroup;
use App\Models\CourseMenuItem;
use App\Models\CourseRegistration;
use App\Models\CourseSession;
use App\Models\Instructor;
use App\Models\InstructorFile;
use App\Models\PaymentAccount;
use App\Models\User;
use Database\Seeders\DemoCourseSeeder;
use Database\Seeders\StarterDataSeeder;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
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
                'price_mode' => 'single',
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
                'price_mode' => 'single',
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

    // ------------------------------------------------------------ instructor files

    public function test_owner_adds_course_pdfs_on_the_course_form(): void
    {
        Storage::fake('public');
        Repeater::fake();

        $this->actingAs($this->owner);
        Livewire::test(EditCourse::class, ['record' => $this->course->getRouteKey()])
            ->fillForm([
                'documents' => [
                    ['title' => ['th' => 'รายละเอียดหลักสูตร'], 'file_path' => [UploadedFile::fake()->create('outline.pdf', 200, 'application/pdf')]],
                    ['title' => ['th' => ''], 'file_path' => [UploadedFile::fake()->create('timetable.pdf', 100, 'application/pdf')]],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $documents = $this->course->documents()->get();
        $this->assertCount(2, $documents);
        $this->assertSame(['รายละเอียดหลักสูตร', null], $documents->map(fn ($d) => $d->getTranslation('title', 'th', false) ?: null)->all());
        $this->assertSame('timetable.pdf', $documents[1]->displayName());
        foreach ($documents as $document) {
            Storage::disk('public')->assertExists($document->file_path);
            $this->assertStringStartsWith('courses/documents/', $document->file_path);
        }

        // A Word file is not a course PDF.
        Livewire::test(EditCourse::class, ['record' => $this->course->getRouteKey()])
            ->fillForm(['documents' => [['file_path' => [UploadedFile::fake()->create('notes.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')]]]])
            ->call('save')
            ->assertHasFormErrors();
        $this->assertCount(2, $this->course->documents()->get());
    }

    public function test_course_pdfs_take_up_to_100_mb(): void
    {
        Storage::fake('public');
        Repeater::fake();

        $this->actingAs($this->owner);
        Livewire::test(EditCourse::class, ['record' => $this->course->getRouteKey()])
            ->fillForm(['documents' => [['file_path' => [UploadedFile::fake()->create('big.pdf', 102400, 'application/pdf')]]]])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertCount(1, $this->course->documents()->get());

        // A bigger file is refused by Livewire's temporary upload, before the form sees it.
        $rules = ['file' => config('livewire.temporary_file_upload.rules')];
        $this->assertTrue(Validator::make(['file' => UploadedFile::fake()->create('big.pdf', 102400, 'application/pdf')], $rules)->passes());
        $this->assertTrue(Validator::make(['file' => UploadedFile::fake()->create('too-big.pdf', 102401, 'application/pdf')], $rules)->fails());
    }

    public function test_owner_adds_certificates_to_an_instructor_and_the_pdf_field_is_gone(): void
    {
        Storage::fake('public');
        Repeater::fake();
        $instructor = Instructor::create(['name' => ['th' => 'ครูใบไม้'], 'is_active' => true]);

        $this->actingAs($this->owner);
        $this->get('/admin/instructors/'.$instructor->id.'/edit')
            ->assertOk()
            ->assertSee('ใบรับรอง/เกียรติบัตร')
            ->assertDontSee('ไฟล์รายละเอียดคอร์ส (PDF)');

        Livewire::test(EditInstructor::class, ['record' => $instructor->getRouteKey()])
            ->fillForm([
                'certificates' => [
                    ['kind' => 'certificate', 'title' => ['th' => 'เกียรติบัตรครูดีเด่น'], 'file_path' => [UploadedFile::fake()->image('award.jpg')]],
                    ['kind' => 'certificate', 'title' => ['th' => ''], 'file_path' => [UploadedFile::fake()->create('license.pdf', 100, 'application/pdf')]],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $certificates = $instructor->certificates()->get();
        $this->assertCount(2, $certificates);
        $this->assertSame([InstructorFile::CERTIFICATE], $certificates->pluck('kind')->unique()->values()->all());
        $this->assertTrue($certificates[0]->isImage());
        $this->assertFalse($certificates[1]->isImage());
        foreach ($certificates as $file) {
            Storage::disk('public')->assertExists($file->file_path);
        }

        // A Word file is not a certificate.
        Livewire::test(EditInstructor::class, ['record' => $instructor->getRouteKey()])
            ->fillForm(['certificates' => [['kind' => 'certificate', 'file_path' => [UploadedFile::fake()->create('cv.docx', 50, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')]]]])
            ->call('save')
            ->assertHasFormErrors();
    }

    public function test_removing_or_replacing_a_file_deletes_only_that_file(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        foreach (['courses/documents/a.pdf', 'courses/documents/b.pdf', 'courses/documents/new.pdf', 'instructors/certificates/c.jpg', 'instructors/certificates/d.jpg'] as $path) {
            $disk->put($path, 'x');
        }
        $a = $this->course->documents()->create(['file_path' => 'courses/documents/a.pdf']);
        $b = $this->course->documents()->create(['file_path' => 'courses/documents/b.pdf']);
        $teacher = Instructor::create(['name' => ['th' => 'ครูใบไม้'], 'is_active' => true]);
        $c = $teacher->certificates()->create(['kind' => 'certificate', 'file_path' => 'instructors/certificates/c.jpg']);
        $teacher->certificates()->create(['kind' => 'certificate', 'file_path' => 'instructors/certificates/d.jpg']);

        $a->delete();
        $b->update(['file_path' => 'courses/documents/new.pdf']);
        $c->delete();

        $disk->assertMissing('courses/documents/a.pdf');
        $disk->assertMissing('courses/documents/b.pdf');
        $disk->assertExists('courses/documents/new.pdf');
        $disk->assertMissing('instructors/certificates/c.jpg');
        $disk->assertExists('instructors/certificates/d.jpg');
    }

    public function test_course_page_shows_its_own_documents_and_instructor_certificates(): void
    {
        $teacher = Instructor::create(['name' => ['th' => 'ครูใบไม้'], 'is_active' => true]);
        $hidden = Instructor::create(['name' => ['th' => 'ครูซ่อน'], 'is_active' => false]);
        $this->course->instructors()->attach([$teacher->id => ['is_primary' => true], $hidden->id => ['is_primary' => false]]);
        $hidden->certificates()->create(['kind' => 'certificate', 'title' => ['th' => 'ใบรับรองลับ'], 'file_path' => 'instructors/certificates/secret.jpg']);

        // The same instructor teaches another course: its documents never show here.
        $other = $this->openCourse('other-course');
        $other->instructors()->attach($teacher->id, ['is_primary' => true]);
        $other->documents()->create(['title' => ['th' => 'เอกสารคอร์สอื่น'], 'file_path' => 'courses/documents/other.pdf']);

        // Nothing uploaded yet: neither block shows.
        $this->get(route('courses.show', $this->course))
            ->assertOk()
            ->assertDontSee('เอกสารรายละเอียดคอร์ส')
            ->assertDontSee('ใบรับรองและเกียรติบัตรของผู้สอน');

        foreach (range(1, 3) as $n) {
            $this->course->documents()->create(['title' => ['th' => "เอกสาร $n"], 'file_path' => "courses/documents/d$n.pdf", 'sort_order' => $n]);
        }
        foreach (range(1, 5) as $n) {
            $teacher->certificates()->create(['kind' => 'certificate', 'title' => ['th' => "ใบรับรอง $n"], 'file_path' => "instructors/certificates/c$n.jpg", 'sort_order' => $n]);
        }

        $page = $this->get(route('courses.show', $this->course))->assertOk();
        $page->assertSeeInOrder(['กำหนดการ', 'เอกสารรายละเอียดคอร์ส', 'เอกสาร 1', 'เอกสาร 3', 'ผู้สอน', 'ใบรับรองและเกียรติบัตรของผู้สอน', 'ใบรับรอง 1', 'ใบรับรอง 5'])
            ->assertDontSee('เอกสารคอร์สอื่น')
            ->assertDontSee('ใบรับรองลับ')
            ->assertDontSee('file-list is-scroll', false);

        // The other course shows its own document and the shared instructor's certificates.
        $this->get(route('courses.show', $other))->assertOk()
            ->assertSee('เอกสารคอร์สอื่น')
            ->assertDontSee('เอกสาร 1')
            ->assertSee('ใบรับรอง 1');

        // A fourth document and a sixth certificate turn both lists into scrolling boxes.
        $this->course->documents()->create(['title' => ['th' => 'เอกสาร 4'], 'file_path' => 'courses/documents/d4.pdf', 'sort_order' => 4]);
        $teacher->certificates()->create(['kind' => 'certificate', 'title' => ['th' => 'ใบรับรอง 6'], 'file_path' => 'instructors/certificates/c6.pdf', 'sort_order' => 6]);

        $html = $this->get(route('courses.show', $this->course))->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, 'file-list is-scroll'));
        $this->assertStringContainsString('aria-label="เอกสารรายละเอียดคอร์ส"', $html);

        // Hiding the instructor hides their certificates but never the course's documents.
        $teacher->update(['is_active' => false]);
        $this->get(route('courses.show', $this->course))->assertOk()
            ->assertSee('เอกสาร 4')
            ->assertDontSee('ใบรับรองและเกียรติบัตรของผู้สอน');
    }

    public function test_deleting_a_course_deletes_its_document_files(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        $disk->put('courses/documents/gone.pdf', 'x');
        $disk->put('courses/documents/keep.pdf', 'x');
        $empty = Course::create(['slug' => 'no-sign-ups', 'title' => ['th' => 'คอร์สไม่มีผู้สมัคร'], 'is_published' => false]);
        $empty->documents()->create(['file_path' => 'courses/documents/gone.pdf']);
        $this->course->documents()->create(['file_path' => 'courses/documents/keep.pdf']);

        $this->actingAs($this->owner);
        Livewire::test(ListCourses::class)->callTableAction('delete', $empty);

        $this->assertModelMissing($empty);
        $this->assertDatabaseMissing('course_documents', ['course_id' => $empty->id]);
        $disk->assertMissing('courses/documents/gone.pdf');
        $disk->assertExists('courses/documents/keep.pdf');
    }

    // ------------------------------------------------------------ deleting an instructor

    private function openCourse(string $slug): Course
    {
        $course = Course::create(['slug' => $slug, 'title' => ['th' => 'คอร์ส '.$slug], 'is_published' => true]);
        $course->sessions()->create(['date' => today()->addDays(7), 'capacity' => 10, 'is_active' => true]);

        return $course;
    }

    public function test_an_instructor_alone_on_an_open_course_cannot_be_deleted(): void
    {
        $teacher = Instructor::create(['name' => ['th' => 'ครูใบไม้'], 'is_active' => true]);
        $open = $this->openCourse('open-one');
        $open->instructors()->attach($teacher->id, ['is_primary' => true]);

        $this->actingAs($this->owner);
        Livewire::test(ListInstructors::class)
            ->mountTableAction('delete', $teacher)
            ->assertMountedActionModalSee(['ลบผู้สอนไม่ได้', 'คอร์ส open-one', 'กรุณาเพิ่มผู้สอนคนอื่นในคอร์สนี้ก่อน'])
            ->assertMountedActionModalDontSee('ชื่อจะหายจาก');

        // Even when the delete is sent anyway, nothing goes.
        Livewire::test(ListInstructors::class)
            ->callTableAction('delete', $teacher)
            ->assertNotified('ลบผู้สอนไม่ได้');
        $this->assertModelExists($teacher);
        $this->assertTrue($open->instructors()->whereKey($teacher->id)->exists());

        // Another instructor who is hidden from the site does not count as a replacement.
        $hidden = Instructor::create(['name' => ['th' => 'ครูซ่อน'], 'is_active' => false]);
        $open->instructors()->attach($hidden->id, ['is_primary' => false]);
        $this->assertCount(1, $teacher->blockingCourses());
        $this->assertSame(today()->addDays(7)->toDateString(), substr((string) $teacher->blockingCourses()->first()->next_date, 0, 10));
    }

    public function test_only_open_courses_without_another_instructor_block_a_delete(): void
    {
        $teacher = Instructor::create(['name' => ['th' => 'ครูใบไม้'], 'is_active' => true]);
        $helper = Instructor::create(['name' => ['th' => 'ครูผู้ช่วย'], 'is_active' => true]);

        $draft = $this->openCourse('draft');
        $draft->update(['is_published' => false]);
        $past = Course::create(['slug' => 'past', 'title' => ['th' => 'คอร์สจบแล้ว'], 'is_published' => true]);
        $past->sessions()->create(['date' => today()->subDay(), 'capacity' => 10, 'is_active' => true]);
        $closed = Course::create(['slug' => 'closed', 'title' => ['th' => 'รอบปิด'], 'is_published' => true]);
        $closed->sessions()->create(['date' => today()->addDays(3), 'capacity' => 10, 'is_active' => false]);
        $shared = $this->openCourse('shared');
        $shared->instructors()->attach($helper->id, ['is_primary' => false]);

        foreach ([$draft, $past, $closed, $shared] as $course) {
            $course->instructors()->attach($teacher->id, ['is_primary' => false]);
        }

        $this->assertCount(0, $teacher->blockingCourses());

        // A session today still counts as open.
        $today = Course::create(['slug' => 'today', 'title' => ['th' => 'เรียนวันนี้'], 'is_published' => true]);
        $today->sessions()->create(['date' => today(), 'capacity' => 10, 'is_active' => true]);
        $today->instructors()->attach($teacher->id, ['is_primary' => false]);
        $this->assertSame(['today'], $teacher->blockingCourses()->pluck('slug')->all());
    }

    public function test_deleting_an_instructor_removes_them_everywhere_with_their_files(): void
    {
        Storage::fake('public');
        $disk = Storage::disk('public');
        foreach (['instructors/me.jpg', 'instructors/certificates/old.pdf', 'instructors/certificates/a.jpg', 'instructors/certificates/b.pdf', 'instructors/certificates/shared.pdf', 'instructors/other.jpg', 'courses/documents/outline.pdf'] as $path) {
            $disk->put($path, 'x');
        }

        $teacher = Instructor::create(['name' => ['th' => 'ครูใบไม้'], 'is_active' => true, 'portrait_path' => 'instructors/me.jpg', 'certificate_path' => 'instructors/certificates/old.pdf']);
        $teacher->certificates()->create(['kind' => 'certificate', 'file_path' => 'instructors/certificates/old.pdf']);
        $teacher->certificates()->create(['kind' => 'certificate', 'file_path' => 'instructors/certificates/a.jpg']);
        $teacher->certificates()->create(['kind' => 'certificate', 'file_path' => 'instructors/certificates/b.pdf']);
        $teacher->certificates()->create(['kind' => 'certificate', 'file_path' => 'instructors/certificates/shared.pdf']);

        $other = Instructor::create(['name' => ['th' => 'ครูต้นกล้า'], 'is_active' => true, 'portrait_path' => 'instructors/other.jpg', 'sort_order' => 2]);
        $other->certificates()->create(['kind' => 'certificate', 'file_path' => 'instructors/certificates/shared.pdf']);

        $shared = $this->openCourse('with-other');
        $shared->instructors()->attach([$teacher->id => ['is_primary' => true], $other->id => ['is_primary' => false]]);
        $shared->documents()->create(['title' => ['th' => 'รายละเอียดหลักสูตร'], 'file_path' => 'courses/documents/outline.pdf']);
        $draft = Course::create(['slug' => 'draft-only', 'title' => ['th' => 'คอร์สร่าง'], 'is_published' => false]);
        $draft->instructors()->attach($teacher->id, ['is_primary' => true]);
        $registration = $this->registration();

        $this->actingAs($this->owner);
        Livewire::test(ListInstructors::class)
            ->mountTableAction('delete', $teacher)
            ->assertMountedActionModalSee(['ลบผู้สอน ครูใบไม้', 'ชื่อจะหายจาก 2 คอร์ส', 'คอร์ส with-other', 'ยังมีผู้สอนอีก 1 คน', 'คอร์สร่าง', 'ไม่ได้เผยแพร่', 'รูป 1', 'ใบรับรอง 4'])
            ->assertMountedActionModalDontSee('PDF');

        Livewire::test(ListInstructors::class)
            ->callTableAction('delete', $teacher)
            ->assertNotified('ลบผู้สอนแล้ว');

        $this->assertModelMissing($teacher);
        $this->assertDatabaseMissing('course_instructor', ['instructor_id' => $teacher->id]);
        $this->assertDatabaseMissing('instructor_files', ['instructor_id' => $teacher->id]);

        // Their own files go; a file the other instructor also uses stays, as do the other's files.
        foreach (['instructors/me.jpg', 'instructors/certificates/old.pdf', 'instructors/certificates/a.jpg', 'instructors/certificates/b.pdf'] as $path) {
            $disk->assertMissing($path);
        }
        $disk->assertExists('instructors/certificates/shared.pdf');
        $disk->assertExists('instructors/other.jpg');

        // The course's own documents belong to the course and stay.
        $disk->assertExists('courses/documents/outline.pdf');
        $this->assertSame(1, $shared->documents()->count());

        // The other instructor becomes the main one; sign-ups are untouched.
        $this->assertTrue((bool) $shared->instructors()->whereKey($other->id)->first()->pivot->is_primary);
        $this->assertModelExists($registration);
        $this->get(route('courses.show', $shared))->assertOk()->assertSee('ครูต้นกล้า')->assertDontSee('ครูใบไม้')->assertSee('รายละเอียดหลักสูตร');
    }

    public function test_an_instructor_in_no_course_is_deleted_with_a_plain_notice(): void
    {
        $loner = Instructor::create(['name' => ['th' => 'ครูใหม่'], 'is_active' => true]);

        $this->actingAs($this->owner);
        Livewire::test(ListInstructors::class)
            ->mountTableAction('delete', $loner)
            ->assertMountedActionModalSee(['ลบผู้สอน ครูใหม่', 'ลบแล้วกู้คืนไม่ได้'])
            ->assertMountedActionModalDontSee(['ชื่อจะหายจาก', 'ไฟล์ของผู้สอนคนนี้จะถูกลบด้วย']);

        Livewire::test(ListInstructors::class)->callTableAction('delete', $loner);
        $this->assertModelMissing($loner);
    }

    // ------------------------------------------------------------ menu

    private function menuGroup(string $key): CourseMenuGroup
    {
        return CourseMenuGroup::where('key', $key)->firstOrFail();
    }

    public function test_amenities_get_a_key_a_group_and_a_free_or_paid_type(): void
    {
        $this->actingAs($this->owner);
        $drinks = $this->menuGroup('refreshment');

        $this->get('/admin/course-menu')->assertOk()->assertSee('สิ่งอำนวยความสะดวก');
        $this->get('/admin/course-menu-groups')->assertOk()->assertSee('กลุ่มสิ่งอำนวยความสะดวก');

        // Free: the price is never kept.
        Livewire::test(CreateCourseMenuItem::class)
            ->fillForm(['group_id' => $drinks->id, 'is_free' => 'free', 'is_active' => true, 'title' => ['th' => 'บริการฟรี', 'en' => '', 'zh' => ''], 'description' => ['th' => "1. น้ำเปล่าแช่เย็น 1 ขวด\n2. ชาใบหม่อน (เย็น)", 'en' => '', 'zh' => '']])
            ->assertFormFieldHidden('price')
            ->call('create')
            ->assertHasNoFormErrors();
        $free = CourseMenuItem::where('title->th', 'บริการฟรี')->firstOrFail();
        $this->assertStringStartsWith('item-', $free->key);
        $this->assertTrue($free->is_free);
        $this->assertSame('0.00', $free->price);
        $this->assertSame($drinks->id, $free->group_id);
        $this->assertSame('refreshment', $free->group);

        // Paid with a price; paid with no price reads "ราคาทั่วไป".
        Livewire::test(CreateCourseMenuItem::class)
            ->fillForm(['group_id' => $drinks->id, 'is_free' => 'paid', 'price' => 45, 'is_active' => true, 'title' => ['th' => 'ชาดอกไม้', 'en' => '', 'zh' => '']])
            ->assertFormFieldVisible('price')
            ->call('create')
            ->assertHasNoFormErrors();
        $paid = CourseMenuItem::where('title->th', 'ชาดอกไม้')->firstOrFail();
        $this->assertFalse($paid->is_free);
        $this->assertSame('45 ฿', CourseMenuItemResource::priceLabel($paid));
        $this->assertSame('ราคาทั่วไป', CourseMenuItemResource::priceLabel(CourseMenuItem::where('key', 'water')->firstOrFail()));

        // Left at its default the type is paid.
        Livewire::test(CreateCourseMenuItem::class)
            ->assertFormSet(['is_free' => 'paid', 'group_id' => CourseMenuGroup::ordered()->first()->id])
            ->fillForm(['title' => ['th' => 'ร่ม', 'en' => '', 'zh' => '']])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertFalse(CourseMenuItem::where('title->th', 'ร่ม')->firstOrFail()->is_free);

        // The edit form opens on the saved type.
        Livewire::test(EditCourseMenuItem::class, ['record' => $free->getRouteKey()])->assertFormSet(['is_free' => 'free']);

        // Switching a paid item to free drops its price.
        Livewire::test(EditCourseMenuItem::class, ['record' => $paid->getRouteKey()])
            ->assertFormSet(['is_free' => 'paid', 'price' => '45.00'])
            ->fillForm(['is_free' => 'free'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('0.00', $paid->fresh()->price);

        // The old heading rows are not amenities any more: not listed, not editable.
        CourseMenuItem::create(['key' => 'courseEquipment', 'group' => 'equipment', 'group_id' => $this->menuGroup('equipment')->id, 'title' => ['th' => 'อุปกรณ์การเรียน']]);
        Livewire::test(ListCourseMenuItems::class)
            ->assertCanSeeTableRecords([$free, $paid])
            ->assertCanNotSeeTableRecords(CourseMenuItem::where('key', 'courseEquipment')->get());
        $heading = CourseMenuItem::where('key', 'courseEquipment')->firstOrFail();
        $this->get('/admin/course-menu/'.$heading->id.'/edit')->assertNotFound();
    }

    public function test_owner_adds_an_amenity_group_and_it_shows_on_the_course_pages(): void
    {
        $this->actingAs($this->owner);

        Livewire::test(CreateCourseMenuGroup::class)
            ->fillForm(['title' => ['th' => 'ที่จอดรถ', 'en' => 'Parking', 'zh' => ''], 'is_active' => true])
            ->call('create')
            ->assertHasNoFormErrors();
        $parking = CourseMenuGroup::where('title->th', 'ที่จอดรถ')->firstOrFail();
        $this->assertStringStartsWith('group-', $parking->key);
        $this->assertSame(CourseMenuGroup::max('sort_order'), $parking->sort_order);

        // The new group is a choice on the amenity form.
        Livewire::test(CreateCourseMenuItem::class)
            ->fillForm(['group_id' => $parking->id, 'is_free' => 'free', 'is_active' => true, 'title' => ['th' => 'ลานจอดรถในสวน', 'en' => '', 'zh' => '']])
            ->call('create')
            ->assertHasNoFormErrors();
        CourseMenuItem::create(['key' => 'item-hiddenx', 'group_id' => $parking->id, 'is_free' => false, 'is_active' => false, 'title' => ['th' => 'รถรับส่ง']]);
        CourseMenuItem::create(['key' => 'item-freebie', 'group_id' => $this->menuGroup('refreshment')->id, 'is_free' => true, 'title' => ['th' => 'บริการฟรี'], 'description' => ['th' => "1. น้ำเปล่าแช่เย็น 1 ขวด\n2. ชาใบหม่อน (เย็น)"]]);

        foreach ([route('courses'), route('courses.show', $this->course)] as $url) {
            $html = $this->get($url)->assertOk()
                ->assertSee('สิ่งอำนวยความสะดวกในวันเรียน')
                ->assertSee('ที่จอดรถ')
                ->assertSee('ลานจอดรถในสวน')
                ->assertDontSee('รถรับส่ง')
                ->assertSee('ไม่มีค่าใช้จ่าย')
                ->assertSee('มีค่าใช้จ่าย')
                ->assertSee('ชาใบหม่อน (เย็น)')
                ->assertSee('data-menu-scroll aria-labelledby="menu-group-'.$parking->id.'"', false)
                ->getContent();
            // In the drinks card: the free part comes before the paid part.
            $card = substr($html, strpos($html, 'บริการฟรี') - 600, 2000);
            $this->assertLessThan(strpos($card, 'data-kind="paid"'), strpos($card, 'data-kind="free"'));
        }

        // A hidden group hides all its items.
        $parking->update(['is_active' => false]);
        $this->get(route('courses'))->assertOk()->assertDontSee('ลานจอดรถในสวน');

        // No shown amenity at all: the block goes.
        CourseMenuItem::query()->update(['is_active' => false]);
        $this->get(route('courses.show', $this->course))->assertOk()->assertDontSee('สิ่งอำนวยความสะดวกในวันเรียน');
    }

    public function test_a_group_with_items_cannot_be_deleted(): void
    {
        $this->actingAs($this->owner);
        $drinks = $this->menuGroup('refreshment');
        $count = $drinks->items()->listed()->count();
        $this->assertGreaterThan(0, $count);

        Livewire::test(ListCourseMenuGroups::class)
            ->mountTableAction('delete', $drinks)
            ->assertMountedActionModalSee(['ลบกลุ่มนี้ไม่ได้', "กลุ่มนี้ยังมี {$count} รายการ"]);
        Livewire::test(ListCourseMenuGroups::class)
            ->callTableAction('delete', $drinks)
            ->assertNotified('ลบกลุ่มนี้ไม่ได้');
        $this->assertModelExists($drinks);
        $this->assertSame($count, $drinks->items()->listed()->count());

        // Empty, except for an old heading row: it goes, the heading row stays.
        $empty = CourseMenuGroup::create(['title' => ['th' => 'กลุ่มว่าง']]);
        $heading = CourseMenuItem::create(['key' => 'courseRefreshments', 'group_id' => $empty->id, 'title' => ['th' => 'หัวข้อเก่า']]);
        Livewire::test(ListCourseMenuGroups::class)
            ->mountTableAction('delete', $empty)
            ->assertMountedActionModalSee('ลบแล้วกู้คืนไม่ได้');
        Livewire::test(ListCourseMenuGroups::class)
            ->callTableAction('delete', $empty)
            ->assertNotified('ลบกลุ่มแล้ว');
        $this->assertModelMissing($empty);
        $this->assertNull($heading->fresh()->group_id);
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
