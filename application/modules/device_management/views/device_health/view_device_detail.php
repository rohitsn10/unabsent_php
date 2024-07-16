<div class="row">
    <div class="col-lg-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <table class="table table-bordered">
                    <tbody>
                        <tr>
                            <th>Device Code</th>
                            <td><?= $data['vDeviceCode'] ?></td>
                        </tr>
                        <tr>
                            <th>Device Serial</th>
                            <td><?= $data['vDeviceSerial'] ?></td>
                        </tr>
                        <tr>
                            <th>IP Address</th>
                            <td><?= $data['vIpAddress'] ?></td>
                        </tr>
                        <tr>
                            <th>Server Ip</th>
                            <td><?= $data['vClientIp'] ?></td>
                        </tr>
                        <tr>
                            <th>SIM Number</th>
                            <td><?= $data['vSimNumber'] ?></td>
                        </tr>
                        <tr>
                            <th>Phone Number</th>
                            <td><?= $data['vPhoneNumber'] ?></td>
                        </tr>
                        <!-- <tr>
                            <th>Battery Percentage (%)</th>
                            <td><?= display_percentage($data['vBatteryPercentage']) ?></td>
                        </tr> -->
                        <tr>
                            <th>Main Contractor</th>
                            <td><?= $data['main_contractor'] ?></td>
                        </tr>
                        <!-- <tr>
                            <th>Sub Contractor</th>
                            <td><?= $data['sub_contractor'] ?></td>
                        </tr> -->
                        <tr>
                            <th>Assigned User</th>
                            <td><?= !empty($data['assigned_user']) ? $data['assigned_user'] . " (<b>" . $data['vRoleName'] . "<b>)" : "" ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>