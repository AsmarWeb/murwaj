<?php

namespace App\Services\Moderation;

use App\Models\Listing;
use App\Models\Report;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReportSubmission
{
    public function submit(User $reporter, Model $target, array $data): Report
    {
        return DB::transaction(function () use ($reporter, $target, $data) {
            $target = $target->newQuery()
                ->whereKey($target->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($target instanceof Listing) {
                $target->loadMissing('shop');
                $ownerId = (int) $target->shop?->user_id;
            } elseif ($target instanceof Shop) {
                $ownerId = (int) $target->user_id;
            } else {
                throw ValidationException::withMessages([
                    'report' => 'This content cannot be reported.',
                ]);
            }

            if ($ownerId === (int) $reporter->id) {
                throw ValidationException::withMessages([
                    'report' => 'You cannot report your own content.',
                ]);
            }

            $duplicate = Report::query()
                ->where('reporter_id', $reporter->id)
                ->where('reportable_type', $target->getMorphClass())
                ->where('reportable_id', $target->getKey())
                ->whereIn('status', ['pending', 'reviewing'])
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'report' => 'You already have an active report for this content.',
                ]);
            }

            return Report::create([
                'reportable_type' => $target->getMorphClass(),
                'reportable_id' => $target->getKey(),
                'reporter_id' => $reporter->id,
                'reason' => $data['reason'],
                'details' => trim($data['details']),
                'status' => 'pending',
            ]);
        }, 3);
    }
}
