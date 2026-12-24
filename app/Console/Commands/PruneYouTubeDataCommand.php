<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\YouTube\PruneYouTubeData;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('youtube:prune-data {--dry-run : Count the data without deleting anything}')]
#[Description('Delete the YouTube data of disconnected channels and of channels whose access stays revoked')]
class PruneYouTubeDataCommand extends Command
{
    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $result = PruneYouTubeData::execute($dryRun);

        $this->info(sprintf(
            '%d revoked channel(s), %d video record(s), %d channel snapshot(s) and %d sync state(s) %s.',
            $result['channels'],
            $result['publications'],
            $result['snapshots'],
            $result['sync_states'],
            $dryRun ? 'would be deleted' : 'deleted',
        ));

        if ($result['failed'] > 0) {
            $this->error("{$result['failed']} channel(s) could not be deleted; the next run tries again.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
