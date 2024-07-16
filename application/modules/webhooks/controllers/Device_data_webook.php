<?php

use function PHPSTORM_META\type;

defined('BASEPATH') or exit('No direct script access allowed');

class Device_data_webook extends MX_Controller
{
    private $module = ''; // Module identifier

    public function __construct()
    {
        parent::__construct();
        $this->load->model('device_data_webook_model');
        $this->module = 'webhooks';
    }

    /* This function is responsible for handling incoming requests, parsing the byte stream,
    and storing the data in the device request log table. It also manipulates the data
    and stores it in related tables if required. */
    public function index()
    {

        $requestByteStream = file_get_contents('php://input');
        if (!empty($requestByteStream)) {
            $data = ['tRecivedData' => $requestByteStream];
            $deviceRequestLogID = $this->device_data_webook_model->add($data);
            $requestByteStream = json_decode($requestByteStream, true);
            if (!empty($requestByteStream['message'])) {
                /* ByteStream decoded and added to Device request log table start */
                $parsedData = $this->parseByteStream($requestByteStream['message']);

                $parsedData['iDeviceDataId'] = $deviceRequestLogID;
                $parsedData['vclientIp'] = $requestByteStream['clientIp'];
                $where = ['iDeviceDataId' => $deviceRequestLogID];

                $this->device_data_webook_model->update($parsedData, $where);
                /* ByteStream decoded and added to Device request log table end */

                // /* Code Started to Manipulate the data and store the data in related tables start */
                // if (!empty($parsedDatap['vDeviceSerial'])) {
                //     $this->device_data_webook_model->getDeviceDetails($parsedDatap['vDeviceSerial']);
                // }
                // /* Code Started to Manipulate the data and store the data in related tables end */
            }
        }

        $response = [
            'status' => 'success',
            'message' => "Request Added"
        ];

        $this->output->set_content_type('application/json')->set_output(json_encode(replaceNullWithEmptyString(($response))));
    }


    /* 
        This function is used to decode the bytestream which comes from the device via webhook.
        The bytestream is decoded and the return the array of encoded data
    */

    private function parseByteStream($byteStream)
    {
        $batteryPercentage = $ipAddress = $EOF = '';
        // Define the format string according to the data structure
        $format = 'Csof/vlength/vmessage/Vtimestamp/PdeviceSerial/Nip/Nsim/Cnetwork/flatitude/flongitude/daccelX/daccelY/daccelZ/dgyroX/dgyroY/dgyroZ/vbattery/Ccharging_status_/Nidle_time_/CEOF';

        // Unpack the byte stream using the format string
        $unpackedData = unpack($format, hex2bin($byteStream));

        // Convert IP address from long to string representation in correct order
        if (isset($unpackedData['ip'])) {
            $ipAddress = implode('.', array_reverse(explode('.', long2ip($unpackedData['ip']))));
        }

        // Convert battery percentage from binary-coded decimal (BCD) to integer
        if (isset($unpackedData['battery'])) {
            $batteryPercentage = hexdec(sprintf('%02X', $unpackedData['battery']));
            if ($batteryPercentage >= 100) {
                $batteryPercentage = 100;
            }
        }

        // Convert EOF to correct endianness
        if (isset($unpackedData['EOF'])) {
            $EOF = ($unpackedData['EOF'] >> 8) | (($unpackedData['EOF'] & 0xFF) << 8);
        }

        $idleTime = isset($unpackedData['idle_time_']) ? unpack('N', pack('V', $unpackedData['idle_time_']))[1] : '';

        // Rearrange the unpacked data into the desired array structure
        $parsedData = [
            'vSOF' => isset($unpackedData['sof']) ? $unpackedData['sof'] : '',
            'iPayloadLength' => isset($unpackedData['length']) ? $unpackedData['length'] : '',
            'vMessageType' => isset($unpackedData['message']) ? $unpackedData['message'] : '',
            'vTimestamp' => isset($unpackedData['timestamp']) ? $unpackedData['timestamp'] : '',
            'vDeviceSerial' => isset($unpackedData['deviceSerial']) ? $unpackedData['deviceSerial'] : '',
            'vIpAddress' => $ipAddress,
            'vSimNumber' => isset($unpackedData['sim']) ? $unpackedData['sim'] : '',
            'iNetworkStrength' => isset($unpackedData['network']) ? $unpackedData['network'] : '',
            'vLatitude' => isset($unpackedData['latitude']) ? $unpackedData['latitude'] : '',
            'vLongitude' => isset($unpackedData['longitude']) ? $unpackedData['longitude'] : '',
            'vAccelerometerX' => isset($unpackedData['accelX']) ? $unpackedData['accelX'] : '',
            'vAccelerometerY' => isset($unpackedData['accelY']) ? $unpackedData['accelY'] : '',
            'vAccelerometerZ' => isset($unpackedData['accelZ']) ? $unpackedData['accelZ'] : '',
            'vGyroscopeX' => isset($unpackedData['gyroX']) ? $unpackedData['gyroX'] : '',
            'vGyroscopeY' => isset($unpackedData['gyroY']) ? $unpackedData['gyroY'] : '',
            'vGyroscopeZ' => isset($unpackedData['gyroZ']) ? $unpackedData['gyroZ'] : '',
            'vBatteryPercentage' => $batteryPercentage,
            'vChargingStatus' => isset($unpackedData['charging_status_']) ? $unpackedData['charging_status_'] : '',
            'vIdleTime' => $idleTime,
            // 'vIdleTime' => isset($unpackedData['idle_time_']) ? $unpackedData['idle_time_'] : '',
            'vEOF' => $EOF
        ];

        // Return the parsed data
        return $parsedData;
    }
}
