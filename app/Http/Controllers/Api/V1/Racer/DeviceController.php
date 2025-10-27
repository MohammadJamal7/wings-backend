<?php

namespace App\Http\Controllers\Api\V1\Racer;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\DeviceReading;
use App\Services\Device\DeviceService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class DeviceController extends Controller
{
    protected DeviceService $deviceService;

    public function __construct(DeviceService $deviceService)
    {
        $this->deviceService = $deviceService;
    }
    /**
     * Display a listing of the user's devices.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Device::where('user_id', Auth::id());

        // Filter by type
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by connection status
        if ($request->has('connection_status')) {
            $query->where('connection_status', $request->connection_status);
        }

        // Search by name or serial number
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%");
            });
        }

        // Sort
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortBy, $sortDirection);

        $devices = $query->paginate($request->get('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $devices,
            'message' => 'Devices retrieved successfully'
        ]);
    }

    /**
     * Store a newly created device.
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'serial_number' => 'required|string|unique:devices,serial_number',
            'name' => 'required|string|max:255',
            'type' => ['required', Rule::in(['master_device', 'racer_watch', 'electronic_ring'])],
            'firmware_version' => 'nullable|string|max:50',
            'settings' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $device = Device::create([
            'user_id' => Auth::id(),
            'serial_number' => $request->serial_number,
            'name' => $request->name,
            'type' => $request->type,
            'firmware_version' => $request->firmware_version,
            'settings' => $request->settings ?? [],
            'status' => 'active',
            'connection_status' => 'disconnected',
            'battery_level' => 100,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'data' => $device,
            'message' => 'Device created successfully'
        ], 201);
    }

    /**
     * Display the specified device.
     */
    public function show(Device $device): JsonResponse
    {
        // Check if device belongs to authenticated user
        if ($device->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        // Load relationships
        $device->load(['readings' => function ($query) {
            $query->latest()->limit(10);
        }]);

        return response()->json([
            'success' => true,
            'data' => $device,
            'message' => 'Device retrieved successfully'
        ]);
    }

    /**
     * Update the specified device.
     */
    public function update(Request $request, Device $device): JsonResponse
    {
        // Check if device belongs to authenticated user
        if ($device->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|required|string|max:255',
            'status' => ['sometimes', Rule::in(['active', 'inactive', 'error', 'maintenance'])],
            'connection_status' => ['sometimes', Rule::in(['connected', 'disconnected', 'syncing'])],
            'battery_level' => 'sometimes|integer|min:0|max:100',
            'firmware_version' => 'nullable|string|max:50',
            'ip_address' => 'nullable|string|max:45',
            'mac_address' => 'nullable|string|max:17',
            'settings' => 'nullable|array',
            'is_active' => 'sometimes|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $device->update($request->only([
            'name', 'status', 'connection_status', 'battery_level',
            'firmware_version', 'ip_address', 'mac_address', 'settings', 'is_active'
        ]));

        return response()->json([
            'success' => true,
            'data' => $device,
            'message' => 'Device updated successfully'
        ]);
    }

    /**
     * Remove the specified device.
     */
    public function destroy(Device $device): JsonResponse
    {
        // Check if device belongs to authenticated user
        if ($device->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $device->delete();

        return response()->json([
            'success' => true,
            'message' => 'Device deleted successfully'
        ]);
    }

    /**
     * Get device statistics
     */
    public function statistics(Request $request): JsonResponse
    {
        $stats = $this->deviceService->getDeviceStatistics(Auth::id());

        return response()->json([
            'success' => true,
            'data' => $stats,
            'message' => 'Device statistics retrieved successfully'
        ]);
    }

    /**
     * Sync device data
     */
    public function sync(Device $device): JsonResponse
    {
        // Check if device belongs to authenticated user
        if ($device->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $this->deviceService->syncDevice($device);

        return response()->json([
            'success' => true,
            'data' => $device->fresh(),
            'message' => 'Device synced successfully'
        ]);
    }

    /**
     * Receive device readings from IoT devices
     */
    public function receiveReadings(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'device_serial' => 'required|string|exists:devices,serial_number',
            'readings' => 'required|array',
            'readings.*.type' => ['required', Rule::in([
                'gps_location', 'battery_level', 'signal_strength',
                'temperature', 'acceleration', 'heart_rate', 'pressure'
            ])],
            'readings.*.value' => 'required|numeric',
            'readings.*.unit' => 'nullable|string|max:20',
            'readings.*.latitude' => 'nullable|numeric|between:-90,90',
            'readings.*.longitude' => 'nullable|numeric|between:-180,180',
            'readings.*.altitude' => 'nullable|numeric',
            'readings.*.speed' => 'nullable|numeric|min:0',
            'readings.*.accuracy' => 'nullable|numeric|min:0',
            'readings.*.metadata' => 'nullable|array',
            'readings.*.recorded_at' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $result = $this->deviceService->processReadings(
                $request->device_serial,
                $request->readings
            );

            return response()->json([
                'success' => true,
                'data' => [
                    'device' => $result['device'],
                    'readings_count' => $result['processed_count'],
                ],
                'message' => 'Device readings received successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process readings: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get device readings
     */
    public function getReadings(Request $request, Device $device): JsonResponse
    {
        // Check if device belongs to authenticated user
        if ($device->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized'
            ], 403);
        }

        $query = $device->readings();

        // Filter by type
        if ($request->has('type')) {
            $query->where('reading_type', $request->type);
        }

        // Filter by date range
        if ($request->has('from_date')) {
            $query->where('recorded_at', '>=', $request->from_date);
        }

        if ($request->has('to_date')) {
            $query->where('recorded_at', '<=', $request->to_date);
        }

        // Sort by recorded_at desc
        $query->orderBy('recorded_at', 'desc');

        $readings = $query->paginate($request->get('per_page', 50));

        return response()->json([
            'success' => true,
            'data' => $readings,
            'message' => 'Device readings retrieved successfully'
        ]);
    }
}