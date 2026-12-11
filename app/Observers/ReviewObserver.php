<?php

namespace App\Observers;

use App\Models\Review;
use App\Services\AdminNotificationService;

class ReviewObserver
{
    public function __construct(
        private readonly AdminNotificationService $adminNotificationService,
    ) {}

    public function created(Review $review): void
    {
        if ($review->status === 'pending') {
            $this->adminNotificationService->pendingReviewCreated($review);
        }
    }
}
