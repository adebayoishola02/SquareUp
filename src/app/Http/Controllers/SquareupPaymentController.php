<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProcessSquareupPaymentRequest;
use App\Http\Resources\SquareupPaymentResource;
use App\Http\Resources\SquareupPaymentResourceCollection;
use App\Services\SquareupPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class SquareupPaymentController
{
    protected $service;

    public function __construct(SquareupPaymentService $service)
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
                'data'    => new SquareupPaymentResourceCollection($records),
                'message' => 'Payments retrieved successfully.'
            ]);
        } catch (Exception $e) {
            Log::error('Failed to retrieve payments', ['error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Process a new payment using a saved card.
     */
    public function process(ProcessSquareupPaymentRequest $request)
    {
        try {
            $payment = $this->service->processPayment($request->validated(), Auth::user());

            return response()->json([
                'success' => true,
                'data'    => new SquareupPaymentResource($payment),
                'message' => 'Payment processed successfully.'
            ], 201);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Card not found for this customer profile.',
            ], 404);
        } catch (Exception $e) {
            Log::error('Failed to process Square payment', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data'  => $request->validated(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);   // or 422 for validation-like errors
        }
    }
}
