<?php

use App\Http\Controllers\Admin\DisplayPreferenceController;
use App\Http\Controllers\Admin\SlipController;
use App\Http\Controllers\AppOrderController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\EngagementController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\ReserveController;
use App\Http\Controllers\ShowcaseAppController;
use App\Http\Controllers\StoryController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/reserve', [ReserveController::class, 'index'])->name('reserve');
Route::get('/reserve/availability', [ReserveController::class, 'availability'])->name('reserve.availability');
Route::post('/reserve', [ReserveController::class, 'store'])->middleware('throttle:10,1')->name('reserve.store');
Route::get('/reserve/done', [ReserveController::class, 'done'])->name('reserve.done');

// The page also searches without JavaScript (?q=); find answers the box as the visitor types.
Route::get('/my-bookings', [LookupController::class, 'index'])->middleware('throttle:30,1')->name('lookup');
Route::get('/my-bookings/find', [LookupController::class, 'find'])->middleware('throttle:20,1')->name('lookup.find');
Route::post('/my-bookings/status', [LookupController::class, 'status'])->middleware('throttle:30,1')->name('lookup.status');

Route::get('/courses', [CourseController::class, 'index'])->name('courses');
Route::get('/courses/registered', [CourseController::class, 'registered'])->name('courses.registered');
Route::get('/courses/{course:slug}', [CourseController::class, 'show'])->name('courses.show');
Route::post('/courses/{course:slug}/register', [CourseController::class, 'register'])->middleware('throttle:10,1')->name('courses.register');
Route::post('/courses/{course:slug}/interest', [CourseController::class, 'interest'])->middleware('throttle:10,1')->name('courses.interest');
Route::post('/courses/{course:slug}/like', [EngagementController::class, 'like'])->middleware('throttle:30,1')->name('courses.like');
Route::get('/courses/{course:slug}/documents/{document}', [EngagementController::class, 'openDocument'])->whereNumber('document')->middleware('throttle:60,1')->name('courses.document');
Route::get('/courses/{course:slug}/documents/{document}/download', [EngagementController::class, 'downloadDocument'])->whereNumber('document')->middleware('throttle:30,1')->name('courses.document.download');

// The share bar reports each share so stories and courses can show how often they were shared.
Route::post('/share/{type}/{id}', [EngagementController::class, 'share'])->whereIn('type', ['story', 'course'])->whereNumber('id')->middleware('throttle:30,1')->name('share');

Route::get('/admin/slips/bookings/{booking}', [SlipController::class, 'booking'])->name('admin.slips.booking');
Route::get('/admin/slips/registrations/{registration}', [SlipController::class, 'registration'])->name('admin.slips.registration');
Route::get('/admin/slips/app-orders/{order}', [SlipController::class, 'appOrder'])->name('admin.slips.app-order');
// The single-account settings page became a list of accounts.
Route::redirect('/admin/payment-account', '/admin/payment-accounts');
Route::post('/admin/display-preferences', [DisplayPreferenceController::class, 'update'])->middleware('throttle:30,1')->name('admin.display.update');

Route::get('/gallery', GalleryController::class)->name('gallery');

// The search box asks again as the visitor types (debounced), so allow a steady pace.
Route::get('/stories', [StoryController::class, 'index'])->middleware('throttle:60,1')->name('stories');
Route::get('/stories/{story}', [StoryController::class, 'show'])->whereNumber('story')->name('stories.show');
Route::post('/stories/{story}/like', [EngagementController::class, 'likeStory'])->whereNumber('story')->middleware('throttle:30,1')->name('stories.like');

Route::get('/apps', [ShowcaseAppController::class, 'index'])->name('apps');
Route::get('/apps/{showcaseApp:slug}', [ShowcaseAppController::class, 'show'])->name('apps.show');
Route::get('/apps/{showcaseApp:slug}/demo', [ShowcaseAppController::class, 'demo'])->middleware('throttle:30,1')->name('apps.demo');
Route::post('/apps/{showcaseApp:slug}/like', [EngagementController::class, 'likeApp'])->middleware('throttle:30,1')->name('apps.like');
Route::get('/apps/{showcaseApp:slug}/manual', [ShowcaseAppController::class, 'manual'])->middleware('throttle:30,1')->name('apps.manual');
Route::get('/apps/{showcaseApp:slug}/order', [AppOrderController::class, 'create'])->name('apps.order');
Route::post('/apps/{showcaseApp:slug}/order', [AppOrderController::class, 'store'])->middleware('throttle:5,1')->name('apps.order.store');
Route::get('/apps/{showcaseApp:slug}/order/done', [AppOrderController::class, 'done'])->name('apps.order.done');
Route::get('/apps/{showcaseApp:slug}/manual/download', [ShowcaseAppController::class, 'downloadManual'])->middleware('throttle:30,1')->name('apps.manual.download');

Route::get('/contact', ContactController::class)->name('contact');

Route::get('/feedback', [FeedbackController::class, 'create'])->name('feedback');
Route::post('/feedback', [FeedbackController::class, 'store'])->middleware('throttle:5,1')->name('feedback.store');
