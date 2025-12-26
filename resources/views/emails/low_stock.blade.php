<div style="font-family: sans-serif; padding: 20px;">
    <h2 style="color: #d9534f;">Inventory Alert</h2>
    <p>Administrator, we inform you that a product has reached the critical stock level:</p>
    <hr>
    <p><strong>Product:</strong> {{ $product->name }}</p>
    <p><strong>Current Stock:</strong> <span style="color: red; font-weight: bold;">{{ $product->stock_quantity }}</span></p>
    <hr>
    <p>Please place an order with suppliers soon.</p>
</div>