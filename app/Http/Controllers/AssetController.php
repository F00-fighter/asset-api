<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AssetController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Asset::query()->orderBy('id')->paginate(15)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'asset_tag' => ['required', 'string', 'max:50', 'unique:assets,asset_tag'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['available', 'maintenance', 'retired'])],
        ]);

        $asset = Asset::create($data);

        return response()->json($asset, 201);
    }

    public function update(Request $request, Asset $asset): JsonResponse
    {
        $data = $request->validate([
            'asset_tag' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('assets', 'asset_tag')->ignore($asset->id),
            ],
            'name' => ['sometimes', 'string', 'max:255'],
            'category' => ['sometimes', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['available', 'maintenance', 'retired'])],
        ]);

        $asset->update($data);

        return response()->json($asset);
    }
}