<?php

namespace App\Console\Commands;

use App\Models\SimPairingCode;
use App\service\interface\ISimConnectTrackingService;
use Illuminate\Console\Command;

class SimConnectMaintain extends Command
{
    protected $signature = 'simconnect:maintain';

    protected $description = 'Fail unanswered flight requests, abandon silent flights, delete old pairing codes';

    public function handle(ISimConnectTrackingService $tracking): int
    {
        $tracking->expire();
        SimPairingCode::where('expires_at', '<', now()->subDay())->delete();

        return self::SUCCESS;
    }
}
