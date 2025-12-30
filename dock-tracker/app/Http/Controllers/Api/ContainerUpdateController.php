<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\ContainerUpdateService;

class ContainerUpdateController extends Controller
{
    public function store(Request $request, ContainerUpdateService $service)
    {
        $data = $request->validate([
            'shipment_number' => ['nullable', 'string', 'max:100'],
            'container_code' => ['required', 'string', 'max:100'],
            'etd' => ['nullable', 'date'],
            'eta' => ['nullable', 'date'],
            'eta_raw' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:50'],
            'source' => ['nullable', 'string', 'max:50'], // manual/import/api
            'meta' => ['nullable', 'array'],
        ]);

        $result = $service->applyUpdate($data, $data['source'] ?? 'api', $data['meta'] ?? []);

        return response()->json([
            'ok' => true,
            'result' => $result,
        ]);
    }
}

