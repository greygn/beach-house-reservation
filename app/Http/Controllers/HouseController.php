<?php

namespace App\Http\Controllers;

use App\Models\House;
use App\Services\HouseService;
use App\Services\PictureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HouseController extends Controller
{
    public function __construct(private readonly HouseService $houses)
    {
    }

    // GET /houses?house_type_id=
    public function index(Request $request): JsonResponse
    {
        return response()->json($this->houses->query($request->query('house_type_id'))->paginate());
    }

    // GET /houses/{house}
    public function show(House $house): JsonResponse
    {
        return response()->json($house->load('houseType'));
    }

    // POST /admin/houses
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'house_type_id' => 'required|exists:house_types,id',
            'name' => 'required|string|max:255',
            ...PictureService::rules(),
            'capacity' => 'required|integer|min:1|max:65535',
            'price_hour' => 'required|numeric|min:0',
            'price_day' => 'required|numeric|min:0',
        ]);

        return response()->json($this->houses->create($data, $request->file('picture')), 201);
    }

    // PUT/PATCH /admin/houses/{house}
    public function update(Request $request, House $house): JsonResponse
    {
        $data = $request->validate([
            'house_type_id' => 'sometimes|exists:house_types,id',
            'name' => 'sometimes|string|max:255',
            ...PictureService::rules(),
            'capacity' => 'sometimes|integer|min:1|max:65535',
            'price_hour' => 'sometimes|numeric|min:0',
            'price_day' => 'sometimes|numeric|min:0',
        ]);

        return response()->json($this->houses->update($house, $data, $request->file('picture')));
    }

    // DELETE /admin/houses/{house}
    public function destroy(House $house): JsonResponse
    {
        $this->houses->delete($house);

        return response()->json(null, 204);
    }
}
