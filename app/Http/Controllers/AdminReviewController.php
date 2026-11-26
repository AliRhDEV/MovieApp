<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminReviewController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:all,visible,hidden'],
            'q' => ['nullable', 'string', 'max:255'],
        ]);

        $status = $validated['status'] ?? 'all';
        $search = trim($validated['q'] ?? '');

        $reviews = Review::query()
            ->with(['user', 'movie', 'moderator'])
            ->when($status === 'visible', fn ($query) => $query->where('is_hidden', false))
            ->when($status === 'hidden', fn ($query) => $query->where('is_hidden', true))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('body', 'like', '%'.$search.'%')
                        ->orWhereHas('movie', fn ($movie) => $movie->where('title', 'like', '%'.$search.'%'))
                        ->orWhereHas('user', function ($user) use ($search) {
                            $user->where('name', 'like', '%'.$search.'%')
                                ->orWhere('email', 'like', '%'.$search.'%');
                        });
                });
            })
            ->latest()
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reviews.index', [
            'reviews' => $reviews,
            'status' => $status,
            'search' => $search,
            'counts' => [
                'all' => Review::count(),
                'visible' => Review::where('is_hidden', false)->count(),
                'hidden' => Review::where('is_hidden', true)->count(),
            ],
        ]);
    }

    /** Hide a review from the movie page, profiles and ratings. The row is kept. */
    public function hide(Request $request, Review $review): RedirectResponse
    {
        if (! $review->is_hidden) {
            $this->recordModeration($request, $review, true);
        }

        return back()->with('status', __('The review has been hidden.'));
    }

    /** Make a hidden review public again. */
    public function restore(Request $request, Review $review): RedirectResponse
    {
        if ($review->is_hidden) {
            $this->recordModeration($request, $review, false);
        }

        return back()->with('status', __('The review is visible again.'));
    }

    private function recordModeration(Request $request, Review $review, bool $hidden): void
    {
        // These columns are not mass assignable on purpose, so they are set explicitly.
        $review->forceFill([
            'is_hidden' => $hidden,
            'moderation_status' => $hidden ? 'hidden' : 'visible',
            'moderated_by' => $request->user()->id,
            'moderated_at' => now(),
        ])->save();
    }
}
