@include('emails.partials.details', ['rows' => [
    'Order number' => '#' . $order->order_id,
    'Order date' => \Carbon\Carbon::parse($order->order_date)->format('d M Y, h:i A'),
    'Deliver to' => $order->customer_name,
    'Phone' => $order->phone,
    'Address' => trim($order->address . ($order->city ? ', ' . $order->city : '')),
    'Payment' => $order->payment_method,
]])
