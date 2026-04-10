<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSquareupAccountRequest;
use App\Http\Requests\UpdateSquareupAccountRequest;
use App\Http\Resources\SquareAccountResource;
use App\Http\Resources\SquareAccountResourceCollection;
use App\Http\Resources\SquareupAccountResource;
use App\Http\Resources\SquareupAccountResourceCollection;
use App\Services\SquareupAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class SquareupAccountController
{
    protected $service;

    public function __construct(SquareupAccountService $service)
    {
        $this->service = $service;
    }

    /**
     * Display a listing of the square accounts (paginated).
     */
    public function index(Request $request)
    {
        try {
            $filters = $request->only([
                'page',
                'per_page',
                'search',
                'order_by',
                'sort',
            ]);

            $records = $this->service->getAll(Auth::user(), $filters);

            return response()->json([
                'success' => true,
                'data'    => new SquareupAccountResourceCollection($records),
                'message' => 'Square accounts list retrieved successfully.'
            ]);
        } catch (Exception $e) {
            Log::error('Failed to retrieve Square accounts list', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created Square account (usually after OAuth callback).
     */
    public function store(StoreSquareupAccountRequest $request)
    {
        try {
            $record = $this->service->create($request->validated(), Auth::user());

            return response()->json([
                'success' => true,
                'data'    => new SquareupAccountResource($record),
                'message' => 'Square account connected successfully.'
            ], 201);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() === '23505' || str_contains($e->getMessage(), 'squareup_accounts_unique_credential')) {
                return response()->json([
                    'success' => false,
                    'message' => "A SquareUp account with this applications_id and location_id combination already exists for your company."
                ], 500);
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        } catch (Exception $e) {
            Log::error('Failed to create Square account', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified Square account.
     */
    public function show(string $uuid)
    {
        try {
            $record = $this->service->findByUuid(Auth::user(), $uuid);

            return response()->json([
                'success' => true,
                'data'    => new SquareupAccountResource($record),
                'message' => 'Square account retrieved successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Square account not found.',
            ], 404);
        } catch (Exception $e) {
            Log::error('Failed to retrieve Square account', [
                'uuid'  => $uuid ?? null,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update the specified Square account.
     */
    public function update(UpdateSquareupAccountRequest $request, string $uuid)
    {
        try {
            $account = $this->service->findByUuid(Auth::user(), $uuid);
            $updated = $this->service->update($request->validated(), $account);

            return response()->json([
                'success' => true,
                'data'    => new SquareupAccountResource($updated),
                'message' => 'Square account updated successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Square account not found.',
            ], 404);
        } catch (Exception $e) {
            Log::error('Failed to update Square account', [
                'uuid'  => $uuid,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove (disconnect) the specified Square account.
     */
    public function destroy(string $uuid)
    {
        try {
            $account = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->delete($account);

            return response()->json([
                'success' => true,
                'message' => 'Square account deleted successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Square account not found.',
            ], 404);
        } catch (Exception $e) {
            Log::error('Failed to delete Square account', [
                'uuid'  => $uuid,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
