<style>
#paymentReceiptPrintArea {
    display: none;
}

@media print {
    @page {
        size: 100mm 220mm;
        margin: 5mm;
    }

    html,
    body.printing-payment-receipt,
    body.payment-page-print {
        background: #ffffff !important;
        margin: 0 !important;
        padding: 0 !important;
        width: 100% !important;
    }

    body.printing-payment-receipt > *:not(#paymentReceiptPrintArea) {
        display: none !important;
    }

    body.printing-payment-receipt #paymentReceiptPrintArea {
        display: block !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
    }

    .receipt-print-sheet,
    .receipt-print-sheet * {
        box-sizing: border-box !important;
    }

    .receipt-print-sheet {
        width: 100%;
        max-width: 90mm;
        margin: 0 auto;
        background: #ffffff;
        color: #1f1d1a;
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        font-size: 9.5pt;
        line-height: 1.38;
        overflow-wrap: break-word;
        word-wrap: break-word;
    }

    .receipt-header {
        text-align: center;
        padding-bottom: 2.5mm;
    }

    .receipt-studio-name {
        font-family: 'Fraunces', Georgia, serif;
        font-size: 13pt;
        font-weight: 600;
        color: #1f1d1a;
        letter-spacing: 0.01em;
    }

    .receipt-studio-sub {
        font-size: 7.5pt;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: #6c6459;
        margin-top: 0.5mm;
    }

    .receipt-title {
        display: inline-block;
        margin-top: 2.5mm;
        padding: 1mm 3mm;
        border: 1px solid #d9d0c1;
        border-radius: 3px;
        background: #fbf8f3;
        font-size: 8pt;
        font-weight: 700;
        letter-spacing: 0.12em;
        color: #1f1d1a;
    }

    .receipt-meta-grid {
        margin-top: 2mm;
        font-size: 8pt;
        color: #4b453c;
        line-height: 1.4;
    }

    .receipt-divider {
        border-top: 1px dashed #cfc5b4;
        margin: 2.5mm 0;
    }

    .receipt-section {
        break-inside: avoid;
    }

    .receipt-section-title {
        font-size: 7.5pt;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: #6c6459;
        margin-bottom: 1.5mm;
    }

    .receipt-kv {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 3mm;
        padding: 0.6mm 0;
        font-size: 8.5pt;
    }

    .receipt-muted {
        color: #6c6459;
        flex-shrink: 0;
    }

    .receipt-val {
        text-align: right;
        color: #1f1d1a;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .receipt-mono {
        font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        font-size: 8pt;
    }

    .receipt-strong {
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .receipt-status {
        font-weight: 600;
    }

    .receipt-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 8.5pt;
        font-variant-numeric: tabular-nums;
    }

    .receipt-table th {
        text-align: left;
        font-size: 7.5pt;
        font-weight: 600;
        color: #6c6459;
        border-bottom: 1px solid #e6dfd3;
        padding: 1mm 0;
    }

    .receipt-table td {
        padding: 1.1mm 0;
        border-bottom: 1px solid #f2ece2;
        vertical-align: top;
    }

    .receipt-table .text-end {
        text-align: right;
        white-space: nowrap;
        padding-left: 2mm;
    }

    .receipt-table .receipt-total-row td {
        border-bottom: 0;
        padding-top: 1.5mm;
        font-size: 9pt;
    }

    .receipt-tx {
        padding: 1.5mm 0;
        border-bottom: 1px solid #f2ece2;
        break-inside: avoid;
    }

    .receipt-tx:last-child {
        border-bottom: 0;
    }

    .receipt-tx-top {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 2mm;
        font-size: 8.5pt;
        font-weight: 500;
    }

    .receipt-tx-bottom {
        display: flex;
        justify-content: space-between;
        align-items: baseline;
        gap: 2mm;
        font-size: 7.5pt;
        color: #6c6459;
        margin-top: 0.4mm;
    }

    .receipt-empty {
        font-size: 8pt;
        color: #6c6459;
        padding: 1.5mm 0;
    }

    .receipt-footer {
        font-size: 7.5pt;
        color: #5f5648;
        line-height: 1.4;
        text-align: center;
        padding-top: 1mm;
    }
}
</style>
