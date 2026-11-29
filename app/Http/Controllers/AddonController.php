<?php

namespace App\Http\Controllers;

use App\Models\Addon;
use App\Services\AddonService;
use App\Services\PictureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AddonController extends Controller
{
    public function __construct(private readonly AddonService $addons)
    {
    }

    // GET /addons
    public function index(): JsonResponse
    {
        return response()->json(Addon::all());
    }

    // GET /addons/availability?time_start=&time_end=
    public function availability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'time_start' => 'required|date',
            'time_end' => 'required|date|after:time_start',
        ]);

        return response()->json($this->addons->availability(
            Carbon::parse($data['time_start']),
            Carbon::parse($data['time_end']),
        ));
    }

    // GET /admin/addons/{addon}
    public function show(Addon $addon): JsonResponse
    {
        return response()->json($addon);
    }

    // POST /admin/addons
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'addon_name' => 'required|string|max:255',
            ...PictureService::rules(),
            'quantity' => 'required|integer|min:0',
            'price_hour' => 'required|numeric|min:0',
        ]);

        return response()->json($this->addons->create($data, $request->file('picture')), 201);
    }

    // PUT/PATCH /admin/addons/{addon}
    public function update(Request $request, Addon $addon): JsonResponse
    {
        $data = $request->validate([
            'addon_name' => 'sometimes|string|max:255',
            ...PictureService::rules(),
            'quantity' => 'sometimes|integer|min:0',
            'price_hour' => 'sometimes|numeric|min:0',
        ]);

        return response()->json($this->addons->update($addon, $data, $request->file('picture')));
    }

    // DELETE /admin/addons/{addon}
    public function destroy(Addon $addon): JsonResponse
    {
        $this->addons->delete($addon);

        return response()->json(null, 204);
    }
}
