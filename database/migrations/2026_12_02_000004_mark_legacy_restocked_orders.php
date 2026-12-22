<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Kode lama sudah mengembalikan stok untuk pembayaran gagal/kedaluwarsa; cegah pengembalian ganda. */
    public function up(): void
    {
        DB::table('orders')
            ->whereIn('payment_status', ['failed', 'expired', 'cancelled'])
            ->update(['stock_restored' => true]);
    }

    public function down(): void
    {
        //
    }
};
