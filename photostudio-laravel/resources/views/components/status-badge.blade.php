@props(['status'])

@php
    use App\Enums\BookingStatus;
    use App\Enums\PaymentStatus;

    $label = 'Unknown';
    $badge = 'secondary';
    $icon = 'circle';

    if ($status instanceof BookingStatus) {
        $label = $status->label();
        $badge = $status->badge();
        $icon = $status->icon();
    } elseif ($status instanceof PaymentStatus) {
        $label = $status->label();
        $badge = $status->badge();
        $icon = match ($status) {
            PaymentStatus::Pending => 'hourglass-split',
            PaymentStatus::Confirmed => 'check-circle',
            PaymentStatus::Rejected => 'x-circle',
            PaymentStatus::Refunded => 'arrow-counterclockwise',
        };
    } else {
        $value = (string) $status;
        $map = [
            'paid' => ['Paid', 'success', 'check-circle'],
            'partial' => ['Partially paid', 'warning', 'circle-half'],
            'unpaid' => ['Unpaid', 'secondary', 'circle'],
            'sent' => ['Sent', 'success', 'check-circle'],
            'failed' => ['Failed', 'danger', 'x-circle'],
            'queued' => ['Queued', 'info', 'clock'],
            'cancelled' => ['Cancelled', 'secondary', 'slash-circle'],
            'active' => ['Active', 'success', 'check-circle'],
            'inactive' => ['Inactive', 'secondary', 'pause-circle'],
            'archived' => ['Archived', 'secondary', 'archive'],
        ];

        [$label, $badge, $icon] = $map[$value] ?? [ucfirst($value), 'secondary', 'circle'];
    }
@endphp

<span {{ $attributes->merge(['class' => 'status-badge text-bg-'.$badge]) }}>
    <i class="bi bi-{{ $icon }}"></i>
    {{ $label }}
</span>
