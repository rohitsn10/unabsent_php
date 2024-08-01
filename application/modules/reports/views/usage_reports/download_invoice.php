<!DOCTYPE html>
<html>

<head>
    <title><?= $title; ?></title>
    <style>
        @page {
            margin: 50px 25px;
        }

        body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            margin: 0;
            /* Ensure no margin in the body itself */
        }

        .container {
            width: 700px;
            margin: 0 auto;
            border: 1px solid #ccc;
            padding: 20px;
            padding-bottom: 61px;
            margin-top: 24px;
        }

        .header {
            /* display: flex; */
            align-items: center;
            justify-content: space-between;
            position: relative;
        }

        .header img {
            width: 182px;
            height: 167px;
            margin-right: 10px;
        }

        .header h3 {
            margin: 0;
            flex-grow: 1;
        }

        .invoice-title {
            background-color: #4c7cf3;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 28px;
            font-weight: bold;
            text-align: center;
            /* flex-shrink: 0; */
            margin-right: 37px;
            padding: 4px 24px;
            float: right;
        }

        .invoice-details {
            margin: 20px 0;
            color: black;
        }

        .invoice-details p {
            margin: 5px 0;
        }

        .invoice-info {
            justify-content: space-between;
        }

        .invoice-info>.bill-info {
            border-top: 2px solid #083a70;
            border-bottom: 2px solid #083a70;
            padding: 10px;
            width: 100%;
            color: black;
        }

        .table {
            width: 100%;
            margin-top: 20px;
            border-collapse: collapse;
        }

        .table th,
        .table td {
            border: none;
            padding: 10px;
            text-align: left;
            color: black;
        }

        .table th {
            background-color: #f2f2f2;
        }

        .total {
            font-weight: bold;
            margin-top: 20px;
            padding-right: 17px;
        }

        .total-label {
            text-align: left;
            padding-left: 482px;
        }

        .btn-success {
            background-color: #2bcd72;
            color: white;
            padding: 10px 20px;
            border: none;
            margin-top: 60px;
            border-radius: 5px;
            cursor: pointer;
            margin-right: 37px;
            float: right;
        }

        .line {
            border-top: 2px solid #083a70;
            margin: 10px 0;
        }

        .total-section {
            margin-top: 31px;
            margin-left: 533px;
            font-size: 18px;
            color: black;
        }
    </style>
</head>

<body>
    <div class="card">
        <div class="container">
            <div class="header">
                <img src="<?= base_url('assets/upload/setting/unabsentlogo.png'); ?>" alt="logo">
                <div class="invoice-title">
                    <p>Invoice</p>
                </div>
            </div>

            <div class="invoice-details">
                <p><b>Invoice Number:</b> <?= $invoice_data['vTransactionId'] ?></p>
                <p><b>Date:</b> <?= display_date($invoice_data['dtAddedDate']) ?></p>
            </div>

            <div class="invoice-info">
                <table class="bill-info">
                    <tr>
                        <td class="total">Bill from:</td>
                        <td class="total">Bill to:</td>
                    </tr>
                    <tr>
                        <td><?= $this->config->item('TITLE') ?></td>
                        <td><?= $invoice_data['vMainContractorName'] ?></td>
                    </tr>
                </table>
            </div>

            <table class="table">
                <thead>
                    <tr>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Average Users</th>
                        <th>Rate</th>
                        <th>Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>

                        <td><?= display_date($invoice_data['dtStartDate']) ?></td>
                        <td><?= display_date($invoice_data['dtEndDate']) ?></td>
                        <td><?= $invoice_data['fAvgAttendance'] ?></td>
                        <td>₹<?= $invoice_data['iRate'] ?></td>
                        <td class="amount">₹<?= $invoice_data['fAmount'] ?></td>
                    </tr>
                </tbody>
            </table>
            <hr class="line">
            <div class="total-section">
                Total: ₹<?= $invoice_data['fAmount'] ?>
            </div>
            <?php if (!empty($id)) { ?>
                <button id="download-btn" class="btn btn-success">Download PDF</button>
            <?php } ?>
        </div>
    </div>
</body>

</html>

<script>
    document.getElementById('download-btn').addEventListener('click', function() {
        window.location.href = '<?= base_url('reports/usage_reports/force_download') ?>';
        setTimeout(function() {
            parent.reloadData();
            parent.$.fancybox.close();
        }, 1000);
    });
</script>