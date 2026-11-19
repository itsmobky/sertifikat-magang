<?php

use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Participant;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// Local browser test fixture only; never a production seeder.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! app()->environment('local')) {
    throw new RuntimeException('Local environment only');
}
$file = storage_path('framework/browser-test-credentials.json');
if (($argv[1] ?? '') === 'cleanup') {
    if (file_exists($file)) {
        $d = json_decode(file_get_contents($file), true);
        $u = User::where('email', $d['email'])->first();
        if ($u) {
            $ids = AuditLog::where('user_id', $u->id)->where('subject_type', 'Participant')->pluck('subject_id');
            Certificate::whereIn('participant_id', $ids)->delete();
            Participant::withTrashed()->whereIn('id', $ids)->forceDelete();
            AuditLog::where('user_id', $u->id)->delete();
            DB::table('sessions')->where('user_id', $u->id)->delete();
            $u->delete();
        }unlink($file);
    }echo "Temporary browser fixtures removed.\n";
    exit;
}
$d = ['email' => 'browser-'.bin2hex(random_bytes(8)).'@example.test', 'password' => bin2hex(random_bytes(24))];
$u = User::create(['name' => 'Petugas Pengujian Sementara', 'email' => $d['email'], 'password' => Hash::make($d['password'])]);
file_put_contents($file, json_encode($d));
echo "Temporary random browser fixture prepared (credentials not displayed).\n";
