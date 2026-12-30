<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Loan> */
class LoanFactory extends Factory
{
    public function definition(): array
    {
        $start = today()->addDays(1);

        return [
            'user_id' => User::factory(),
            'asset_id' => Asset::factory(),
            'start_date' => $start->toDateString(),
            'end_date' => $start->copy()->addDays(2)->toDateString(),
            'purpose' => 'Project work',
            'status' => 'pending',
        ];
    }
}