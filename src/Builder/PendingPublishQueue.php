<?php

declare(strict_types=1);

namespace Magna\Pages\Builder;

use Illuminate\Database\Eloquent\Collection;
use Magna\Content\Entry;
use Magna\Users\User;

/**
 * Everything waiting for a reviewer, oldest first, with the pages and the
 * requesting users loaded in one read each. The review screen and the queue
 * endpoint present the same queue, so they read it the same way.
 */
final class PendingPublishQueue
{
    /**
     * @param  Collection<int, PublishRequest>  $requests
     * @param  array<string, Entry>  $pages  by entry id
     * @param  array<string, User>  $requesters  by user id
     */
    private function __construct(
        public readonly Collection $requests,
        private readonly array $pages,
        private readonly array $requesters,
    ) {}

    public static function load(): self
    {
        $pending = PublishRequest::query()
            ->where('status', PublishRequest::STATUS_PENDING)
            ->orderBy('created_at')
            ->get();

        $pages = [];
        foreach (Entry::type('page')->findMany($pending->pluck('entry_id')) as $entry) {
            $pages[(string) $entry->getKey()] = $entry;
        }

        $requesters = [];
        foreach (User::query()->findMany($pending->pluck('requested_by')) as $user) {
            $requesters[(string) $user->getKey()] = $user;
        }

        return new self($pending, $pages, $requesters);
    }

    /** The page a request is for, or null once that page is deleted. */
    public function pageOf(PublishRequest $request): ?Entry
    {
        return $this->pages[(string) $request->entry_id] ?? null;
    }

    public function requesterName(PublishRequest $request): string
    {
        return $this->requesters[(string) $request->requested_by]->name ?? 'Unknown user';
    }
}
