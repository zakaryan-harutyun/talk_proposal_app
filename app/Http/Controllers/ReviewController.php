<?php

namespace App\Http\Controllers;

use App\Models\Proposal;
use App\Models\Review;
use App\Http\Requests\StoreReviewRequest;
use App\Http\Resources\ReviewResource;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(StoreReviewRequest $request, Proposal $proposal)
    {
        $user = $request->user();

        $review = $proposal->reviews()->create([
            'reviewer_id' => $user->id,
            'rating' => $request->validated('rating'),
            'comment' => $request->validated('comment'),
        ]);

        return new ReviewResource($review->load('reviewer'));
    }
}
