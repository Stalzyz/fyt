<?php

namespace App\Http\Controllers;

use App\Models\BiometricCommand;
use App\Models\BiometricDevice;
use App\Services\Biometric\EsslAdmsService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BiometricAdmsController extends Controller
{
    public function __construct(private readonly EsslAdmsService $adms)
    {
    }

    /**
     * GET /iclock/cdata?SN=<serial>&options=all
     * eSSL ADMS initial handshake & configuration pull.
     */
    public function handshake(Request $request): Response
    {
        $sn = trim((string) $request->query('SN', ''));
        if ($sn === '') {
            return response('ERROR: Missing SN', 400)->header('Content-Type', 'text/plain');
        }

        $device = BiometricDevice::where('serial_number', $sn)->where('is_active', true)->first();
        if (! $device) {
            return response('OK', 200)->header('Content-Type', 'text/plain');
        }

        $device->forceFill([
            'last_seen_at' => now(),
            'last_ip' => $request->ip(),
            'firmware_version' => $request->query('pushver') ? ('ADMS ' . $request->query('pushver')) : $device->firmware_version,
        ])->save();

        $body = implode("\n", [
            'GET OPTION FROM: ' . $device->serial_number,
            'ATTLOGStamp=0',
            'OPERLOGStamp=9999',
            'ATTPHOTOStamp=None',
            'ErrorDelay=30',
            'Delay=10',
            'TransTimes=00:00;14:05',
            'TransInterval=1',
            "TransFlag=TransData AttLog\tOpLog",
            'Realtime=1',
            'Encrypt=0',
            '',
        ]);

        return response($body, 200)->header('Content-Type', 'text/plain');
    }

    /**
     * POST /iclock/cdata?SN=<serial>&table=ATTLOG
     * Receives real-time attendance punches and operation logs from eSSL devices.
     */
    public function receiveData(Request $request): Response
    {
        $sn = trim((string) $request->query('SN', ''));
        $table = strtoupper(trim((string) $request->query('table', '')));

        $device = BiometricDevice::where('serial_number', $sn)->where('is_active', true)->first();
        if (! $device) {
            return response('OK', 200)->header('Content-Type', 'text/plain');
        }

        $device->forceFill([
            'last_seen_at' => now(),
            'last_ip' => $request->ip(),
        ])->save();

        if ($table === 'ATTLOG') {
            $count = $this->adms->ingestAttendanceLines($device, (string) $request->getContent());

            return response('OK: ' . $count, 200)->header('Content-Type', 'text/plain');
        }

        return response('OK', 200)->header('Content-Type', 'text/plain');
    }

    /**
     * GET /iclock/getrequest?SN=<serial>
     * Device polls for pending Bengrid commands (enable/block member, unlock door, etc.).
     */
    public function getRequest(Request $request): Response
    {
        $sn = trim((string) $request->query('SN', ''));
        $device = BiometricDevice::where('serial_number', $sn)->where('is_active', true)->first();

        if (! $device) {
            return response('OK', 200)->header('Content-Type', 'text/plain');
        }

        $device->forceFill([
            'last_seen_at' => now(),
            'last_ip' => $request->ip(),
        ])->save();

        $commands = BiometricCommand::where('device_id', $device->id)
            ->where('status', 'pending')
            ->orderBy('id')
            ->limit(15)
            ->get();

        if ($commands->isEmpty()) {
            return response('OK', 200)->header('Content-Type', 'text/plain');
        }

        $lines = [];
        foreach ($commands as $cmd) {
            $lines[] = 'C:' . $cmd->id . ':' . $cmd->command_payload;
            $cmd->forceFill([
                'status' => 'sent',
                'sent_at' => now(),
            ])->save();
        }

        return response(implode("\n", $lines) . "\n", 200)->header('Content-Type', 'text/plain');
    }

    /**
     * POST /iclock/devicecmd?SN=<serial>
     * Receives execution acknowledgements (`ID=<cmdId>&Return=0`) from the device.
     */
    public function deviceCmd(Request $request): Response
    {
        $sn = trim((string) $request->query('SN', ''));
        $device = BiometricDevice::where('serial_number', $sn)->where('is_active', true)->first();

        if (! $device) {
            return response('OK', 200)->header('Content-Type', 'text/plain');
        }

        $device->forceFill([
            'last_seen_at' => now(),
            'last_ip' => $request->ip(),
        ])->save();

        $lines = preg_split('/\r\n|\r|\n/', trim((string) $request->getContent()));
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            parse_str($line, $parsed);
            $cmdId = isset($parsed['ID']) ? (int) $parsed['ID'] : 0;
            $returnCode = isset($parsed['Return']) ? (int) $parsed['Return'] : -1;

            if ($cmdId > 0) {
                BiometricCommand::where('id', $cmdId)
                    ->where('device_id', $device->id)
                    ->update([
                        'status' => $returnCode === 0 ? 'completed' : 'failed',
                        'return_code' => $returnCode,
                        'completed_at' => now(),
                    ]);
            }
        }

        return response('OK', 200)->header('Content-Type', 'text/plain');
    }
}
