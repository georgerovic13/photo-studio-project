<?php

namespace App\Services;

use App\Enums\BookingType;
use App\Models\Package;
use App\Models\Service;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class PricingService
{
    /**
     * Build a server-side quote for a booking selection.
     *
     * @param  array<int|string, int|string|array{service_id:int, quantity:int}>  $selections
     * @return array{subtotal:string, custom_quote_amount:string, discount_amount:string, total_amount:string, duration_minutes:int, line_items:array<int,array<string,mixed>>, package:?Package}
     */
    public function quote(
        BookingType $type,
        ?Package $package = null,
        array $selections = [],
        float|int|string $customQuote = 0,
        float|int|string $discount = 0,
    ): array {
        $package = $this->resolvePackage($type, $package);
        $lines = [];

        if ($type === BookingType::AsIs) {
            if (! empty($selections)) {
                throw ValidationException::withMessages([
                    'services' => 'Book as Is does not accept add-on services. Choose Customize Package instead.',
                ]);
            }
        }

        $chargedSelections = $this->normaliseSelections($type, $selections);

        $baseCents = $package ? money_to_cents($package->price) : 0;
        $addOnCents = 0;
        $duration = $package?->duration_minutes ?? 0;

        if ($package) {
            $package->loadMissing('services');

            foreach ($package->services as $service) {
                $quantity = max(1, (int) $service->pivot->included_quantity);
                $lines[] = [
                    'service_id' => $service->id,
                    'service_name' => $service->name,
                    'unit_price' => '0.00',
                    'quantity' => $quantity,
                    'duration_minutes' => $service->duration_minutes,
                    'line_total' => '0.00',
                    'is_package_inclusion' => true,
                ];
            }
        }

        foreach ($chargedSelections as $selection) {
            $service = $selection['service'];
            $quantity = $selection['quantity'];
            $lineCents = money_to_cents($service->price) * $quantity;
            $addOnCents += $lineCents;
            $duration += $service->duration_minutes * $quantity;

            $lines[] = [
                'service_id' => $service->id,
                'service_name' => $service->name,
                'unit_price' => cents_to_money(money_to_cents($service->price)),
                'quantity' => $quantity,
                'duration_minutes' => $service->duration_minutes,
                'line_total' => cents_to_money($lineCents),
                'is_package_inclusion' => false,
            ];
        }

        if ($type === BookingType::BuildYourOwn) {
            $duration = max(60, $duration);
        }

        $subtotalCents = $baseCents + $addOnCents;
        $quoteCents = money_to_cents($customQuote);
        $discountCents = money_to_cents($discount);

        if ($quoteCents < 0) {
            throw ValidationException::withMessages(['custom_quote_amount' => 'The custom quote cannot be negative.']);
        }

        if ($discountCents < 0 || $discountCents > $subtotalCents + $quoteCents) {
            throw ValidationException::withMessages(['discount_amount' => 'The discount must be between zero and the booking total.']);
        }

        $totalCents = $subtotalCents + $quoteCents - $discountCents;

        return [
            'subtotal' => cents_to_money($subtotalCents),
            'custom_quote_amount' => cents_to_money($quoteCents),
            'discount_amount' => cents_to_money($discountCents),
            'total_amount' => cents_to_money($totalCents),
            'duration_minutes' => $duration,
            'line_items' => $lines,
            'package' => $package,
        ];
    }

    public function downpayment(string|int|float $total, ?int $percent = null): string
    {
        $percent ??= (int) \App\Models\StudioSetting::get('downpayment_percent', 30);
        $percent = max(0, min(100, $percent));

        $totalCents = money_to_cents($total);
        $cents = intdiv($totalCents * $percent + 99, 100);

        return cents_to_money($cents);
    }

    public function recalculateExisting(\App\Models\Booking $booking): array
    {
        return $this->quote(
            type: $booking->booking_type,
            package: $booking->package,
            selections: [],
            customQuote: $booking->custom_quote_amount,
            discount: $booking->discount_amount,
        );
    }

    private function resolvePackage(BookingType $type, ?Package $package): ?Package
    {
        if ($type === BookingType::BuildYourOwn) {
            return null;
        }

        if (! $package) {
            throw ValidationException::withMessages([
                'package_id' => 'Please choose a package for this booking type.',
            ]);
        }

        if (! $package->is_active || $package->is_archived || $package->trashed()) {
            throw ValidationException::withMessages([
                'package_id' => 'That package is no longer available. Please choose another.',
            ]);
        }

        return $package;
    }

    /**
     * @return array<int, array{service:Service, quantity:int}>
     */
    private function normaliseSelections(BookingType $type, array $selections): array
    {
        if ($type === BookingType::AsIs) {
            return [];
        }

        $normalised = [];

        foreach ($selections as $key => $selection) {
            if (is_array($selection)) {
                $serviceId = (int) ($selection['service_id'] ?? 0);
                $quantity = (int) ($selection['quantity'] ?? 0);
            } else {
                $serviceId = (int) $key;
                $quantity = (int) $selection;
            }

            if ($serviceId <= 0 || $quantity <= 0) {
                continue;
            }

            $normalised[$serviceId] = ($normalised[$serviceId] ?? 0) + $quantity;
        }

        if ($type === BookingType::Custom && $normalised === []) {
            return [];
        }

        if ($type === BookingType::BuildYourOwn && $normalised === []) {
            throw ValidationException::withMessages([
                'services' => 'Choose at least one service to build your own session.',
            ]);
        }

        $services = Service::query()
            ->active()
            ->whereIn('id', array_keys($normalised))
            ->get()
            ->keyBy('id');

        $result = [];

        foreach ($normalised as $serviceId => $quantity) {
            /** @var Service|null $service */
            $service = $services->get($serviceId);

            if (! $service) {
                throw ValidationException::withMessages([
                    'services' => 'One or more selected services are no longer available.',
                ]);
            }

            if ($quantity > $service->max_quantity) {
                throw ValidationException::withMessages([
                    'services' => $service->name.' allows a maximum of '.$service->max_quantity.' per booking.',
                ]);
            }

            $result[] = [
                'service' => $service,
                'quantity' => $quantity,
            ];
        }

        return $result;
    }

    /**
     * @return Collection<int, Service>
     */
    public function activeServices(): Collection
    {
        return Service::query()->active()->orderBy('category')->orderBy('name')->get();
    }
}
