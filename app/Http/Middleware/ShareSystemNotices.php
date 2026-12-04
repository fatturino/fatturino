<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Cloud\SystemNotice;
use App\Cloud\SystemNoticeCollector;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ShareSystemNotices
{
    public function __construct(
        private readonly SystemNoticeCollector $collector,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $notices = array_map(
            static fn (SystemNotice $notice): array => $notice->toArray(),
            $this->collector->collect(),
        );

        view()->share('systemNotices', $notices);

        return $next($request);
    }
}
