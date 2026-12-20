<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Models\Contribution;

$u = User::where('membership_no', 'AT-TAQWA/09/001')->first();
if (!$u) {
    echo "User not found\n";
    exit;
}
echo 'User ID: ' . $u->id . "\n";
echo 'User Name: ' . $u->name . ' ' . $u->surname . "\n";

$cs = Contribution::where('user_id', $u->id)
    ->whereYear('paid_at', 2026)
    ->whereMonth('paid_at', 12)
    ->with('scheme')
    ->get();

echo "Contributions in Dec 2026:\n";
foreach($cs as $c) {
    echo 'ID: ' . $c->id . ' | Scheme: ' . ($c->scheme->name ?? 'N/A') . ' | Amount: ' . $c->amount . ' | Date: ' . $c->paid_at . ' | Status: ' . $c->status . "\n";
}
