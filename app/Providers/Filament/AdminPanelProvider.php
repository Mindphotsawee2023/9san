<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\ChangePassword;
use App\Filament\Pages\DisplaySettings;
use App\Http\Controllers\Admin\LiveUpdatesController;
use App\Support\AdminDisplay;
use App\Support\SiteProfile;
use Filament\Actions\Action;
use Filament\Enums\ThemeMode;
use Filament\FontProviders\GoogleFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            // Design direction A "Garden Heritage" (see mood board, phase 0)
            // Name and logo come from the admin page "โปรไฟล์เว็บไซต์".
            ->brandName(fn () => SiteProfile::name().' Admin')
            ->brandLogo(fn () => SiteProfile::logoUrl())
            ->brandLogoHeight('2.5rem')
            ->favicon(fn () => SiteProfile::logoUrl())
            ->font('IBM Plex Sans Thai', provider: GoogleFontProvider::class)
            ->colors([
                'primary' => AdminDisplay::palette('#2d5845'),
                'warning' => Color::hex('#c19b5c'),
                'gray' => Color::Stone,
            ])
            ->darkMode(true)
            ->navigationGroups(['คอร์สเรียน', 'ตั้งค่าการจอง', 'เนื้อหาหน้าเว็บ', 'ระบบ'])
            // Light by default; each person can change it (and text size, contrast, tone)
            // on the "การแสดงผล" page. Several admins are older, so readability comes first.
            ->defaultThemeMode(ThemeMode::Light)
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => view('filament.display-preferences'))
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn () => view('filament.display-button'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => auth()->check() ? view('filament.display-fab') : '')
            ->userMenuItems([
                Action::make('display')
                    ->label('การแสดงผล')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn () => DisplaySettings::getUrl()),
                Action::make('password')
                    ->label('เปลี่ยนรหัสผ่าน')
                    ->icon(Heroicon::OutlinedKey)
                    ->url(fn () => ChangePassword::getUrl()),
            ])
            // Nudge anyone still on the starter password (checked once at login).
            ->renderHook(PanelsRenderHook::CONTENT_START, fn () => session('weak_password') ? view('filament.weak-password-banner') : '')
            // Live updates: the bell keeps new bookings, sign-ups, orders and slip results;
            // every page asks /admin/live every 10 s and refreshes what changed.
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->authenticatedRoutes(fn () => Route::get('live', LiveUpdatesController::class)->name('live'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => auth()->check() ? view('filament.live-updates') : '')
            ->sidebarCollapsibleOnDesktop()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
