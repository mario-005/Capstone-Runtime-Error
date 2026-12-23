<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreUnitRequest;
use App\Http\Requests\Api\V1\UpdateUnitRequest;
use App\Http\Resources\UnitResource;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class UnitController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Unit::class);

        $query = Unit::query()->orderBy('name');

        if (request()->filled('q')) {
            $search = '%'.request()->string('q')->trim()->toString().'%';
            $query->where(function ($query) use ($search): void {
                $query->whereLike('name', $search)->orWhereLike('code', $search);
            });
        }

        if (request()->filled('dimension')) {
            $query->where('dimension', strtoupper(request()->string('dimension')->trim()->toString()));
        }

        if (request()->has('active')) {
            $query->where('active', request()->boolean('active'));
        }

        $perPage = min(max(request()->integer('per_page', 20), 1), 100);

        return UnitResource::collection($query->paginate($perPage));
    }

    public function store(StoreUnitRequest $request): JsonResponse
    {
        Gate::authorize('create', Unit::class);

        $unit = Unit::query()->create($request->validated());

        return (new UnitResource($unit->refresh()))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Unit $unit): UnitResource
    {
        Gate::authorize('view', $unit);

        return new UnitResource($unit);
    }

    public function update(UpdateUnitRequest $request, Unit $unit): UnitResource
    {
        Gate::authorize('update', $unit);

        $unit->update($request->validated());

        return new UnitResource($unit->refresh());
    }
}
