<?php

namespace App\Providers;

use App\Models\Area;
use App\Models\Course;
use App\Models\ShowcaseApp;
use App\Models\User;
use Filament\Forms\Components\FileUpload;
use Filament\Tables\Table;
use Illuminate\Auth\Events\Login;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Spatie\Translatable\Facades\Translatable;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Short, stable names in payment_accountables.payable_type instead of class names.
        Relation::morphMap([
            'course' => Course::class,
            'area' => Area::class,
            'showcase_app' => ShowcaseApp::class,
        ]);

        // A missing English or Chinese text falls back to Thai, then to any language present.
        Translatable::fallback(fallbackLocale: 'th', fallbackAny: true);

        // The upload box's own text is English unless set.
        FileUpload::configureUsing(fn (FileUpload $upload) => $upload->placeholder(
            'ลากไฟล์มาวางที่นี่ หรือ <span class="filepond--label-action">เลือกไฟล์</span>'
        ));

        // On phones each row becomes a card with labelled values, instead of a
        // wide table that hides status and actions off-screen.
        Table::configureUsing(fn (Table $table) => $table->stackedOnMobile());

        // Checked once per login (bcrypt is slow), then the admin shows a reminder banner.
        Event::listen(Login::class, function (Login $event) {
            if ($event->user instanceof User) {
                session()->put('weak_password', $event->user->hasWeakPassword());
            }
        });
    }
}
