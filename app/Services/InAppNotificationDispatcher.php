<?php

namespace App\Services;

use App\Enums\SdiStatus;
use App\Models\DocumentEvent;
use App\Models\EiInboundLog;
use App\Models\EiOutboundLog;
use App\Models\SdiOutboundSubmission;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use LogicException;

class InAppNotificationDispatcher
{
    public function __construct(
        private readonly InAppNotificationPublisher $publisher,
        private readonly NotificationRecipientResolver $recipientResolver,
    ) {}

    public function sdiSendAccepted(Model $document, SdiOutboundSubmission $submission, string $message): void
    {
        $number = $document->getAttribute('number') ?: '#'.$document->getKey();

        $this->publish(
            type: 'sdi.send.accepted',
            category: 'sdi',
            severity: 'success',
            title: __('app.notifications.in_app.sdi_send_accepted_title'),
            body: $message !== '' ? $message : __('app.notifications.in_app.sdi_send_accepted_body', ['number' => $number]),
            sourceType: 'sdi_outbound_submission',
            sourceId: (string) $submission->id,
            dedupeKey: "sdi-send-accepted:{$submission->id}",
            document: $document,
        );
    }

    public function sdiSendFailed(Model $document, SdiOutboundSubmission $submission, string $message, bool $uncertain = false): void
    {
        $number = $document->getAttribute('number') ?: '#'.$document->getKey();

        $this->publish(
            type: $uncertain ? 'sdi.send.unknown' : 'sdi.send.failed',
            category: 'sdi',
            severity: $uncertain ? 'warning' : 'error',
            title: $uncertain
                ? __('app.notifications.in_app.sdi_send_uncertain_title')
                : __('app.notifications.in_app.sdi_send_failed_title'),
            body: $message !== '' ? $message : __('app.notifications.in_app.sdi_send_failed_body', ['number' => $number]),
            sourceType: 'sdi_outbound_submission',
            sourceId: (string) $submission->id,
            dedupeKey: 'sdi-send-'.($uncertain ? 'unknown' : 'failed').":{$submission->id}",
            document: $document,
        );
    }

    public function sdiOutcomeReceived(Model $document, EiOutboundLog $outboundLog, SdiStatus $status, string $message): void
    {
        [$severity, $title] = match ($status) {
            SdiStatus::Delivered, SdiStatus::Accepted => ['success', __('app.notifications.in_app.sdi_outcome_delivered_title')],
            SdiStatus::NotDelivered, SdiStatus::Expired => ['warning', __('app.notifications.in_app.sdi_outcome_not_delivered_title')],
            SdiStatus::Rejected, SdiStatus::Refused => ['error', __('app.notifications.in_app.sdi_outcome_rejected_title')],
            default => ['info', __('app.notifications.in_app.sdi_outcome_default_title')],
        };

        $this->publish(
            type: 'sdi.outcome.received',
            category: 'sdi',
            severity: $severity,
            title: $title,
            body: $message,
            sourceType: 'ei_outbound_log',
            sourceId: (string) $outboundLog->id,
            dedupeKey: "sdi-outcome:{$document->getKey()}:{$outboundLog->event_type}:{$status->value}",
            document: $document,
        );
    }

    public function purchaseInvoiceReceived(Model $document, EiInboundLog $inboundLog): void
    {
        $number = $document->getAttribute('number') ?: '#'.$document->getKey();

        $this->publish(
            type: 'sdi.purchase_invoice.received',
            category: 'sdi',
            severity: 'info',
            title: __('app.notifications.in_app.purchase_invoice_received_title'),
            body: __('app.notifications.in_app.purchase_invoice_received_body', ['number' => $number]),
            sourceType: 'ei_inbound_log',
            sourceId: (string) $inboundLog->id,
            dedupeKey: "purchase-invoice-received:{$inboundLog->id}",
            document: $document,
        );
    }

    public function documentEmailSent(Model $document, DocumentEvent $event): void
    {
        $number = $document->getAttribute('number') ?: '#'.$document->getKey();

        $this->publish(
            type: 'email.document.sent',
            category: 'email',
            severity: 'success',
            title: __('app.notifications.in_app.email_document_sent_title'),
            body: __('app.notifications.in_app.email_document_sent_body', [
                'number' => $number,
                'email' => $event->recipient_email,
            ]),
            sourceType: 'document_event',
            sourceId: (string) $event->id,
            dedupeKey: "email-sent:{$event->id}",
            document: $document,
        );
    }

    private function publish(
        string $type,
        string $category,
        string $severity,
        string $title,
        string $body,
        string $sourceType,
        string $sourceId,
        string $dedupeKey,
        Model $document,
    ): void {
        try {
            $this->publisher->publish(new InAppNotificationMessage(
                recipientId: $this->recipientResolver->resolve()->id,
                type: $type,
                category: $category,
                severity: $severity,
                title: $title,
                body: $body,
                sourceType: $sourceType,
                sourceId: $sourceId,
                dedupeKey: $dedupeKey,
                occurredAt: now(),
                resourceType: 'fiscal_document',
                resourceId: $document->getKey(),
                action: 'open_document',
            ));
        } catch (LogicException $exception) {
            Log::warning('In-app notification skipped because no recipient is available.', [
                'type' => $type,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
            ]);
        }
    }
}
