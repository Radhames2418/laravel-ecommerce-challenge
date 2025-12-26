<!DOCTYPE html>
<html>
<head>
    <style>
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        th { background-color: #f4f4f4; }
        .total { font-size: 18px; font-weight: bold; margin-top: 20px; text-align: right; }
    </style>
</head>
<body>
    <h2>Daily Sales Summary ({{ now()->format('d/m/Y') }})</h2>

    @if($sales->isEmpty())
        <p>No sales were recorded today.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Units Sold</th>
                    <th>Revenue Generated</th>
                </tr>
            </thead>
            <tbody>
                @foreach($sales as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->total_qty }}</td>
                    <td>${{ number_format($item->total_price, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="total">
            Total Revenue: ${{ number_format($totalRevenue, 2) }}
        </div>
    @endif
</body>
</html>