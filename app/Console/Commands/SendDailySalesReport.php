<?php

namespace App\Console\Commands;

use App\Mail\DailySalesReport;
use App\Models\OrderItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SendDailySalesReport extends Command
{
    protected $signature = 'sales:report-daily';

    protected $description = 'Send the daily sales report to the administrator';

    public function handle()
    {
        $this->info('Generating sales report...');
        $sales = OrderItem::join('products', 'order_items.product_id', '=', 'products.id')
            ->whereDate('order_items.created_at', today())
            ->select(
                'products.name as product_name',
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.price * order_items.quantity) as total_price')
            )
            ->groupBy('products.id', 'products.name')
            ->get();

        $totalRevenue = $sales->sum('total_price');
        Mail::to('admin@test.com')->send(new DailySalesReport($sales, $totalRevenue));
        $this->info('Report sent successfully.');
    }
}
