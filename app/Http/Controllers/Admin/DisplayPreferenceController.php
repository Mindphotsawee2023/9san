<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminDisplay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** One tap in the mobile display FAB: save that single choice and reload the page. */
class DisplayPreferenceController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user?->is_active, 403);

        $choice = $request->validate([
            'mode' => ['sometimes', Rule::in(array_keys(AdminDisplay::MODES))],
            'size' => ['sometimes', Rule::in(array_keys(AdminDisplay::SIZES))],
            'contrast' => ['sometimes', Rule::in(array_keys(AdminDisplay::CONTRASTS))],
            'tone' => ['sometimes', Rule::in(array_keys(AdminDisplay::TONES))],
        ]);

        $user->ui_preferences = AdminDisplay::resolve([...$user->displayPreferences(), ...$choice]);
        $user->save();

        return redirect()->to(url()->previous(route('filament.admin.pages.dashboard')));
    }
}
