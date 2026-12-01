<?php

namespace App\Console\Commands;

use App\Services\GeoLocator;
use Illuminate\Console\Command;

class ResolveActivityGeo extends Command
{
    protected $signature = 'activity:resolve-geo {--limit=100 : Max distinct IPs to resolve this run}';

    protected $description = 'Resolve IP geolocation for activity logs (uses ip-api.com, offline).';

    public function handle(): int
    {
        $count = GeoLocator::resolvePending((int) $this->option('limit'));
        $this->info("Resolved location for {$count} IP(s).");

        return self::SUCCESS;
    }
}
