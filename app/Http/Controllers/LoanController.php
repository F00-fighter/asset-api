<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoanController extends Controller
{
    public function __construct(private LoanService $service) {}

    public function index(Request $request): JsonResponse
    {
        $query = Loan::with(['asset', 'user'])->orderByDesc('id');

        if ($request->user()->role !== 'admin') {
            $query->where('user_id', $request->user()->id);
        }

        return response()->json($query->paginate(15));
    }

    public function store(StoreLoanRequest $request): JsonResponse
    {
        $loan = $this->service->request(
            $request->user(),
            (int) $request->validated('asset_id'),
            $request->validated('start_date'),
            $request->validated('end_date'),
            $request->validated('purpose'),
        );

        return response()->json($loan->load(['asset', 'user']), 201);
    }

    public function update(UpdateLoanRequest $request, Loan $loan): JsonResponse
    {
        $updated = match ($request->validated('action')) {
            'approve' => $this->service->approve($loan, $request->user()),
            'reject' => $this->service->reject($loan, $request->user(), (string) $request->validated('reason')),
            'cancel' => $this->service->cancel($loan),
            'return' => $this->service->return($loan),
        };

        return response()->json($updated->load(['asset', 'user']));
    }
}