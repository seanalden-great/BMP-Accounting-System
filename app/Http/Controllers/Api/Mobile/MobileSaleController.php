<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Api\Web\SaleController as WebSaleController;

class MobileSaleController extends WebSaleController
{
    // Mewarisi seluruh endpoint & logika bisnis (SO/QT, Approve/Reject,
    // Invoice/DP/Cicilan, Surat Jalan Multi-Invoice & Parsial, Retur SJ, Aging Piutang)
    // dari Api\Web\SaleController secara identik.
}
