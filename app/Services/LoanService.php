<?php

namespace App\Services;

use App\Dao\LoanDao;
use App\Exceptions\LoanConflict;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LoanService
{
    public function __construct(private LoanDao $loans) {}

    public function request(
        User $employee,
        int $assetId,
        string $startDate,
        string $endDate,
        string $purpose,
    ): Loan {
        return DB::transaction(function () use ($employee, $assetId, $startDate, $endDate, $purpose) {
            $asset = $this->loans->lockAsset($assetId);

            if ($asset->status !== 'available') {
                throw new LoanConflict('This asset is not available for borrowing.');
            }

            $loan = new Loan([
                'user_id' => $employee->id,
                'asset_id' => $asset->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'purpose' => $purpose,
            ]);
            $loan->status = 'pending';
            $this->loans->save($loan);

            return $loan;
        });
    }

    public function approve(Loan $loan, User $admin): Loan
    {
        return DB::transaction(function () use ($loan, $admin) {
            $asset = $this->loans->lockAsset($loan->asset_id);
            $fresh = $this->loans->lockLoan($loan->id);

            if ($fresh->status !== 'pending'
                || $asset->status !== 'available'
                || $this->loans->isBlocked($fresh)) {
                throw new LoanConflict('This loan cannot be approved.');
            }

            $fresh->status = 'approved';
            $fresh->decided_by = $admin->id;
            $fresh->decided_at = now();
            $this->loans->save($fresh);

            return $fresh;
        });
    }

    public function reject(Loan $loan, User $admin, string $reason): Loan
    {
        return DB::transaction(function () use ($loan, $admin, $reason) {
            $fresh = $this->loans->lockLoan($loan->id);

            if ($fresh->status !== 'pending') {
                throw new LoanConflict('Only pending loans can be rejected.');
            }

            $fresh->status = 'rejected';
            $fresh->decided_by = $admin->id;
            $fresh->decided_at = now();
            $fresh->rejection_reason = $reason;
            $this->loans->save($fresh);

            return $fresh;
        });
    }

    public function cancel(Loan $loan): Loan
    {
        return DB::transaction(function () use ($loan) {
            $fresh = $this->loans->lockLoan($loan->id);

            if ($fresh->status !== 'pending') {
                throw new LoanConflict('Only pending loans can be cancelled.');
            }

            $fresh->status = 'cancelled';
            $this->loans->save($fresh);

            return $fresh;
        });
    }

    public function return(Loan $loan): Loan
    {
        return DB::transaction(function () use ($loan) {
            $fresh = $this->loans->lockLoan($loan->id);

            if ($fresh->status !== 'approved') {
                throw new LoanConflict('Only approved loans can be marked returned.');
            }

            $fresh->status = 'returned';
            $fresh->returned_at = now();
            $this->loans->save($fresh);

            return $fresh;
        });
    }
}