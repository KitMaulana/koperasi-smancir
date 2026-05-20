<?php

// Bootstrap Laravel
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Hash;

$users = User::all();
$updatedCount = 0;

foreach ($users as $user) {
    if (Hash::check('budiutama123', $user->password)) {
        $user->password_plain = 'budiutama123';
        $user->save();
        $updatedCount++;
    }
}

echo "Berhasil memperbarui {$updatedCount} user dengan password_plain = 'budiutama123'.\n";
