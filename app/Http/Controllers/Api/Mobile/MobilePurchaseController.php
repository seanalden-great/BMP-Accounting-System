<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Api\Web\PurchaseController as WebPurchaseController;

class MobilePurchaseController extends WebPurchaseController
{
    // Mewarisi seluruh logika bisnis dari Api\Web\PurchaseController:
    // PO/RFQ, Convert, Approve/Reject, Receive (HPP Moving Average & Stok Gudang),
    // Bill (DP/Cicilan/Pelunasan Multi-Bank), Retur Pembelian (Debit Note), & Aging Hutang.
}
