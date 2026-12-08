<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
    @page { margin: 8pt; size: 288pt 432pt; }
    * { box-sizing: border-box; font-family: "DejaVu Sans", sans-serif; color: #111; }
    body { margin: 0; padding: 0; font-size: 8.5pt; line-height: 1.3; }
    .box { border: 1.2pt solid #000; width: 100%; }
    .row { border-bottom: 1pt solid #000; padding: 5pt 6pt; }
    .row:last-child { border-bottom: none; }
    .header-tbl { width: 100%; border-collapse: collapse; }
    .header-tbl td { vertical-align: middle; }
    .brand { font-size: 13pt; font-weight: bold; letter-spacing: 0.5pt; }
    .badge { display: inline-block; border: 1pt solid #000; padding: 2pt 5pt; font-size: 8pt; font-weight: bold; }
    .barcode-wrap { text-align: center; padding: 5pt 6pt; }
    .barcode-img { width: 92%; height: 40pt; display: block; margin: 0 auto 2pt auto; }
    .awb-num { font-size: 10pt; font-weight: bold; letter-spacing: 1.5pt; }
    .sec-title { font-size: 7pt; text-transform: uppercase; color: #444; font-weight: bold; margin-bottom: 2pt; }
    .big-pin { font-size: 12pt; font-weight: bold; }
    .items-tbl { width: 100%; border-collapse: collapse; font-size: 7.5pt; margin-top: 2pt; }
    .items-tbl th, .items-tbl td { border-bottom: 0.5pt solid #ccc; padding: 2pt 0; text-align: left; }
    .items-tbl th:last-child, .items-tbl td:last-child { text-align: right; }
    .meta { font-size: 7.5pt; color: #333; }
</style>
</head>
<body>
@php
    $consigneeName = $pkg['name'] ?? ($pkg['consignee']['name'] ?? ($order?->shipping_name ?? 'Customer'));
    $consigneeAdd = $pkg['address'] ?? ($pkg['consignee']['address'] ?? ($order?->shipping_address_line1 ?? ''));
    $consigneeCity = $pkg['destination'] ?? ($pkg['consignee']['city'] ?? ($order?->shipping_city ?? ''));
    $consigneeState = $pkg['consignee']['state'] ?? ($order?->shipping_state ?? '');
    $consigneePin = $pkg['pin'] ?? ($pkg['consignee']['pincode'] ?? ($order?->shipping_pincode ?? ''));
    $consigneePhone = $pkg['contact'] ?? ($pkg['consignee']['phone'] ?? ($order?->shipping_mobile ?? ''));
    $orderNo = $pkg['oid'] ?? ($pkg['order_id'] ?? ($order?->order_number ?? ''));
    $pt = strtoupper((string) ($pkg['pt'] ?? ($pkg['payment_mode'] ?? ($order?->payment_method === 'cod' ? 'COD' : 'Prepaid'))));
    $codAmt = $pkg['cod'] ?? ($pkg['cod_amount'] ?? ($order?->payment_method === 'cod' ? $order?->grand_total : 0));
    $sortCode = $pkg['sort_code'] ?? ($pkg['st_code'] ?? '');
    $sellerName = $pkg['cl'] ?? ($pkg['shipper']['name'] ?? setting('store_name', 'VANRITI'));
    $returnAdd = $pkg['radd'] ?? ($pkg['shipper']['address'] ?? setting('delhivery_warehouse_address', setting('store_address', '')));
    $returnPin = $pkg['rpin'] ?? ($pkg['shipper']['pincode'] ?? setting('delhivery_warehouse_pincode', ''));
    $weight = $pkg['weight'] ?? ($order?->shipments?->first()?->weight ?? '');
    $delhiveryBarcode = ! empty($pkg['barcode']) && str_starts_with((string) $pkg['barcode'], 'data:image') ? $pkg['barcode'] : $barcodeBars;
@endphp

<div class="box">
    <div class="row">
        <table class="header-tbl">
            <tr>
                <td><span class="brand">DELHIVERY</span></td>
                <td style="text-align:right;">
                    <span class="badge">{{ $pt === 'COD' ? 'COD: ₹' . number_format((float) $codAmt, 0) : 'PREPAID' }}</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="row barcode-wrap">
        <img src="{{ $delhiveryBarcode }}" class="barcode-img" alt="AWB Barcode">
        <div class="awb-num">{{ $awb }}</div>
        @if ($sortCode)
            <div class="meta" style="margin-top:2pt;">Sort Code: <strong>{{ $sortCode }}</strong> &nbsp;|&nbsp; Order: <strong>{{ $orderNo }}</strong></div>
        @else
            <div class="meta" style="margin-top:2pt;">Order Ref: <strong>{{ $orderNo }}</strong></div>
        @endif
    </div>

    <div class="row">
        <div class="sec-title">Deliver To</div>
        <div style="font-weight:bold; font-size:9.5pt;">{{ $consigneeName }}</div>
        <div>{{ $consigneeAdd }}</div>
        <div>{{ $consigneeCity }}{{ $consigneeState ? ', ' . $consigneeState : '' }} - <span class="big-pin">{{ $consigneePin }}</span></div>
        <div class="meta">Phone: {{ $consigneePhone }}</div>
    </div>

    <div class="row">
        <table class="header-tbl meta">
            <tr>
                <td><strong>Weight:</strong> {{ $weight ? $weight . 'g' : '—' }}</td>
                <td style="text-align:right;"><strong>Date:</strong> {{ now()->format('d M Y') }}</td>
            </tr>
        </table>
        @if ($order && $order->items->isNotEmpty())
            <table class="items-tbl">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Qty</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items->take(4) as $item)
                        <tr>
                            <td>{{ \Illuminate\Support\Str::limit($item->product_name, 42) }}</td>
                            <td>{{ $item->quantity }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @elseif (! empty($pkg['prd']))
            <div class="meta" style="margin-top:3pt;"><strong>Item:</strong> {{ \Illuminate\Support\Str::limit($pkg['prd'], 80) }}</div>
        @endif
    </div>

    <div class="row meta">
        <div class="sec-title">Shipped By / Return Address</div>
        <div><strong>{{ $sellerName }}</strong></div>
        @if ($returnAdd)
            <div>{{ \Illuminate\Support\Str::limit($returnAdd, 110) }}</div>
        @endif
        @if ($returnPin)
            <div>PIN: {{ $returnPin }}</div>
        @endif
    </div>
</div>
</body>
</html>
