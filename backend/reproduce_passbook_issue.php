<?php

use App\Models\User;
use App\Models\Scheme;
use App\Models\Contribution;
use App\Services\PassbookService;
use Illuminate\Support\Carbon;

// Find or create a test user
$user = User::where('email', 'test_passbook@example.com')->first();
if (!$user) {
    $user = User::create([
        'name' => 'Test',
        'surname' => 'Passbook',
        'email' => 'test_passbook@example.com',
        'password' => bcrypt('password'),
        'membership_number' => 'TEST001',
    ]);
}

// Find Savings and Shares schemes
$savingsScheme = Scheme::where('name', 'Savings')->first() ?? Scheme::create(['name' => 'Savings', 'active' => true]);
$sharesScheme = Scheme::where('name', 'Shares')->first() ?? Scheme::create(['name' => 'Shares', 'active' => true]);

// Clean up old contributions for this user
Contribution::where('user_id', $user->id)->delete();

$year = 2026;
$month = 10; // October

// Create TWO contributions for Savings in October 2026
Contribution::create([
    'user_id' => $user->id,
    'scheme_id' => $savingsScheme->id,
    'amount' => 5000,
    'status' => 'success',
    'paid_at' => Carbon::create($year, $month, 10, 10, 0, 0),
    'reference' => 'REF1',
]);

Contribution::create([
    'user_id' => $user->id,
    'scheme_id' => $savingsScheme->id,
    'amount' => 5000,
    'status' => 'success',
    'paid_at' => Carbon::create($year, $month, 15, 14, 0, 0),
    'reference' => 'REF2',
]);

// Create ONE contribution for Shares in October 2026
Contribution::create([
    'user_id' => $user->id,
    'scheme_id' => $sharesScheme->id,
    'amount' => 2000,
    'status' => 'success',
    'paid_at' => Carbon::create($year, $month, 12, 11, 0, 0),
    'reference' => 'REF3',
]);

$service = new PassbookService();
$data = $service->getPassbookData($user, $year);

echo "Matrix Rows: " . count($data['matrix']) . "\n";
foreach ($data['matrix'] as $row) {
    echo "Scheme: " . $row['scheme_name'] . " | Oct: " . $row['months'][$month] . " | Total: " . $row['total'] . "\n";
}

echo "Grand Total: " . $data['grand_total'] . "\n";
echo "Total Year Contributions: " . count($data['year_contributions']) . "\n";

foreach($data['year_contributions'] as $c) {
    echo "ID: " . $c->id . " | Scheme: " . ($c->scheme->name ?? 'N/A') . " | Amount: " . $c->amount . " | Date: " . ($c->paid_at ?? $c->created_at) . "\n";
}
