<?php

namespace App\Dao;

use App\Models\Asset;
use App\Models\Loan;

interface LoanDao
{
    public function lockAsset(int $assetId): Asset;

    public function lockLoan(int $loanId): Loan;

    public function isBlocked(Loan $loan): bool;

    public function save(Loan $loan): void;
}