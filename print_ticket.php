<?php
require_once 'vendor/tecnickcom/tcpdf/tcpdf.php';
require_once 'includes/db.php';
session_start();

// 1. Get transaction ID (via GET or SESSION)
$tran_id = $_GET['tran_id'] ?? ($_SESSION['tran_id'] ?? '');

if (!$tran_id) {
    echo "Unauthorized access. Transaction ID missing.";
    exit();
}

// 2. Fetch ALL bookings linked to this transaction
$sql = "
    SELECT b.seat_no, r.from_city, r.to_city, r.date, r.time, 
           bs.bus_name, u.name, u.email
    FROM bookings b
    JOIN routes r ON b.route_id = r.id
    JOIN buses bs ON r.bus_id = bs.id
    JOIN users u ON b.user_id = u.id
    WHERE b.tran_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $tran_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "❌ No tickets found for this transaction.";
    exit();
}

// 3. Collect all rows (multiple seats possible)
$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
}

// 4. Use first row for passenger + route info
$first = $rows[0];
$name  = $first['name'];
$email = $first['email'];
$bus   = $first['bus_name'];
$from  = $first['from_city'];
$to    = $first['to_city'];
$time  = $first['time'];
$date  = $first['date'];

// Collect all booked seats
$seats = array_column($rows, 'seat_no');

// 5. Generate PDF Ticket
$pdf = new TCPDF();
$pdf->AddPage();
$pdf->SetFont('helvetica', '', 12);

$html = "
<h2 style='text-align:center;'>🚌 Bus Ticket Confirmation</h2>
<hr>
<p><strong>Name:</strong> $name</p>
<p><strong>Email:</strong> $email</p>
<p><strong>Bus:</strong> $bus</p>
<p><strong>From:</strong> $from</p>
<p><strong>To:</strong> $to</p>
<p><strong>Date:</strong> $date</p>
<p><strong>Time:</strong> $time</p>
<h3>🪑 Booked Seats:</h3>
<table border='1' cellpadding='6' width='100%'>
    <thead>
        <tr style='background-color:#f2f2f2;'>
            <th align='center'>Seat No</th>
        </tr>
    </thead>
    <tbody>";
foreach ($seats as $s) {
    $html .= "<tr><td align='center'>$s</td></tr>";
}
$html .= "
    </tbody>
</table>
<br><hr>
<p style='text-align:center;'>Thank you for booking with us!</p>
";

$pdf->writeHTML($html);
$pdf->Output('ticket.pdf', 'I');
