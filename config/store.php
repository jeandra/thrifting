<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ongkos kirim
    |--------------------------------------------------------------------------
    |
    | Tarif tetap per pesanan untuk seluruh Indonesia. Kalau tarif berubah,
    | halaman kebijakan pengiriman di config/policies.php harus ikut diubah.
    |
    */

    'shipping_cost' => (int) env('SHIPPING_FLAT_COST', 25000),

];
