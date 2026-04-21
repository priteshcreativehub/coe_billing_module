<?php
session_start();
require_once __DIR__ . '/config/db.php';

$dompdfAutoload = __DIR__ . '/dompdf/autoload.inc.php';
if (!file_exists($dompdfAutoload)) {
    die('Dompdf library not found. Please check: /dompdf/autoload.inc.php');
}
require_once $dompdfAutoload;

use Dompdf\Dompdf;

if (!isset($_SESSION['user_id'])) {
    die('Access denied.');
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die('Invalid request.');
}

$invoiceId = (int) $_GET['id'];

$stmt = $pdo->prepare("
    SELECT i.*, d.doctor_name, u.full_name AS created_by_name
    FROM invoices i
    LEFT JOIN doctors d ON i.consulting_doctor_id = d.id
    LEFT JOIN users u ON i.created_by = u.id
    WHERE i.id = ?
");
$stmt->execute([$invoiceId]);
$invoice = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$invoice) {
    die('Invoice not found.');
}

$stmt = $pdo->prepare("
    SELECT ii.*, s.service_name
    FROM invoice_items ii
    LEFT JOIN services s ON s.id = ii.service_id
    WHERE ii.invoice_id = ?
    ORDER BY ii.sr_no ASC
");
$stmt->execute([$invoiceId]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

function h($v)
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function fileToDataUri($path)
{
    if (!file_exists($path)) {
        return '';
    }

    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $mime = 'image/jpeg';
    if ($ext === 'png') {
        $mime = 'image/png';
    } elseif ($ext === 'webp') {
        $mime = 'image/webp';
    }

    return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
}

function numberToWordsIndian($amount)
{
    $amount = round((float)$amount, 2);
    $number = (int) floor($amount);
    $decimal = (int) round(($amount - $number) * 100);

    $words = [
        0 => '',
        1 => 'One',
        2 => 'Two',
        3 => 'Three',
        4 => 'Four',
        5 => 'Five',
        6 => 'Six',
        7 => 'Seven',
        8 => 'Eight',
        9 => 'Nine',
        10 => 'Ten',
        11 => 'Eleven',
        12 => 'Twelve',
        13 => 'Thirteen',
        14 => 'Fourteen',
        15 => 'Fifteen',
        16 => 'Sixteen',
        17 => 'Seventeen',
        18 => 'Eighteen',
        19 => 'Nineteen',
        20 => 'Twenty',
        30 => 'Thirty',
        40 => 'Forty',
        50 => 'Fifty',
        60 => 'Sixty',
        70 => 'Seventy',
        80 => 'Eighty',
        90 => 'Ninety'
    ];

    $digits = ['', 'Hundred', 'Thousand', 'Lakh', 'Crore'];

    $resultParts = [];
    $i = 0;

    while ($number > 0) {
        $divider = ($i == 1) ? 10 : 100;
        $chunk = $number % $divider;
        $number = (int)($number / $divider);

        if ($chunk) {
            $text = '';

            if ($chunk < 21) {
                $text = $words[$chunk];
            } else {
                $text = $words[(int)($chunk / 10) * 10] . ' ' . $words[$chunk % 10];
            }

            if ($digits[$i] !== '') {
                $text .= ' ' . $digits[$i];
            }

            array_unshift($resultParts, trim($text));
        }

        $i += ($divider == 10) ? 1 : 1;
    }

    $rupees = trim(implode(' ', $resultParts));
    if ($rupees === '') {
        $rupees = 'Zero';
    }

    if ($decimal > 0) {
        $decimalWords = '';
        if ($decimal < 21) {
            $decimalWords = $words[$decimal];
        } else {
            $decimalWords = trim($words[(int)($decimal / 10) * 10] . ' ' . $words[$decimal % 10]);
        }

        return trim($rupees . ' Rupees and ' . $decimalWords . ' Paise Only');
    }

    return trim($rupees . ' Rupees Only');
}

$amountInWords = numberToWordsIndian((float)$invoice['net_receivable']);

$hcjmriLogo = fileToDataUri(__DIR__ . '/assets/images/hcjmri_logo.jpg');
$sweetlingsLogo = fileToDataUri(__DIR__ . '/assets/images/sweetlings_logo.jpg');

function renderInvoiceCopy($invoice, $items, $amountInWords, $hcjmriLogo, $sweetlingsLogo, $copyTitle)
{
    ob_start();
    ?>
    <div class="copy-wrap">
        <table class="head-table">
            <tr>
                <td class="logo-left">
                    <?php if ($hcjmriLogo): ?>
                        <img src="<?php echo $hcjmriLogo; ?>" class="logo-hcjmri">
                    <?php endif; ?>
                </td>
                <td class="head-center">
                    <div class="inst-title">Hirabai Cowasji Jehangir Medical Research Institute Center Of Excellence- Type 1 Diabetes Clinic</div>
                    <div class="inst-subtitle">Office No-229-240, Second Floor, Sohrab Hall, Sasoon Road, 32, Pune-411001</div>
                    <div class="copy-title"><?php echo h($copyTitle); ?></div>
                </td>
                <td class="logo-right">
                    <?php if ($sweetlingsLogo): ?>
                        <img src="<?php echo $sweetlingsLogo; ?>" class="logo-sweetlings">
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <div class="rule-thick"></div>

        <table class="info-grid">
            <tr>
                <td class="lcol"><strong>Billed To :</strong></td>
                <td class="vcol"></td>
                <td class="rcol"></td>
                <td class="rvcol"></td>
            </tr>
            <tr>
                <td class="lcol section-bold"><strong>Patient Information</strong></td>
                <td class="vcol"></td>
                <td class="rcol"></td>
                <td class="rvcol"></td>
            </tr>
            <tr>
                <td class="lcol"><strong>Name</strong> :</td>
                <td class="vcol"><?php echo h($invoice['patient_name']); ?></td>
                <td class="rcol"><strong>Category</strong> :</td>
                <td class="rvcol"><?php echo h($invoice['category']); ?></td>
            </tr>
            <tr>
                <td class="lcol"><strong>Address</strong> :</td>
                <td class="vcol"><?php echo nl2br(h($invoice['address'])); ?></td>
                <td class="rcol"><strong>Enrollment No</strong> :</td>
                <td class="rvcol"><?php echo h($invoice['enrollment_no']); ?></td>
            </tr>
            <tr>
                <td class="lcol"><strong>Contact No.</strong> :</td>
                <td class="vcol"><?php echo h($invoice['contact_no']); ?></td>
                <td class="rcol"><strong>Invoice No</strong> :</td>
                <td class="rvcol"><?php echo h($invoice['invoice_no']); ?></td>
            </tr>
            <tr>
                <td class="lcol"><strong>State</strong> :</td>
                <td class="vcol"><?php echo h($invoice['state']); ?></td>
                <td class="rcol"><strong>Invoice Date</strong> :</td>
                <td class="rvcol"><?php echo h($invoice['invoice_date']); ?></td>
            </tr>
            <tr>
                <td class="lcol"><strong>Age/Sex</strong> :</td>
                <td class="vcol"><?php echo h(trim(($invoice['age_value'] ?? '') . ' ' . ($invoice['age_unit'] ?? ''))); ?> / <?php echo h($invoice['sex']); ?></td>
                <td class="rcol"><strong>Token No</strong> :</td>
                <td class="rvcol"><?php echo h($invoice['token_no']); ?></td>
            </tr>
            <tr>
                <td class="lcol"><strong>Consulting Doctor</strong> :</td>
                <td class="vcol"><?php echo h($invoice['doctor_name']); ?></td>
                <td class="rcol"></td>
                <td class="rvcol"></td>
            </tr>
        </table>

        <table class="items-table">
            <thead>
                <tr>
                    <th style="width:7%;">Sr.No</th>
                    <th style="width:43%;">Services Name</th>
                    <th style="width:10%;">Units</th>
                    <th style="width:14%;">Gross</th>
                    <th style="width:12%;">Discount</th>
                    <th style="width:14%;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $i => $row): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td class="left-text"><?php echo h($row['service_name']); ?></td>
                        <td><?php echo h($row['units']); ?></td>
                        <td><?php echo h(number_format((float)$row['gross'], 2)); ?></td>
                        <td><?php echo h(number_format((float)$row['discount_percent'], 2)); ?></td>
                        <td><?php echo h(number_format((float)$row['amount'], 2)); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <table class="summary-layout">
            <tr>
                <td class="summary-left">
                    <div class="words-line"><strong>In Words:</strong> <?php echo h($amountInWords); ?></div>
                </td>
                <td class="summary-right" style="vertical-align: top;">
                    <div class="totals-box">
                        <table class="totals-table">
                            <tr>
                                <td><strong>Sub Total</strong></td>
                                <td>:</td>
                                <td><?php echo h(number_format((float)$invoice['sub_total'], 2)); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Total Discount</strong></td>
                                <td>:</td>
                                <td><?php echo h(number_format((float)$invoice['total_discount'], 2)); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Net Receivable</strong></td>
                                <td>:</td>
                                <td><?php echo h(number_format((float)$invoice['net_receivable'], 2)); ?></td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        <div class="rule-thick net-line"></div>

        <table class="footer-main">
            <tr>
                <td class="footer-left">
                    <div><strong>Mode of Payment</strong> : <?php echo h($invoice['payment_mode']); ?></div>

                    <?php if (!empty($invoice['transaction_id'])): ?>
                        <div class="txn-row">
                            <strong>Transaction Id</strong> :
                            <span class="txn-box"><?php echo h($invoice['transaction_id']); ?></span>
                        </div>
                    <?php endif; ?>
                </td>
                <td class="footer-right">
    <div class="sign-block-fixed">
        <div><strong>For HCJMRI Center of Excellence</strong></div>
        <div class="sign-space"></div>
        <div><strong>Authorised Signatory</strong></div>
        <div class="prepared-by">(Prepared By <?php echo h($invoice['created_by_name']); ?>)</div>
    </div>
</td>
            </tr>
        </table>
    </div>
    <?php
    return ob_get_clean();
}

$html = '
<style>
    @page {
        margin: 12px 14px 12px 14px;
    }

    body {
        font-family: "Times New Roman", Times, serif;
        font-size: 10px;
        color: #000;
        line-height: 1.1;
    }

    .copy-wrap {
        width: 100%;
    }

    .head-table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 1px;
    }

    .head-table td {
        vertical-align: middle;
    }

    .logo-left {
        width: 15%;
        text-align: left;
    }

    .logo-right {
        width: 18%;
        text-align: right;
        vertical-align: top;
    }

    .head-center {
        width: 67%;
        text-align: center;
    }

    .logo-hcjmri {
    height: 54px;
    width: auto;
}

.logo-sweetlings {
    height: 48px;
    width: auto;
    margin-top: -8px;
}

    .inst-title {
        font-weight: bold;
        font-size: 11.6px;
        line-height: 1.1;
    }

    .inst-subtitle {
        font-size: 9.5px;
        margin-top: 1px;
    }

    .copy-title {
        font-size: 10px;
        font-weight: bold;
        margin-top: 3px;
    }

    .rule-thick {
        border-top: 1.5px solid #000;
        margin: 3px 0 4px;
    }

    .net-line {
        margin-top: 3px;
        margin-bottom: 5px;
    }

    .info-grid {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 3px;
    }

    .info-grid td {
        padding: 1px 2px;
        vertical-align: top;
    }

    .lcol {
        width: 13%;
        white-space: nowrap;
    }

    .vcol {
        width: 37%;
    }

    .rcol {
        width: 17%;
        white-space: nowrap;
    }

    .rvcol {
        width: 33%;
    }

    .section-bold {
        font-weight: bold;
    }

    .items-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 2px;
    }

