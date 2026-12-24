<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Post\PrunePublishedPostMedia;
use App\Support\PostMediaRetention;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;

#[Signature('posts:prune-media {--dry-run : Count the files without deleting anything}')]
#[Description('Delete the media files of published posts past the media retention, keeping the posts')]
class PrunePublishedPostMediaCommand extends Command
{
    public function handle(): int
    {
        try {
            $days = PostMediaRetention::days();
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($days === null) {
            $this->info('POST_MEDIA_RETENTION_DAYS is not set: media stays as long as its post.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $this->option('dry-run');
        $result = PrunePublishedPostMedia::execute(now()->subDays($days), $dryRun);

        $this->info(sprintf(
            '%d file(s) of %d published post(s), %.1f MB, %s.',
            $result['files'],
            $result['posts'],
            $result['bytes'] / 1048576,
            $dryRun ? 'would be deleted' : 'deleted',
        ));

        return self::SUCCESS;
    }
}
