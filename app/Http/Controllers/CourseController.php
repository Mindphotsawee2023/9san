<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseRegistrationRequest;
use App\Models\Course;
use App\Models\CourseMenuGroup;
use App\Models\CourseRegistration;
use App\Models\CourseSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(): View
    {
        $courses = Course::published()
            ->with(['sessions' => fn ($q) => $q->upcoming()->withTakenSeats()])
            ->get();

        $schedule = CourseSession::upcoming()
            ->withTakenSeats()
            ->whereHas('course', fn (Builder $q) => $q->where('is_published', true))
            ->with('course')
            ->limit(60)
            ->get()
            ->groupBy(fn (CourseSession $session) => $session->date->format('Y-m'));

        return view('pages.courses.index', [
            'courses' => $courses,
            'schedule' => $schedule,
            'menuGroups' => CourseMenuGroup::forCoursePages(),
        ]);
    }

    public function show(Course $course): View
    {
        abort_unless($course->is_published, 404);

        $course->load([
            'agendaItems',
            'samples',
            'instructors' => fn ($q) => $q->where('is_active', true)->orderByPivot('is_primary', 'desc'),
            'documents',
            'instructors.certificates',
            'sessions' => fn ($q) => $q->upcoming()->withTakenSeats(),
        ]);

        return view('pages.courses.show', [
            'course' => $course,
            'documents' => $course->documents,
            'certificates' => $course->instructors->flatMap(
                fn ($instructor) => $instructor->certificates->each->setRelation('instructor', $instructor)
            ),
            'openSessions' => $course->sessions->filter(fn (CourseSession $s) => $s->seatsLeft() > 0),
            'paidNames' => $course->isFree() ? [] : $course->publicPaidNames(),
            'menuGroups' => CourseMenuGroup::forCoursePages(),
        ]);
    }

    public function register(StoreCourseRegistrationRequest $request, Course $course): RedirectResponse
    {
        abort_unless($course->is_published, 404);
        $data = $request->validated();
        $paid = ! $course->isFree();

        if ($paid && ! $course->acceptsPayment()) {
            throw ValidationException::withMessages(['course_session_id' => __('หลักสูตรนี้ยังไม่เปิดรับชำระเงิน กรุณาติดต่อผู้จัด')]);
        }
        // Only an account this course offers right now.
        $account = $paid ? $course->findOfferedPaymentAccount($data['payment_account_id'] ?? null) : null;
        if ($paid && ! $account) {
            throw ValidationException::withMessages(['payment_account_id' => __('กรุณาเลือกบัญชีที่โอนเงิน')]);
        }
        if ($paid && ! $request->hasFile('slip')) {
            throw ValidationException::withMessages(['slip' => __('กรุณาแนบสลิปการโอนเงินก่อนส่งคำขอ')]);
        }

        $slipPath = $paid ? $request->file('slip')->store('slips/courses', 'local') : null;
        $publicName = $paid && $request->boolean('public_name_consent');

        try {
            $registration = DB::transaction(function () use ($data, $course, $paid, $slipPath, $publicName, $account) {
                // Lock the session row so the last seat cannot be given twice.
                $session = CourseSession::upcoming()->where('course_id', $course->id)
                    ->whereKey($data['course_session_id'])->lockForUpdate()->first();

                if (! $session) {
                    throw ValidationException::withMessages(['course_session_id' => __('ไม่พบรอบเรียนที่เปิดรับสมัคร')]);
                }
                if ($session->seatsLeft() < 1) {
                    throw ValidationException::withMessages(['course_session_id' => __('รอบเรียนนี้เต็มแล้ว กรุณาเลือกรอบอื่น')]);
                }

                return CourseRegistration::create([
                    ...CourseRegistration::paymentAccountColumns($account),
                    'code' => $this->newCode($session->date),
                    'course_session_id' => $session->id,
                    'course_id' => $course->id,
                    'name' => trim($data['name']),
                    'phone' => trim($data['phone']),
                    'line_id' => $data['line_id'] ?? null,
                    'note' => $data['note'] ?? null,
                    'amount' => $paid ? $course->price : 0,
                    'payment_required' => $paid,
                    'payment_status' => $paid ? 'pending' : 'not_required',
                    'slip_path' => $slipPath,
                    'public_name_consent' => $publicName,
                    'status' => 'pending',
                    'consent_at' => now(),
                ]);
            });
        } catch (\Throwable $e) {
            if ($slipPath) {
                Storage::disk('local')->delete($slipPath);
            }
            throw $e;
        }

        return redirect()->route('courses.registered')->with('registration_id', $registration->id);
    }

    /** "Let me know when there is a session": no seat is held. */
    public function interest(StoreCourseRegistrationRequest $request, Course $course): RedirectResponse
    {
        abort_unless($course->is_published, 404);
        $data = $request->validated();

        $registration = CourseRegistration::create([
            'code' => $this->newCode(today()),
            'course_id' => $course->id,
            'name' => trim($data['name']),
            'phone' => trim($data['phone']),
            'line_id' => $data['line_id'] ?? null,
            'note' => $data['note'] ?? null,
            'payment_status' => 'not_required',
            'status' => 'waitlist',
            'consent_at' => now(),
        ]);

        return redirect()->route('courses.registered')->with('registration_id', $registration->id);
    }

    public function registered(Request $request): View|RedirectResponse
    {
        $registration = CourseRegistration::with(['course', 'session'])->find($request->session()->get('registration_id'));
        if (! $registration) {
            return redirect()->route('courses');
        }
        $request->session()->keep('registration_id');

        return view('pages.courses.registered', ['registration' => $registration]);
    }

    private function newCode(\DateTimeInterface $date): string
    {
        do {
            $suffix = collect(range(1, 5))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->implode('');
            $code = 'CB-'.$date->format('ymd').'-'.$suffix;
        } while (CourseRegistration::where('code', $code)->exists());

        return $code;
    }
}
