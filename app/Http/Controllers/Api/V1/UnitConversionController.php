<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreUnitConversionRequest;
use App\Http\Requests\Api\V1\UpdateUnitConversionRequest;
use App\Http\Resources\UnitConversionResource;
use App\Models\UnitConversion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class UnitConversionController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', UnitConversion::class);

        $query = UnitConversion::query()
            ->with(['ingredient', 'fromUnit', 'toUnit'])
            ->orderBy('id');

        if (request()->filled('ingredient_id')) {
            $query->where('ingredient_id', request()->string('ingredient_id')->toString());
        }

        if (request()->filled('from_unit_id')) {
            $query->where('from_unit_id', request()->string('from_unit_id')->toString());
        }

        if (request()->filled('to_unit_id')) {
            $query->where('to_unit_id', request()->string('to_unit_id')->toString());
        }

        if (request()->has('active')) {
            $query->where('active', request()->boolean('active'));
        }

        $perPage = min(max(request()->integer('per_page', 20), 1), 100);

        return UnitConversionResource::collection($query->paginate($perPage));
    }

    public function store(StoreUnitConversionRequest $request): JsonResponse
    {
        Gate::authorize('create', UnitConversion::class);

        $data = $request->validated();
        $data['verified_by'] = $request->user()->id;
        $data['verified_at'] = now();

        $conversion = UnitConversion::query()->create($data);

        return (new UnitConversionResource($conversion->refresh()->load(['ingredient', 'fromUnit', 'toUnit'])))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(UnitConversion $unitConversion): UnitConversionResource
    {
        Gate::authorize('view', $unitConversion);

        return new UnitConversionResource($unitConversion->load(['ingredient', 'fromUnit', 'toUnit']));
    }

    public function update(UpdateUnitConversionRequest $request, UnitConversion $unitConversion): UnitConversionResource
    {
        Gate::authorize('update', $unitConversion);

        $unitConversion->update($request->validated());

        return new UnitConversionResource($unitConversion->refresh()->load(['ingredient', 'fromUnit', 'toUnit']));
    }
}
