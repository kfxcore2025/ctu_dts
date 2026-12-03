<?php
require_once __DIR__ . '/db_connect.php';

$code = trim($_GET['code'] ?? $_GET['tracking_code'] ?? '');
$doc = null;
$statusText = 'Not Found';

if ($code !== '') {
  $stmt = $conn->prepare("SELECT tracking_code, document_name, from_office, to_office, assigned_to, reason, description, routing_note, status, due_date, created_at, date_submitted FROM documents WHERE tracking_code = ? LIMIT 1");
  $stmt->bind_param("s", $code);
  $stmt->execute();
  $doc = $stmt->get_result()->fetch_assoc();
  $stmt->close();
  if ($doc) {
    if ($doc['status'] === 'Pending') $statusText = 'Pending - Waiting to be received by ' . htmlspecialchars($doc['to_office']);
    elseif ($doc['status'] === 'In Transit') $statusText = 'In Transit - With ' . htmlspecialchars($doc['to_office']);
    elseif ($doc['status'] === 'Received') $statusText = 'Received by ' . htmlspecialchars($doc['to_office']);
    elseif ($doc['status'] === 'Returned') $statusText = 'Returned';
    else $statusText = htmlspecialchars($doc['status']);
  }
}
$qrUrl = $doc ? CAMPUS_BASE_URL . "/track.php?code=" . urlencode($doc['tracking_code']) : '';
$qrImg = $qrUrl ? "https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=" . urlencode($qrUrl) : '';
$dateShown = $doc ? date('M d, Y, h:i A', strtotime($doc['created_at'] ?? $doc['date_submitted'] ?? 'now')) : '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>CTU DTS | Routing Slip</title>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
  <style>
    * {
      box-sizing: border-box
    }

    body {
      margin: 0;
      font-family: 'Poppins', sans-serif;
      background: #F6F1E8;
      color: #333;
      padding: 14px
    }

    .slip {
      max-width: 620px;
      margin: 0 auto;
      background: #fff;
      border-radius: 18px;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(0, 0, 0, .12);
      padding: 22px
    }

    .slip-head h3 {
      margin: 0;
      font-size: 19px;
      color: #5A1111
    }

    .slip-head p {
      margin: 4px 0 0 0;
      font-size: 12px;
      color: #777
    }

    .slip-top {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 16px;
      border-top: 2px solid #333;
      padding-top: 16px;
      margin-top: 16px
    }

    .slip-brand {
      display: flex;
      gap: 10px
    }

    .slip-brand img {
      width: 44px;
      height: 44px;
      object-fit: contain
    }

    .slip-brand-title {
      font-size: 17px;
      font-weight: 800;
      line-height: 1.2
    }

    .slip-brand-sub {
      font-size: 11.5px;
      color: #8B1E1E;
      font-weight: 600
    }

    .slip-brand-addr {
      font-size: 11px;
      color: #777
    }

    .slip-qr {
      flex-shrink: 0;
      text-align: center;
      background: #fff;
      border: 1px solid #ddd;
      border-radius: 10px;
      padding: 10px 12px;
      min-width: 140px
    }

    .slip-qr-label {
      font-size: 9px;
      color: #888;
      letter-spacing: .5px
    }

    .slip-qr img {
      width: 120px;
      height: 120px;
      display: block;
      margin: 6px auto
    }

    .slip-qr-code {
      font-size: 11px;
      font-weight: 700
    }

    .slip-box {
      background: #FFF8E8;
      border-radius: 12px;
      padding: 16px;
      margin-top: 16px
    }

    .slip-box-label {
      font-size: 12px;
      color: #888
    }

    .slip-box-title {
      font-size: 17px;
      font-weight: 700;
      margin: 2px 0 12px 0
    }

    .slip-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px 20px
    }

    .slip-grid span {
      font-size: 12px;
      color: #888
    }

    .slip-grid b {
      font-size: 13.5px
    }

    .slip-reason {
      margin-top: 12px;
      font-size: 13px
    }

    .slip-reason span {
      font-size: 12px;
      color: #888
    }

    .slip-table-title {
      display: block;
      font-size: 13.5px;
      margin: 18px 0 8px 0
    }

    .slip-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 13px
    }

    .slip-table th {
      background: #FFF8E8;
      text-align: left;
      padding: 9px 10px;
      border: 1px solid #EDE3C8
    }

    .slip-table td {
      padding: 9px 10px;
      border: 1px solid #EDE3C8
    }

    .slip-footer {
      display: flex;
      justify-content: space-between;
      gap: 12px;
      margin-top: 16px;
      padding-top: 12px;
      border-top: 1px solid #eee;
      font-size: 11px;
      color: #999
    }

    .note {
      margin-top: 14px;
      text-align: center;
      font-size: 11.5px;
      color: #999;
      background: #FAF7F0;
      border-radius: 10px;
      padding: 10px
    }

    .err {
      text-align: center;
      padding: 30px 10px
    }

    .err b {
      color: #C0392B;
      font-size: 16px
    }

    .search {
      max-width: 620px;
      margin: 0 auto;
      background: #fff;
      border-radius: 14px;
      padding: 16px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, .08)
    }

    .search input {
      width: 100%;
      padding: 11px;
      border: 1px solid #ddd;
      border-radius: 10px;
      font-family: inherit;
      margin: 8px 0
    }

    .search button {
      width: 100%;
      padding: 11px;
      background: #5A1111;
      color: #fff;
      border: none;
      border-radius: 10px;
      font-weight: 600;
      font-family: inherit
    }

    .btn-print {
      width: 100%;
      padding: 12px;
      background: #5A1111;
      color: #fff;
      border: none;
      border-radius: 10px;
      font-weight: 700;
      font-family: inherit;
      cursor: pointer;
      margin-top: 12px
    }

    @media(max-width:520px) {
      .slip-grid {
        grid-template-columns: 1fr
      }

      .slip-top {
        flex-direction: column
      }

      .slip-qr {
        width: 100%
      }

      .slip-footer {
        flex-direction: column
      }
    }

    @media print {
      body {
        background: #fff;
        padding: 0
      }

      .btn-print,
      .search {
        display: none !important
      }

      .slip {
        box-shadow: none
      }
    }
  </style>
