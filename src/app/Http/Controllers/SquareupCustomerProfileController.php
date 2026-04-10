<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSquareupCustomerProfileRequest;
use App\Http\Requests\UpdateSquareupCustomerProfileRequest;
use App\Http\Resources\SquareupCustomerProfileResource;
use App\Http\Resources\SquareupCustomerProfileResourceCollection;
use App\Services\SquareupAccountService;
use App\Services\SquareupCustomerProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class SquareupCustomerProfileController
{
    protected $service;
    protected $accountService;

    public function __construct(SquareupCustomerProfileService $service, SquareupAccountService $accountService)
    {
        $this->service = $service;
        $this->accountService = $accountService;
    }

    public function index(Request $request)
    {
        try {

            $filters = $request->only(['page', 'per_page', 'search']);
            $records = $this->service->getAll(Auth::user(), $filters);

            return response()->json([
                'success' => true,
                'data'    => new SquareupCustomerProfileResourceCollection($records),
                'message' => 'Customer profiles retrieved successfully.'
            ]);
        } catch (Exception $e) {
            Log::error('Failed to retrieve square customers', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(StoreSquareupCustomerProfileRequest $request)
    {
        try {

            $account_uuid = $request['account_uuid'];

            $account = $this->accountService->findByUuid(Auth::user(), $account_uuid);
            if (!$account || empty($account->access_token) || empty($account->location_id)) {
                throw new \Exception('Merchant account not found or access token is missing.');
            }

            $customer = $this->service->create($request->validated(), Auth::user(), $account);

            return response()->json([
                'success' => true,
                'data'    => new SquareupCustomerProfileResource($customer),
                'message' => 'Customer profile saved successfully.'
            ], 201);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() === '23505' || str_contains($e->getMessage(), 'squareup_profile_unique_credential')) {
                return response()->json([
                    'success' => false,
                    'message' => "A SquareUp customer profile with this account_uuid and square_reference_id combination already exists for your company."
                ], 500);
            }

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        } catch (Exception $e) {
            Log::error('Failed to save square customer', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(UpdateSquareupCustomerProfileRequest $request, string $uuid)
    {
        try {

            $account_uuid = $request['account_uuid'];

            $account = $this->accountService->findByUuid(Auth::user(), $account_uuid);
            if (!$account || empty($account->access_token) || empty($account->location_id)) {
                throw new \Exception('Merchant account not found or access token is missing.');
            }

            $customer = $this->service->findByUuid(Auth::user(), $uuid);
            $updated = $this->service->update($request->validated(), $customer, $account);

            return response()->json([
                'success' => true,
                'data'    => new SquareupCustomerProfileResource($updated),
                'message' => 'Customer profile updated successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Customer not found.'], 404);
        } catch (Exception $e) {
            Log::error('Failed to update square customer', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show(string $uuid)
    {
        try {
            $record = $this->service->findByUuid(Auth::user(), $uuid);

            return response()->json([
                'success' => true,
                'data'    => new SquareupCustomerProfileResource($record),
                'message' => 'Square customer profile retrieved successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Square customer profile not found.',
            ], 404);
        } catch (Exception $e) {
            Log::error('Failed to retrieve Square customer profile', [
                'uuid'  => $uuid ?? null,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(Request $request, string $uuid)
    {
        try {
            $account_uuid = $request['account_uuid'];

            $account = $this->accountService->findByUuid(Auth::user(), $account_uuid);
            if (!$account || empty($account->access_token) || empty($account->location_id)) {
                throw new \Exception('Merchant account not found or access token is missing.');
            }

            $customer = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->delete($customer, $account);

            return response()->json([
                'success' => true,
                'message' => 'Customer profile removed successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Customer not found.'], 404);
        } catch (Exception $e) {
            Log::error('Failed to delete square customer', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
