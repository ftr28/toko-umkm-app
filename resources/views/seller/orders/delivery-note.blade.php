
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Surat Jalan {{ $order->order_number }}</title>
    <style>
        @page {
            margin: 35px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #222;
        }

        .header {
            border-bottom: 2px solid #059669;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }

        .brand {
            font-size: 22px;
            font-weight: bold;
            color: #047857;
        }

        .subtitle {
            color: #666;
            font-size: 10px;
        }

        h2 {
            text-align: center;
            font-size: 17px;
            margin: 20px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .info td {
            padding: 5px;
            vertical-align: top;
        }

        .items th,
        .items td {
            border: 1px solid #999;
            padding: 8px;
        }

        .items th {
            background: #e8f5ef;
            text-align: center;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .signature {
            margin-top: 55px;
        }

        .signature td {
            width: 50%;
            text-align: center;
            padding-top: 10px;
        }

        .note {
            margin-top: 25px;
            font-size: 9px;
            color: #666;
            text-align: center;
        }
    </style>
</head>
<body>

    <div class="header">
        <div class="brand">TOKOKITA</div>
        <div class="subtitle">Platform Marketplace UMKM Indonesia</div>
    </div>

    <h2>SURAT JALAN</h2>

    <table class="info">
        <tr>
            <td width="50%">
                <strong>INFORMASI PENGIRIM</strong><br>
                {{ $order->store?->name ?? '-' }}<br>
                {{ $order->store?->address ?? '-' }}
            </td>
            <td width="50%">
                <strong>INFORMASI PENERIMA</strong><br>
                {{ $order->shipping_address_snapshot['recipient_name'] ?? $order->buyer?->name ?? '-' }}<br>
                {{ $order->shipping_address_snapshot['address_detail'] ?? '-' }}<br>
                Telepon: {{ $order->shipping_address_snapshot['phone'] ?? $order->buyer?->phone ?? '-' }}
            </td>
        </tr>
    </table>

    <br>

    <table class="info">
        <tr>
            <td width="50%">
                <strong>Nomor Pesanan:</strong>
                {{ $order->order_number }}
            </td>
            <td width="50%">
                <strong>Tanggal:</strong>
                {{ $order->created_at?->format('d/m/Y') ?? '-' }}
            </td>
        </tr>
        <tr>
            <td>
                <strong>Kurir:</strong>
                {{ $order->courier_name ?? '-' }} - {{ $order->courier_service ?? '-' }}
            </td>
            <td>
                <strong>Nomor Resi:</strong>
                {{ $order->tracking_number ?? '-' }}
            </td>
        </tr>
    </table>

    <br>

    <table class="items">
        <thead>
            <tr>
                <th width="8%">No.</th>
                <th>Nama Produk</th>
                <th width="22%">Varian</th>
                <th width="15%">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $index => $item)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $item->product_name_snapshot }}</td>
                    <td>{{ $item->variant_name_snapshot ?? '-' }}</td>
                    <td class="center">{{ $item->quantity }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="signature">
        <tr>
            <td>
                Pengirim,
                <br><br><br><br>
                (................................)
            </td>
            <td>
                Penerima,
                <br><br><br><br>
                (................................)
            </td>
        </tr>
    </table>

    <div class="note">
        Dokumen ini dibuat secara otomatis melalui sistem TokoKita.
    </div>

</body>
</html>
