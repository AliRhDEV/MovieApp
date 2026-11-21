<?php

namespace App\View\Components;

use App\Models\Review;
use Illuminate\View\Component;
use Illuminate\View\View;

class ReviewBody extends Component
{
    public function __construct(
        public Review $review,
        public ?int $limit = null,
        public string $bodyClass = 'prose',
    ) {}

    public function render(): View
    {
        return view('components.review-body');
    }
}
