<?php

namespace App\Console\Commands;

use App\Mail\OpsFailedJobsAlert;
use App\Services\Ops\OpsHeartbeat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MonitorOps extends Command
{
    public const ALERTED_KEY = 'ops:monitor:alerted-failed-jobs';

    protected $signature = 'ops:monitor';

    protected $description = 'Catat heartbeat scheduler dan kirim alert untuk failed queue job baru.';

    public function handle(OpsHeartbeat $heartbeat): int
    {
        $heartbeat->schedulerPing();

        $current = DB::table((string) config('queue.failed.table', 'failed_jobs'))
            ->pluck('id')
            ->map(fn ($id): string => (string) $id)
            ->all();

        $alerted = Cache::get(self::ALERTED_KEY, []);
        $alerted = is_array($alerted) ? array_map('strval', $alerted) : [];

        $new = array_values(array_diff($current, $alerted));

        if ($new !== []) {
            $this->sendAlert(count($new));
        }

        Cache::forever(self::ALERTED_KEY, $current);

        return self::SUCCESS;
    }

    private function sendAlert(int $count): void
    {
        Log::critical('Failed queue jobs detected.', ['count' => $count]);

        $email = config('ops.alert_email');

        if (! is_string($email) || $email === '') {
            return;
        }

        try {
            Mail::to($email)->send(new OpsFailedJobsAlert($count, now()->toDateTimeString()));
        } catch (Throwable) {
            Log::error('Failed to send ops failed jobs alert email.');
        }
    }
}
