
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        @page {
            margin: 30px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #333;
        }

        .header {
            border-bottom: 3px solid #059669;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .brand {
            font-size: 23px;
            font-weight: bold;
            color: #047857;
        }

        .subtitle {
            color: #666;
            margin-top: 4px;
        }

        .invoice-title {
            font-size: 22px;
            font-weight: bold;
            text-align: right;
            color: #047857;
        }

        .info-table,
        .items-table,
        .total-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table td {
            width: 50%;
            padding: 8px;
            vertical-align: top;
        }

        .label {
            color: #777;
            font-size: 9px;
            margin-bottom: 5px;
        }

        .items-table {
            margin-top: 22px;
        }

        .items-table th {
            background: #047857;
            color: white;
            padding: 10px 7px;
            text-align: left;
        }

        .items-table td {
            padding: 9px 7px;
            border-bottom: 1px solid #ddd;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .total-table {
            width: 55%;
            margin-left: 45%;
            margin-top: 15px;
        }

        .total-table td {
            padding: 7px;
        }

        .grand-total {
            background: #ecfdf5;
            color: #047857;
            font-weight: bold;
            font-size: 13px;
        }

        .footer {
            margin-top: 40px;
            border-top: 1px solid #ddd;
            padding-top: 12px;
            text-align: center;
            color: #777;
            font-size: 9px;
        }
    </style>
</head>
<body>

    <table class="header" width="100%">
        <tr>
            <td>
                <div class="brand">TOKOKITA</div>
                <div class="subtitle">Platform Marketplace UMKM Indonesia</div>
            </td>
            <td class="invoice-title">
                INVOICE
            </td>
        </tr>
    </table>

    <table class="info-table">
        <tr>
            <td>
                <div class="label">NOMOR INVOICE</div>
                <strong>{{ $order->order_number }}</strong>

                <br><br>

                <div class="label">TANGGAL PESANAN</div>
                {{ $order->created_at?->format('d/m/Y H:i') ?? '-' }}

                <br><br>

                <div class="label">STATUS PESANAN</div>
                {{ strtoupper(str_replace('_', ' ', $order->status)) }}
            </td>

            <td>
                <div class="label">INFORMASI PEMBELI</div>
                <strong>{{ $order->buyer?->name ?? '-' }}</strong>
                <br>{{ $order->buyer?->email ?? '-' }}
                <br>{{ $order->buyer?->phone ?? '-' }}

                <br><br>

                <div class="label">TOKO PENJUAL</div>
                <strong>{{ $order->store?->name ?? '-' }}</strong>
                <br>{{ $order->store?->phone ?? '-' }}
            </td>
        </tr>
    </table>

    <div style="margin-top: 15px;">
        <div class="label">ALAMAT PENGIRIMAN</div>
        @php
            $address = $order->shipping_address_snapshot ?? [];
        @endphp

        <strong>{{ $address['recipient_name'] ?? '-' }}</strong><br>
        {{ $address['address_detail'] ?? '-' }}<br>
        Telepon: {{ $address['phone'] ?? '-' }}
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th width="6%" class="center">No.</th>
                <th width="42%">Produk</th>
                <th width="17%" class="right">Harga</th>
                <th width="10%" class="center">Qty</th>
                <th width="25%" class="right">Subtotal</th>
            </tr>
        </thead>

        <tbody>
            @foreach ($order->items as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>
                        {{ $item->product_name_snapshot }}
                        @if ($item->variant_name_snapshot)
                            <br>
                            <small>Varian: {{ $item->variant_name_snapshot }}</small>
                        @endif
                    </td>
                    <td class="right">
                        Rp {{ number_format((float) $item->price_snapshot, 0, ',', '.') }}
                    </td>
                    <td class="center">{{ $item->quantity }}</td>
                    <td class="right">
                        Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="total-table">
        <tr>
            <td>Subtotal</td>
            <td class="right">
                Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}
            </td>
        </tr>

        <tr>
            <td>Ongkos Kirim</td>
            <td class="right">
                Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}
            </td>
        </tr>

        <tr>
            <td>Diskon</td>
            <td class="right">
                - Rp {{ number_format((float) $order->discount_amount, 0, ',', '.') }}
            </td>
        </tr>

        <tr class="grand-total">
            <td>TOTAL PEMBAYARAN</td>
            <td class="right">
                Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}
            </td>
        </tr>
    </table>

    <div class="footer">
        Invoice ini dibuat secara otomatis melalui sistem TokoKita.
        <br>
        Terima kasih telah berbelanja di TokoKita.
    </div>

</body>
</html>
