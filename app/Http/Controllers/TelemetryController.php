<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\TelemetryService;

class TelemetryController extends Controller
{
    protected $telemetry;

    public function __construct(TelemetryService $telemetry)
    {
        $this->telemetry = $telemetry;
    }

    /**
     * Receive installation ping from client.
     */
    public function ping(Request $request)
    {
        if (!$this->telemetry->isMaster()) {
            abort(404);
        }

        $signature = $request->header('X-Telemetry-Signature');
        $data = $request->all();

        if ($this->telemetry->receivePing($data, $signature)) {
            return response()->json(['status' => 'success']);
        }

        return response()->json(['status' => 'error'], 401);
    }
}
