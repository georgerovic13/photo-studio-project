<?php

namespace App\Mail;

class QuotationSent extends BookingMailable
{
    public function subjectLine(): string
    {
        return 'Your custom quotation is ready · '.$this->booking->booking_reference;
    }

    public function headline(): string
    {
        return 'A custom quotation is ready for you';
    }

    public function intro(): string
    {
        return 'We reviewed your special request and prepared a custom quotation. Accept it from your booking page to return the request to the approval queue, or decline if it does not work for you.';
    }

    protected function details(): array
    {
        return array_merge(parent::details(), [
            'Custom quote' => peso($this->booking->custom_quote_amount),
            'Discount' => peso($this->booking->discount_amount),
            'Downpayment due' => peso($this->booking->downpayment_required),
        ]);
    }
}
