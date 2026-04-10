<?php

namespace App\Services;

use App\Models\SquareAccount;
use App\Models\SquareupAccount;
use Illuminate\Support\Facades\DB;

class SquareupAccountService
{
    /**
     * Get all Square accounts for the authenticated user (paginated).
     */
    public function getAll($user, array $filters = [])
    {
        $query = SquareupAccount::where('company_uuid', $user->company_uuid);

        // Search functionality
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('application_id', 'like', "%{$search}%")
                    ->orWhere('location_id', 'like', "%{$search}%");
            });
        }

        // Sorting
        $orderBy = $filters['order_by'] ?? 'created_at';
        $sort    = $filters['sort'] ?? 'desc';

        $query->orderBy($orderBy, $sort);

        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Create a new Square account (usually called from OAuth callback).
     *
     * @param array $data Validated data from OAuth callback
     * @param \App\Models\User $user Authenticated user
     * @return SquareAccount
     */
    public function create(array $data, $user)
    {
        return DB::transaction(function () use ($data, $user) {

            $account = new SquareupAccount();
            $account->company_uuid      = $user->company_uuid;
            $account->created_by_uuid   = $user->uuid;
            $account->access_token      = $data['access_token'];
            $account->location_id       = $data['location_id'];
            $account->environment       = $data['environment'] ?? 'sandbox';
            $account->application_id    = $data['application_id'];
            $account->status             = $data['status'] ?? 'active';
            $account->save();

            return $account;
        });
    }

    /**
     * Find Square account by UUID for the current user.
     */
    public function findByUuid($user, string $uuid)
    {
        return SquareupAccount::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    /**
     * Update Square account (mainly for status, location_id, etc.).
     */
    public function update(array $data, SquareupAccount $account)
    {
        return DB::transaction(function () use ($data, $account) {

            // Only allow these exact fields (matches your Update request rules) 
            $allowedFields = [
                'location_id'   => $data['location_id']   ?? $account->location_id,
                'access_token' => $data['access_token'] ?? $account->access_token,
                'application_id' => $data['application_id'] ?? $account->application_id,
                'environment' => $data['environment'] ?? $account->environment,
                'status'        => $data['status']        ?? $account->status,
            ];
            $account->update($allowedFields);

            return $account->fresh();
        });
    }

    /**
     * Delete (Disconnect) Square account.
     */
    public function delete(SquareupAccount $account)
    {
        return DB::transaction(fn() => $account->delete());
    }
}
