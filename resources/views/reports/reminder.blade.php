<!DOCTYPE html>
<html>
<head>
  <title>Rent Reminder</title>
</head>
<body>
  <h1>Hello {{ $tenant->name }},</h1>

  <p>This is a gentle reminder that your rent payment is due.</p>

  <ul>
    <li><strong>Amount Due:</strong> ₹{{ number_format($collection->rent_amount, 2) }}</li>
    <li><strong>Due Date:</strong> {{ \Carbon\Carbon::parse($collection->due_date)->format('d M Y') }}</li>
  </ul>

  <p>Please make the payment at your earliest convenience.</p>

  <p>Thank you,<br>RentManager</p>
</body>
</html>
