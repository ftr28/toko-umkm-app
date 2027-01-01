<?php

namespace App\Exports;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class RekapPenjualanExport implements FromQuery, WithHeadings, WithMapping
{
    protected $storeId;

    protected $dateFrom;

    protected $dateTo;

    public function __construct($storeId, $dateFrom = null, $dateTo = null)
    {
        $this->storeId = $storeId;
        $this->dateFrom = $dateFrom;
        $this->dateTo = $dateTo;
    }

    public function query()
    {
        return Order::query()
            ->selectRaw('
                DATE(created_at) as tanggal,
                COUNT(*) as jumlah_pesanan,
                SUM(total_amount) as total_pendapatan,
                AVG(total_amount) as rata_rata_pesanan
            ')
            ->where('store_id', $this->storeId)
            ->where('status', 'completed')
            ->when($this->dateFrom, fn ($query) => $query->whereDate('created_at', '>=', $this->dateFrom)
            )
            ->when($this->dateTo, fn ($query) => $query->whereDate('created_at', '<=', $this->dateTo)
            )
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('tanggal');
    }

    public function headings(): array
    {
        return [
            'Tanggal',
            'Jumlah Pesanan',
            'Total Pendapatan',
            'Rata-rata Nilai Pesanan',
        ];
    }

    public function map($row): array
    {
        return [
            $row->tanggal,
            $row->jumlah_pesanan,
            $row->total_pendapatan,
            $row->rata_rata_pesanan,
        ];
    }
}
