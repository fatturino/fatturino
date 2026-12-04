<?php

declare(strict_types=1);

namespace App\Cloud;

use Illuminate\Support\Carbon;

/**
 * Assembles system notices for Cloud tenants. Cloud gate lives here (edge).
 */
final class SystemNoticeCollector
{
    public const BILLING_WARNING_DAYS = 14;

    public function __construct(
        private readonly CentralAnnouncementReader $announcements,
    ) {}

    /**
     * @return list<SystemNotice>
     */
    public function collect(): array
    {
        if (! config('cloud.enabled')) {
            return [];
        }

        $notices = [];

        foreach ($this->announcements->active() as $row) {
            $level = in_array($row['level'], ['info', 'warning', 'danger'], true)
                ? $row['level']
                : 'info';

            $notices[] = new SystemNotice(
                id: 'announcement-'.$row['id'],
                level: $level,
                body: $row['body'],
                title: $row['title'],
                actionUrl: $row['link_url'],
                actionLabel: $row['link_label'],
                dismissible: false,
            );
        }

        $billing = $this->billingNotice();

        if ($billing !== null) {
            $notices[] = $billing;
        }

        return $notices;
    }

    private function billingNotice(): ?SystemNotice
    {
        $status = config('cloud.billing.status');

        if ($status === 'active' || $status === 'comped') {
            return null;
        }

        $accessUntilRaw = config('cloud.billing.access_until');

        if (! is_string($accessUntilRaw) || $accessUntilRaw === '') {
            return null;
        }

        try {
            $accessUntil = Carbon::parse($accessUntilRaw);
        } catch (\Throwable) {
            return null;
        }

        $now = now();

        if ($now->gte($accessUntil)) {
            return null;
        }

        if ($now->lt($accessUntil->copy()->subDays(self::BILLING_WARNING_DAYS))) {
            return null;
        }

        $daysLeft = (int) $now->diffInDays($accessUntil, false);
        $daysLeft = max(1, $daysLeft);

        return new SystemNotice(
            id: 'billing-expiring-'.$accessUntil->toDateString(),
            level: 'warning',
            body: trans_choice('app.system_notices.billing_expiring_body', $daysLeft, [
                'days' => $daysLeft,
                'date' => $accessUntil->timezone(config('app.timezone'))->format('d/m/Y'),
            ]),
            title: __('app.system_notices.billing_expiring_title'),
            actionUrl: config('cloud.billing_url'),
            actionLabel: __('app.system_notices.billing_expiring_cta'),
            dismissible: true,
        );
    }
}
