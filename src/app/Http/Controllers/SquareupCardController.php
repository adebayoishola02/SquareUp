<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSquareupCardRequest;
use App\Http\Resources\SquareupCardResource;
use App\Http\Resources\SquareupCardResourceCollection;
use App\Models\SquareupCard;
use App\Services\SquareupCardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class SquareupCardController
{
    protected $service;

    public function __construct(SquareupCardService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        try {
            $filters = $request->only(['page', 'per_page', 'search']);
            $records = $this->service->getAll(Auth::user(), $filters);

            return response()->json([
                'success' => true,
                'data'    => new SquareupCardResourceCollection($records),
                'message' => 'Saved cards retrieved successfully.'
            ]);
        } catch (Exception $e) {
            Log::error('Failed to retrieve square cards', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(StoreSquareupCardRequest $request)
    {
        try {
            $card = $this->service->create($request->validated(), Auth::user());

            return response()->json([
                'success' => true,
                'data'    => new SquareupCardResource($card),
                'message' => 'Card saved successfully.'
            ], 201);
        } catch (Exception $e) {
            Log::error('Failed to save square card', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function destroy(string $uuid)
    {
        try {
            $card = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->delete($card, Auth::user());

            return response()->json([
                'success' => true,
                'message' => 'Card removed successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Card not found.'], 404);
        } catch (Exception $e) {
            Log::error('Failed to delete square card', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function set_as_default(string $uuid)
    {
        try {
            $card = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->setAsDefault($card, Auth::user());

            return response()->json([
                'success' => true,
                'message' => 'Card successfully set as default.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Card not found.'], 404);
        } catch (Exception $e) {
            Log::error('Failed to delete square card', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show(string $uuid)
    {
        try {
            $record = $this->service->findByUuid(Auth::user(), $uuid);

            return response()->json([
                'success' => true,
                'data'    => new SquareupCardResource($record),
                'message' => 'Saved card retrieved successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Saved card not found.',
            ], 404);
        } catch (Exception $e) {
            Log::error('Failed to retrieve Saved card', [
                'uuid'  => $uuid ?? null,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
