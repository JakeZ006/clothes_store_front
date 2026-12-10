{{-- A 4 × 6 inch shipping label, rendered to PDF by App\Services\ShippingLabel. Plain HTML and inline
     CSS: dompdf has no Vite or Tailwind. Helvetica is built into every PDF reader, so no font is embedded. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Label: order {{ $order->id }}</title>
    <style>
        @page { margin: 14pt; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Helvetica, Arial, sans-serif; color: #000; font-size: 9pt; }
        .from { padding-bottom: 6pt; border-bottom: 1.5pt solid #000; }
        .heading { margin: 0 0 2pt; font-size: 7pt; font-weight: bold; letter-spacing: 0.08em; text-transform: uppercase; }
        .to { padding: 10pt 0; border-bottom: 1.5pt solid #000; }
        .to .name { margin: 0 0 3pt; font-size: 15pt; font-weight: bold; }
        .to .line { margin: 0; font-size: 12.5pt; line-height: 1.3; }
        .to .postcode { font-weight: bold; }
        .order { padding-top: 10pt; text-align: center; }
        .order-id { margin: 0; font-size: 34pt; font-weight: bold; line-height: 1; }
        .barcode { display: block; width: 210pt; height: 62pt; margin: 8pt auto 2pt; }
        .barcode-text { margin: 0; font-size: 10pt; letter-spacing: 0.3em; }
        .details { width: 100%; margin-top: 10pt; border-top: 1pt solid #000; border-collapse: collapse; font-size: 8pt; }
        .details td { padding: 3pt 0; }
        .details td + td { text-align: right; }
    </style>
</head>
<body>
    <div class="from">
        <p class="heading">From</p>
        <div>{{ $sender }} · Returns, Factory Unit 1</div>
    </div>

    <div class="to">
        <p class="heading">Deliver to</p>
        <p class="name">{{ $order->customer_name }}</p>
        @foreach ($addressLines as $line)
            <p class="line {{ $line === $order->postcode ? 'postcode' : '' }}">{{ $line }}</p>
        @endforeach
    </div>

    <div class="order">
        <p class="heading">Order</p>
        <p class="order-id">{{ $order->id }}</p>
        <img class="barcode" src="{{ $barcode }}" alt="Barcode of order {{ $order->id }}">
        <p class="barcode-text">{{ $order->id }}</p>
    </div>

    <table class="details">
        <tr>
            <td>Reference</td>
            <td>{{ $order->reference }}</td>
        </tr>
        <tr>
            <td>Packaging</td>
            <td>{{ $order->packaging?->name ?? '—' }} · {{ $garments }} {{ $garments === 1 ? 'garment' : 'garments' }}</td>
        </tr>
        <tr>
            <td>Weight</td>
            <td>{{ $order->packed_weight !== null ? number_format($order->packed_weight).' g' : '—' }}</td>
        </tr>
        <tr>
            <td>Packed</td>
            <td>{{ $order->packed_at?->format('j M Y, H:i') ?? '—' }}</td>
        </tr>
    </table>
</body>
</html>