.items-table th,
.items-table td {
    border: 1px solid #000;
    padding: 1.6px 4px;
    text-align: center;
    vertical-align: middle;
    font-size: 9.2px;
}

    .items-table .left-text {
        text-align: left;
    }

    .summary-layout {
        width: 100%;
        border-collapse: collapse;
        margin-top: 4px;
    }

    .summary-layout td {
        vertical-align: top;
    }

.summary-left {
    width: 70%;
    padding-right: 6px;
}

.summary-right {
    width: 34%;
    padding-right: 20px;
    text-align: right;
}

    .words-line {
        margin-top: 6px;
    }

.totals-box {
    width: 180px;
    margin-left: auto;
    margin-right: 20px;
}

    .totals-table {
        width: 100%;
        border-collapse: collapse;
    }

    .totals-table td {
        padding: 1px 0;
    }

.totals-table td:nth-child(1) {
    width: 50%;
    text-align: left;
}

.totals-table td:nth-child(2) {
    width: 6%;
    text-align: center;
}

.totals-table td:nth-child(3) {
    width: 36%;
    text-align: right;
}

    .footer-main {
        width: 100%;
        border-collapse: collapse;
        margin-top: 2px;
    }

    .footer-main td {
        vertical-align: top;
    }

    .footer-left {
        width: 60%;
        padding-right: 8px;
    }

.footer-right {
    width: 40%;
    text-align: left;
    padding-left: 0;
    padding-right: 0;
}

.sign-block-fixed {
    width: 255px;
    margin-left: 55px;
    text-align: center;
}

    .txn-row {
        margin-top: 5px;
    }

    .txn-box {
        display: inline-block;
        border: 1px solid #000;
        padding: 2px 8px;
        min-width: 110px;
        text-align: left;
        margin-left: 8px;
    }

    .sign-space {
        height: 10px;
    }

.prepared-by {
    margin-top: 8px;
    font-weight: bold;
    text-align: center;
}

.copy-separator {
    border-top: 1px dashed #666;
    margin: 100px 0 20px;
}
</style>';

$html .= renderInvoiceCopy($invoice, $items, $amountInWords, $hcjmriLogo, $sweetlingsLogo, 'Bill Of Supply');
$html .= '<div class="copy-separator"></div>';
$html .= renderInvoiceCopy($invoice, $items, $amountInWords, $hcjmriLogo, $sweetlingsLogo, 'Office Copy');

$dompdf = new Dompdf([
    'isRemoteEnabled' => true
]);

$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream('invoice_' . $invoiceId . '.pdf', ['Attachment' => false]);
exit;