<?php

use App\Dao\LoanDao;
use App\Exceptions\LoanConflict;
use App\Models\Asset;
use App\Models\Loan;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Support\Facades\DB;

uses(Tests\TestCase::class);

it('refuses to approve a blocked loan', function () {
    DB::shouldReceive('transaction')->andReturnUsing(fn ($work) => $work());

    $loan = (new Loan)->forceFill(['id' => 1, 'asset_id' => 2, 'status' => 'pending']);
    $dao = Mockery::mock(LoanDao::class);
    $dao->shouldReceive('lockAsset')->andReturn((new Asset)->forceFill(['status' => 'available']));
    $dao->shouldReceive('lockLoan')->andReturn($loan);
    $dao->shouldReceive('isBlocked')->andReturn(true);
    $dao->shouldNotReceive('save');

    expect(fn () => (new LoanService($dao))->approve($loan, new User))
        ->toThrow(LoanConflict::class);
});