<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFeedbackRequest;
use App\Models\Feedback;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FeedbackController extends Controller
{
    public function create(): View
    {
        return view('pages.feedback');
    }

    public function store(StoreFeedbackRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Feedback::create([
            'visit_status' => $data['visit_status'],
            'topic' => $data['topic'],
            'rating' => $data['rating'] ?? null,
            'message' => trim($data['message']),
            'name' => filled($data['name'] ?? null) ? trim($data['name']) : null,
        ]);

        return redirect()->route('feedback')->with('feedback_sent', true);
    }
}
