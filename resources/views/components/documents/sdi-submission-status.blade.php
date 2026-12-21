@props([
    'submission' => null,
    'fallbackLabel',
    'fallbackVariant',
])

@if($submission)
    <div class="space-y-1">
        <x-badge :value="__('app.documents.sdi_submission.badge_uncertain')" variant="warning" />
        <p class="text-xs font-medium text-warning">{{ __('app.documents.sdi_submission.do_not_resubmit_short') }}</p>
    </div>
@else
    <x-badge :value="$fallbackLabel" :variant="$fallbackVariant" />
@endif
