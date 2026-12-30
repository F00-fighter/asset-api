<?php

namespace App\Dao;

use App\Models\Asset;
use App\Models\Loan;

class EloquentLoanDao implements LoanDao
{
    public function lockAsset(int $assetId): Asset
    {
        return Asset::lockForUpdate()->findOrFail($assetId);
    }

    public function lockLoan(int $loanId): Loan
    {
        return Loan::lockForUpdate()->findOrFail($loanId);
    }

    public function isBlocked(Loan $loan): bool
    {
        return Loan::where('asset_id', $loan->asset_id)
            ->whereKeyNot($loan->id)
            ->where('status', 'approved')
            ->where(function ($q) use ($loan) {
                $q->where(function ($overlap) use ($loan) {
                    $overlap->whereDate('start_date', '<=', $loan->end_date)
                        ->whereDate('end_date', '>=', $loan->start_date);
                })->orWhereDate('end_date', '<', today());
            })
            ->exists();
    }

    public function save(Loan $loan): void
    {
        $loan->save();
    }
}