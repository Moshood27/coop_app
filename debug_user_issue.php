<?php
require __DIR__ . '/backend/vendor/autoload.php';
$app = require_once __DIR__ . '/backend/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Contribution;

$user = User::where('membership_no', 'AT-TAQWA/09/001')->first();

if (!$user) {
    echo "User not found\n";
    exit;
}

echo "User ID: " . $user->id . "\n";
echo "Name: " . $user->name . "\n";

$contributions = Contribution::where('user_id', $user->id)
    ->whereDate('paid_at', '2026-12-19')
    ->orWhere(function($q) use ($user) {
        $q->where('user_id', $user->id)
          ->whereNull('paid_at')
          ->whereDate('created_at', '2026-12-19');
    })
    ->get();

echo "Contributions on 2026-12-19:\n";
foreach ($contributions as $con) {
    echo "ID: {$con->id}, Amount: {$con->amount}, Scheme ID: {$con->scheme_id}, Status: {$con->status}, Paid At: {$con->paid_at}, Created At: {$con->created_at}\n";
}