</head>

<body>
  <?php if (!$doc): ?>
    <div class="slip">
      <div class="err"><b>Document Not Found</b>
        <p>Please check the tracking code and try again.</p>
      </div>
    </div>
    <div class="search">
      <form method="GET"><label><b>Track Another Document</b></label><input type="text" name="code" placeholder="e.g. DOC-MIS-0000001" required /><button type="submit">TRACK</button></form>
    </div>
  <?php else: ?>
    <div class="slip">
      <div class="slip-head">
        <h3>Document Routing Slip</h3>
        <p>Cebu Technological University — Daanbantayan Campus</p>
      </div>
      <div class="slip-top">
        <div class="slip-brand"><img src="assets/img/system-logo.jpg" alt="CTU Logo" onerror="this.style.display='none'" />
          <div>
            <div class="slip-brand-title">CTU Daanbantayan</div>
            <div class="slip-brand-sub">Document Tracking System</div>
            <div class="slip-brand-addr">Centralized &amp; Automated Platform</div>
          </div>
        </div>
        <div class="slip-qr">
          <div class="slip-qr-label">SCAN TO TRACK</div><img src="<?php echo htmlspecialchars($qrImg); ?>" alt="QR Code" />
          <div class="slip-qr-code"><?php echo htmlspecialchars($doc['tracking_code']); ?></div>
        </div>
      </div>
      <div class="slip-box">
        <div class="slip-box-label">DOCUMENT</div>
        <div class="slip-box-title"><?php echo htmlspecialchars($doc['document_name']); ?></div>
        <div class="slip-grid">
          <div><span>From Office</span><br /><b><?php echo htmlspecialchars($doc['from_office']); ?></b></div>
          <div><span>To Office</span><br /><b><?php echo htmlspecialchars($doc['to_office']); ?></b></div>
          <div><span>Assigned To</span><br /><b><?php echo htmlspecialchars($doc['assigned_to']); ?></b></div>
          <div><span>Status</span><br /><b><?php echo htmlspecialchars($doc['status']); ?></b></div>
          <div><span>Date Submitted</span><br /><b><?php echo htmlspecialchars($dateShown); ?></b></div>
          <div><span>Due Date</span><br /><b><?php echo $doc['due_date'] ? htmlspecialchars(date('M d, Y', strtotime($doc['due_date']))) : 'Not Set'; ?></b></div>
        </div>
        <div class="slip-reason"><span>Reason:</span> <b><?php echo htmlspecialchars($doc['reason']); ?></b></div>
        <?php if ($doc['description']): ?><div class="slip-reason"><span>Description:</span> <?php echo htmlspecialchars($doc['description']); ?></div><?php endif; ?>
      </div>
      <span class="slip-table-title"><b>Routing History</b></span>
      <table class="slip-table">
        <tr>
          <th>Step</th>
          <th>Office</th>
          <th>Status</th>
          <th>Date</th>
        </tr>
        <tr>
          <td>01</td>
          <td><?php echo htmlspecialchars($doc['from_office']); ?></td>
          <td>SUBMITTED</td>
          <td><?php echo htmlspecialchars($dateShown); ?></td>
        </tr>
        <tr>
          <td>02</td>
          <td><?php echo htmlspecialchars($doc['to_office']); ?></td>
          <td><?php echo strtoupper(htmlspecialchars($doc['status'])); ?></td>
          <td>----------------</td>
        </tr>
        <tr>
          <td>03</td>
          <td>Next Office</td>
          <td>PENDING</td>
          <td>----------------</td>
        </tr>
      </table>
      <div class="slip-footer"><span>CTU Daanbantayan Campus • Centralized &amp; Automated Document Tracking System</span><span>Generated <?php echo date('M d, Y, h:i A'); ?></span></div>
      <p class="note">This is a read-only view. To receive or forward this document, please log in to the CTU Document Tracking System on a computer.<br />Where is the physical paper now? <b><?php echo $statusText; ?></b></p>
      <button class="btn-print" onclick="window.print()">Print Routing Slip</button>
    </div>
  <?php endif; ?>
  <p style="text-align:center;font-size:11px;color:#999;margin-top:12px;">© 2026 Cebu Technological University — Daanbantayan Campus</p>
</body>

</html>