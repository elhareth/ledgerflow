<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ in_array(app()->getLocale(), ['ar']) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: sans-serif; margin: 40px; color: #333; }
        .invoice-box { max-width: 800px; margin: auto; padding: 30px; border: 1px solid #eee; box-shadow: 0 0 10px rgba(0, 0, 0, .15); }
        .invoice-box table { width: 100%; line-height: inherit; text-align: left; }
        .invoice-box table td { padding: 5px; vertical-align: top; }
        .invoice-box table tr.top table td { padding-bottom: 20px; }
        .invoice-box table tr.heading td { background: #eee; border-bottom: 1px solid #ddd; font-weight: bold; }
        .invoice-box table tr.item td { border-bottom: 1px solid #eee; }
        .invoice-box table tr.total td:nth-child(2) { border-top: 2px solid #eee; font-weight: bold; }
        @media print { .invoice-box { box-shadow: none; border: none; } }
    </style>
</head>
<body onload="window.print()">
    <div class="invoice-box">
        <table>
            <tr class="top">
                <td colspan="4">
                    <table>
                        <tr>
                            <td>
                                <h2>{{ __('Sales Invoice') }}</h2>
                                {{ __('Invoice') }} #: {{ $invoice->invoice_number }}<br>
                                {{ __('Created') }}: {{ $invoice->date->format('Y-m-d') }}<br>
                            </td>
                            <td style="text-align: {{ in_array(app()->getLocale(), ['ar']) ? 'left' : 'right' }}">
                                <strong>{{ __('Customer') }}:</strong><br>
                                {{ $invoice->customer_id ? $invoice->customer->name : $invoice->cash_customer_name }}
                            </td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr class="heading">
                <td>{{ __('Item') }}</td>
                <td>{{ __('Price') }}</td>
                <td>{{ __('Quantity') }}</td>
                <td style="text-align: {{ in_array(app()->getLocale(), ['ar']) ? 'left' : 'right' }}">{{ __('Total') }}</td>
            </tr>
            @foreach($invoice->items as $item)
            <tr class="item">
                <td>{{ $item->product->name }}</td>
                <td>{{ number_format($item->unit_price_snapshot, 2) }}</td>
                <td>{{ $item->quantity }}</td>
                <td style="text-align: {{ in_array(app()->getLocale(), ['ar']) ? 'left' : 'right' }}">{{ number_format($item->line_total, 2) }}</td>
            </tr>
            @endforeach
            <tr class="total">
                <td colspan="2"></td>
                <td>{{ __('Subtotal') }}:</td>
                <td style="text-align: {{ in_array(app()->getLocale(), ['ar']) ? 'left' : 'right' }}">{{ number_format($invoice->subtotal, 2) }}</td>
            </tr>
            <tr class="total">
                <td colspan="2"></td>
                <td>{{ __('Tax') }}:</td>
                <td style="text-align: {{ in_array(app()->getLocale(), ['ar']) ? 'left' : 'right' }}">{{ number_format($invoice->tax, 2) }}</td>
            </tr>
            <tr class="total">
                <td colspan="2"></td>
                <td>{{ __('Total') }}:</td>
                <td style="text-align: {{ in_array(app()->getLocale(), ['ar']) ? 'left' : 'right' }}">{{ number_format($invoice->total, 2) }}</td>
            </tr>
        </table>
    </div>
</body>
</html>
