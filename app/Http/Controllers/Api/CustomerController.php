<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    /**
     * Create a pharmacy customer via CRM HQ onboarding API.
     */
    public function store(Request $request)
    {
        $validated = $request->validate(
            $this->onboardingRules(),
            $this->onboardingMessages()
        );

        $crmUrl = rtrim((string) config('services.taskgo_crm.url'), '/');
        $token = (string) config('services.taskgo_crm.hq_api_token');

        if ($crmUrl === '' || $token === '') {
            return response()->json([
                'success' => false,
                'message' => 'CRM onboarding is not configured. Set TASKGO_CRM_URL and HQ_ONBOARDING_API_TOKEN.',
            ], 503);
        }

        $response = Http::timeout(30)
            ->withToken($token)
            ->acceptJson()
            ->post($crmUrl . '/api/hq/pharmacy-accounts', $validated);

        if ($response->failed()) {
            return response()->json([
                'success' => false,
                'message' => $response->json('message') ?? 'Failed to create pharmacy account.',
                'errors' => $response->json('errors') ?? null,
            ], $response->status());
        }

        return response()->json($response->json(), $response->status());
    }

    /**
     * Resend onboarding activation email for an inactive customer.
     */
    public function resendActivation(int $id)
    {
        $crmUrl = rtrim((string) config('services.taskgo_crm.url'), '/');
        $token = (string) config('services.taskgo_crm.hq_api_token');

        if ($crmUrl === '' || $token === '') {
            return response()->json([
                'success' => false,
                'message' => 'CRM onboarding is not configured.',
            ], 503);
        }

        $response = Http::timeout(30)
            ->withToken($token)
            ->acceptJson()
            ->post($crmUrl . '/api/hq/pharmacy-accounts/' . $id . '/resend-activation');

        if ($response->failed()) {
            return response()->json([
                'success' => false,
                'message' => $response->json('message') ?? 'Failed to resend activation email.',
            ], $response->status());
        }

        return response()->json($response->json(), $response->status());
    }

    /**
     * Send a Laravel password-reset link for a pharmacy org user via CRM.
     */
    public function sendPasswordReset(int $customerId, int $userId)
    {
        $crmUrl = rtrim((string) config('services.taskgo_crm.url'), '/');
        $token = (string) config('services.taskgo_crm.hq_api_token');

        if ($crmUrl === '' || $token === '') {
            return response()->json([
                'success' => false,
                'message' => 'CRM onboarding is not configured. Set TASKGO_CRM_URL and HQ_ONBOARDING_API_TOKEN.',
            ], 503);
        }

        $hqUser = auth('hq')->user();

        $response = Http::timeout(30)
            ->withToken($token)
            ->acceptJson()
            ->post($crmUrl . '/api/hq/customers/' . $customerId . '/users/' . $userId . '/send-password-reset', [
                'hq_actor_id' => $hqUser?->id,
                'hq_actor_email' => $hqUser?->email,
                'hq_actor_name' => $hqUser?->name,
            ]);

        \Log::info('HQ password reset proxy response', [
            'customer_id' => $customerId,
            'user_id' => $userId,
            'status' => $response->status(),
            'body' => $response->json(),
        ]);

        if ($response->failed()) {
            return response()->json([
                'success' => false,
                'message' => $response->json('message') ?? 'Failed to send password reset email.',
            ], $response->status());
        }

        return response()->json($response->json(), $response->status());
    }

    /**
     * Create a CRM Support View session for a pharmacy org user.
     */
    public function createSupportView(Request $request, int $customerId, int $userId)
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $crmUrl = rtrim((string) config('services.taskgo_crm.url'), '/');
        $token = (string) config('services.taskgo_crm.hq_api_token');

        if ($crmUrl === '' || $token === '') {
            return response()->json([
                'success' => false,
                'message' => 'CRM onboarding is not configured. Set TASKGO_CRM_URL and HQ_ONBOARDING_API_TOKEN.',
            ], 503);
        }

        $hqUser = auth('hq')->user();

        $response = Http::timeout(30)
            ->withToken($token)
            ->acceptJson()
            ->post($crmUrl . '/api/hq/customers/' . $customerId . '/users/' . $userId . '/support-view', [
                'reason' => $validated['reason'],
                'mode' => 'read_only',
                'hq_actor_id' => $hqUser?->id,
                'hq_actor_email' => $hqUser?->email,
                'hq_actor_name' => $hqUser?->name,
            ]);

        \Log::info('HQ Support View proxy response', [
            'customer_id' => $customerId,
            'user_id' => $userId,
            'status' => $response->status(),
            'body' => $response->json(),
        ]);

        if ($response->failed()) {
            return response()->json([
                'success' => false,
                'message' => $response->json('message') ?? 'Failed to create Support View session.',
            ], $response->status());
        }

        return response()->json($response->json(), $response->status());
    }

    /**
     * Get customers data for the customers page
     */
    public function getCustomersData()
    {
        try {
            // First, let's check what columns actually exist in the users table
            $userColumns = DB::select('DESCRIBE users');
            \Log::info('MySQL Users table columns:', $userColumns);
            
            // Check pharmacy_subscriptions table columns
            $pharmacyColumns = DB::select('DESCRIBE pharmacy_subscriptions');
            \Log::info('MySQL Pharmacy subscriptions table columns:', $pharmacyColumns);
            
            // Get customers from the database using correct column names
            $customers = DB::table('users')
                ->where('users.user_type', 'admin')
                ->whereNotNull('users.pharmacy_subscription_id')
                ->where('users.status', 'active')
                ->leftJoin('pharmacy_subscriptions', 'users.pharmacy_subscription_id', '=', 'pharmacy_subscriptions.id')
                ->select(
                    'users.id',
                    'users.name',
                    'users.email',
                    'users.phone',
                    'users.status',
                    'users.email_verified_at',
                    'users.last_login_at',
                    'users.created_at',
                    'users.total_credit',
                    'users.openai_cost',
                    'users.sms_cost',
                    'pharmacy_subscriptions.registration_number',
                    'pharmacy_subscriptions.pharmacy_name',
                    'pharmacy_subscriptions.status as subscription_status',
                    'pharmacy_subscriptions.start_date',
                    'pharmacy_subscriptions.expiry_date'
                )
                ->orderBy('users.created_at', 'desc')
                ->get();

            // Format the data for the frontend
            $formattedCustomers = $customers->map(function ($customer) {
                return [
                    'id' => $customer->id,
                    'registration_number' => $customer->registration_number ?? null,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                    'pharmacy_name' => $customer->pharmacy_name,
                    'credits' => $this->formatCredits($customer->total_credit),
                    'openai_cost' => $customer->openai_cost ?? 0,
                    'sms_cost' => $customer->sms_cost ?? 0,
                    'subscription_status' => $customer->subscription_status ?? 'N/A',
                    'status' => $customer->status,
                    'email_verified' => !is_null($customer->email_verified_at),
                    'last_login' => $customer->last_login_at,
                    'start_date' => $customer->start_date,
                    'expiry_date' => $customer->expiry_date,
                    'created_at' => $customer->created_at,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $formattedCustomers
            ]);

        } catch (\Exception $e) {
            \Log::error('Error fetching customers data: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch customers data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get archived customers data
     */
    public function getArchivedCustomersData()
    {
        try {
            // Get archived customers from the database
            // Archived users should have status 'deactive' AND be email verified (meaning they were active before)
            $customers = DB::table('users')
                ->where('users.user_type', 'admin')
                ->whereNotNull('users.pharmacy_subscription_id')
                ->whereNotNull('users.email_verified_at')
                ->where('users.status', 'deactive')
                ->leftJoin('pharmacy_subscriptions', 'users.pharmacy_subscription_id', '=', 'pharmacy_subscriptions.id')
                ->select(
                    'users.id',
                    'users.name',
                    'users.email',
                    'users.phone',
                    'users.status',
                    'users.email_verified_at',
                    'users.last_login_at',
                    'users.created_at',
                    'users.total_credit',
                    'users.openai_cost',
                    'users.sms_cost',
                    'pharmacy_subscriptions.registration_number',
                    'pharmacy_subscriptions.pharmacy_name',
                    'pharmacy_subscriptions.status as subscription_status',
                    'pharmacy_subscriptions.start_date',
                    'pharmacy_subscriptions.expiry_date'
                )
                ->orderBy('users.created_at', 'desc')
                ->get();

            // Format the data for the frontend
            $formattedCustomers = $customers->map(function ($customer) {
                return [
                    'id' => $customer->id,
                    'registration_number' => $customer->registration_number ?? null,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                    'pharmacy_name' => $customer->pharmacy_name,
                    'credits' => $this->formatCredits($customer->total_credit),
                    'openai_cost' => $customer->openai_cost ?? 0,
                    'sms_cost' => $customer->sms_cost ?? 0,
                    'subscription_status' => $customer->subscription_status ?? 'N/A',
                    'status' => $customer->status,
                    'email_verified' => !is_null($customer->email_verified_at),
                    'last_login' => $customer->last_login_at,
                    'start_date' => $customer->start_date,
                    'expiry_date' => $customer->expiry_date,
                    'created_at' => $customer->created_at,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $formattedCustomers
            ]);

        } catch (\Exception $e) {
            \Log::error('Error fetching archived customers data: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch archived customers data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get inactive customers data
     */
    public function getInactiveCustomersData()
    {
        try {
            // Get inactive customers from the database
            // Inactive users should have status 'deactive' AND NOT be email verified (meaning they never activated)
            $customers = DB::table('users')
                ->where('users.user_type', 'admin')
                ->whereNotNull('users.pharmacy_subscription_id')
                ->whereNull('users.email_verified_at')
                ->where('users.status', 'deactive')
                ->leftJoin('pharmacy_subscriptions', 'users.pharmacy_subscription_id', '=', 'pharmacy_subscriptions.id')
                ->select(
                    'users.id',
                    'users.name',
                    'users.email',
                    'users.phone',
                    'users.status',
                    'users.email_verified_at',
                    'users.last_login_at',
                    'users.created_at',
                    'users.total_credit',
                    'users.openai_cost',
                    'users.sms_cost',
                    'pharmacy_subscriptions.registration_number',
                    'pharmacy_subscriptions.pharmacy_name',
                    'pharmacy_subscriptions.status as subscription_status',
                    'pharmacy_subscriptions.start_date',
                    'pharmacy_subscriptions.expiry_date'
                )
                ->orderBy('users.created_at', 'desc')
                ->get();

            // Format the data for the frontend
            $formattedCustomers = $customers->map(function ($customer) {
                return [
                    'id' => $customer->id,
                    'registration_number' => $customer->registration_number ?? null,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                    'pharmacy_name' => $customer->pharmacy_name,
                    'credits' => $this->formatCredits($customer->total_credit),
                    'openai_cost' => $customer->openai_cost ?? 0,
                    'sms_cost' => $customer->sms_cost ?? 0,
                    'subscription_status' => $customer->subscription_status ?? 'N/A',
                    'status' => $customer->status,
                    'email_verified' => !is_null($customer->email_verified_at),
                    'last_login' => $customer->last_login_at,
                    'start_date' => $customer->start_date,
                    'expiry_date' => $customer->expiry_date,
                    'created_at' => $customer->created_at,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $formattedCustomers
            ]);

        } catch (\Exception $e) {
            \Log::error('Error fetching inactive customers data: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch inactive customers data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get frozen customers data
     */
    public function getFrozenCustomersData()
    {
        try {
            // Get frozen customers from the database
            $customers = DB::table('users')
                ->where('users.user_type', 'admin')
                ->whereNotNull('users.pharmacy_subscription_id')
                ->where('users.status', 'freeze')
                ->leftJoin('pharmacy_subscriptions', 'users.pharmacy_subscription_id', '=', 'pharmacy_subscriptions.id')
                ->select(
                    'users.id',
                    'users.name',
                    'users.email',
                    'users.phone',
                    'users.status',
                    'users.email_verified_at',
                    'users.last_login_at',
                    'users.created_at',
                    'users.total_credit',
                    'users.openai_cost',
                    'users.sms_cost',
                    'pharmacy_subscriptions.registration_number',
                    'pharmacy_subscriptions.pharmacy_name',
                    'pharmacy_subscriptions.status as subscription_status',
                    'pharmacy_subscriptions.start_date',
                    'pharmacy_subscriptions.expiry_date'
                )
                ->orderBy('users.created_at', 'desc')
                ->get();

            // Format the data for the frontend
            $formattedCustomers = $customers->map(function ($customer) {
                return [
                    'id' => $customer->id,
                    'registration_number' => $customer->registration_number ?? null,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                    'pharmacy_name' => $customer->pharmacy_name,
                    'credits' => $this->formatCredits($customer->total_credit),
                    'openai_cost' => $customer->openai_cost ?? 0,
                    'sms_cost' => $customer->sms_cost ?? 0,
                    'subscription_status' => $customer->subscription_status ?? 'N/A',
                    'status' => $customer->status,
                    'email_verified' => !is_null($customer->email_verified_at),
                    'last_login' => $customer->last_login_at,
                    'start_date' => $customer->start_date,
                    'expiry_date' => $customer->expiry_date,
                    'created_at' => $customer->created_at,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $formattedCustomers
            ]);

        } catch (\Exception $e) {
            \Log::error('Error fetching frozen customers data: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch frozen customers data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get individual customer data
     */
    public function getCustomerData($id)
    {
        try {
            // Get customer from the database
            $customer = DB::table('users')
                ->where('users.id', $id)
                ->where('users.user_type', 'admin')
                ->whereNotNull('users.pharmacy_subscription_id')
                ->leftJoin('pharmacy_subscriptions', 'users.pharmacy_subscription_id', '=', 'pharmacy_subscriptions.id')
                ->select(
                    'users.id',
                    'users.name',
                    'users.email',
                    'users.phone',
                    'users.status',
                    'users.email_verified_at',
                    'users.last_login_at',
                    'users.created_at',
                    'users.updated_at',
                    'users.total_credit',
                    'users.openai_cost',
                    'users.sms_cost',
                    'pharmacy_subscriptions.registration_number',
                    'pharmacy_subscriptions.pharmacy_name',
                    'pharmacy_subscriptions.status as subscription_status',
                    'pharmacy_subscriptions.start_date',
                    'pharmacy_subscriptions.expiry_date',
                    'pharmacy_subscriptions.superintendent_name',
                    'pharmacy_subscriptions.superintendent_email',
                    'pharmacy_subscriptions.superintendent_contact',
                    'pharmacy_subscriptions.pharmacy_address'
                )
                ->first();

            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer not found'
                ], 404);
            }

            // Get pharmacies from database (owned by this customer — drives CD Register scoping)
            $pharmacies = DB::table('pharmacies')
                ->leftJoin('users', 'pharmacies.id', '=', 'users.user_pharmacy')
                ->select(
                    'pharmacies.id',
                    'pharmacies.pharmacy_name',
                    'pharmacies.address',
                    'pharmacies.town',
                    'pharmacies.county',
                    'pharmacies.eir_code',
                    'pharmacies.simple_phone',
                    'pharmacies.website',
                    'pharmacies.email',
                    'pharmacies.status',
                    'pharmacies.created_at',
                    DB::raw('COUNT(users.id) as users_count')
                )
                ->where('pharmacies.created_by', $customer->id)
                ->groupBy(
                    'pharmacies.id',
                    'pharmacies.pharmacy_name',
                    'pharmacies.address',
                    'pharmacies.town',
                    'pharmacies.county',
                    'pharmacies.eir_code',
                    'pharmacies.simple_phone',
                    'pharmacies.website',
                    'pharmacies.email',
                    'pharmacies.status',
                    'pharmacies.created_at'
                )
                ->orderBy('pharmacies.created_at', 'desc')
                ->get();

            $pharmacyIds = $pharmacies->pluck('id')->map(fn ($id) => (int) $id)->all();
            $pharmacyNameMap = $pharmacies->pluck('pharmacy_name', 'id');

            $cdRegisterCounts = [];
            $cdActivityByPharmacy = [];
            if ($pharmacyIds !== [] && Schema::hasTable('cd_registers')) {
                $cdRegisterCounts = DB::table('cd_registers')
                    ->select('pharmacy_id', DB::raw('COUNT(*) as register_count'))
                    ->whereIn('pharmacy_id', $pharmacyIds)
                    ->groupBy('pharmacy_id')
                    ->pluck('register_count', 'pharmacy_id')
                    ->map(fn ($count) => (int) $count)
                    ->all();
            }
            if ($pharmacyIds !== [] && Schema::hasTable('cd_register_activity_logs')) {
                $cdActivityByPharmacy = DB::table('cd_register_activity_logs')
                    ->select(
                        'pharmacy_id',
                        DB::raw('COUNT(*) as activity_count'),
                        DB::raw('MAX(created_at) as last_activity_at')
                    )
                    ->whereIn('pharmacy_id', $pharmacyIds)
                    ->groupBy('pharmacy_id')
                    ->get()
                    ->keyBy('pharmacy_id')
                    ->map(fn ($row) => [
                        'activity_count' => (int) $row->activity_count,
                        'last_activity_at' => $row->last_activity_at,
                    ])
                    ->all();
            }

            $pharmacies = collect(
                \App\Support\CustomerCdIsolationSummary::enrichPharmacies(
                    $pharmacies,
                    $cdRegisterCounts,
                    $cdActivityByPharmacy
                )
            );

            $childAdminIds = DB::table('users')
                ->where('created_by', $customer->id)
                ->where('user_type', 'admin')
                ->pluck('id');

            $staffUsersQuery = DB::table('users')
                ->select(
                    'id',
                    'name',
                    'email',
                    'user_type',
                    'status',
                    'user_pharmacy',
                    'created_by',
                    'created_at',
                    'last_login_at'
                )
                ->where(function ($query) use ($customer) {
                    $query->where('id', $customer->id)
                        ->orWhere('created_by', $customer->id);
                });

            if ($childAdminIds->isNotEmpty()) {
                $staffUsersQuery->orWhereIn('created_by', $childAdminIds);
            }

            $staffUsers = $staffUsersQuery
                ->orderByRaw("CASE WHEN user_type = 'admin' THEN 0 ELSE 1 END")
                ->orderBy('name')
                ->get();

            $reliefAssignments = collect();
            if (Schema::hasTable('relief_pharmacist_pharmacies') && $staffUsers->isNotEmpty()) {
                $reliefAssignments = DB::table('relief_pharmacist_pharmacies')
                    ->join('pharmacies', 'relief_pharmacist_pharmacies.pharmacy_id', '=', 'pharmacies.id')
                    ->select(
                        'relief_pharmacist_pharmacies.user_id',
                        'relief_pharmacist_pharmacies.pharmacy_id',
                        'pharmacies.pharmacy_name'
                    )
                    ->whereIn('relief_pharmacist_pharmacies.user_id', $staffUsers->pluck('id'))
                    ->get()
                    ->groupBy('user_id');
            }

            $staffPharmacyAssignments = collect();
            if (Schema::hasTable('user_pharmacies') && $staffUsers->isNotEmpty()) {
                $staffPharmacyAssignments = DB::table('user_pharmacies')
                    ->join('pharmacies', 'user_pharmacies.pharmacy_id', '=', 'pharmacies.id')
                    ->select(
                        'user_pharmacies.user_id',
                        'user_pharmacies.pharmacy_id',
                        'pharmacies.pharmacy_name'
                    )
                    ->whereIn('user_pharmacies.user_id', $staffUsers->pluck('id'))
                    ->orderBy('pharmacies.pharmacy_name')
                    ->get()
                    ->groupBy('user_id');
            }

            $userRolesByUser = collect();
            if (Schema::hasTable('user_roles') && $staffUsers->isNotEmpty()) {
                $userRolesByUser = DB::table('user_roles')
                    ->select('user_id', 'user_type', 'is_primary')
                    ->whereIn('user_id', $staffUsers->pluck('id'))
                    ->orderByDesc('is_primary')
                    ->orderBy('user_type')
                    ->get()
                    ->groupBy('user_id');
            }

            $multiPharmacyTypes = ['dispensary', 'fos', 'locum_pharmacist'];

            $formattedStaff = $staffUsers->map(function ($user) use ($customer, $pharmacyIds, $pharmacyNameMap, $reliefAssignments, $staffPharmacyAssignments, $userRolesByUser, $multiPharmacyTypes) {
                $roleTypes = $userRolesByUser->get($user->id, collect())
                    ->pluck('user_type')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
                if ($roleTypes === [] && ! empty($user->user_type)) {
                    $roleTypes = [$user->user_type];
                }
                $role = collect($roleTypes)
                    ->map(fn ($type) => $this->formatUserRole($type))
                    ->implode(', ');
                $isAdmin = in_array('admin', $roleTypes, true) || $user->user_type === 'admin';
                $assignedPharmacyIds = [];
                $pharmacyNames = [];
                $pharmaciesDisplay = 'Not Assigned';
                $usesCrmReliefFallback = false;

                if ($isAdmin) {
                    $assignedPharmacyIds = $pharmacyIds;
                    $pharmacyNames = ['All'];
                    $pharmaciesDisplay = 'All';
                } elseif ($user->user_type === 'relief_pharmacist') {
                    $relief = \App\Support\StaffPharmacyAssignment::forReliefPharmacist(
                        $reliefAssignments->get($user->id, []),
                        $pharmacyIds,
                        $pharmacyNameMap
                    );
                    $assignedPharmacyIds = $relief['pharmacy_ids'];
                    $pharmacyNames = $relief['pharmacy_names'];
                    $pharmaciesDisplay = $relief['pharmacies_display'];
                    $usesCrmReliefFallback = $relief['uses_crm_relief_fallback'];
                } elseif (in_array($user->user_type, $multiPharmacyTypes, true)) {
                    $assigned = collect($staffPharmacyAssignments->get($user->id, []));
                    $assignedPharmacyIds = $assigned->pluck('pharmacy_id')->map(fn ($id) => (int) $id)->values()->all();
                    $pharmacyNames = $assigned->pluck('pharmacy_name')->values()->all();

                    if (empty($assignedPharmacyIds) && !empty($user->user_pharmacy) && isset($pharmacyNameMap[$user->user_pharmacy])) {
                        $assignedPharmacyIds = [(int) $user->user_pharmacy];
                        $pharmacyNames = [$pharmacyNameMap[$user->user_pharmacy]];
                    }

                    $pharmaciesDisplay = !empty($pharmacyNames) ? implode(', ', $pharmacyNames) : 'Not Assigned';
                } elseif (!empty($user->user_pharmacy) && isset($pharmacyNameMap[$user->user_pharmacy])) {
                    $assignedPharmacyIds = [(int) $user->user_pharmacy];
                    $pharmacyNames = [$pharmacyNameMap[$user->user_pharmacy]];
                    $pharmaciesDisplay = $pharmacyNameMap[$user->user_pharmacy];
                }

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $role,
                    'user_type' => $user->user_type,
                    'user_types' => $roleTypes,
                    'status' => $user->status,
                    'is_admin' => $isAdmin,
                    'is_super_admin' => (int) $user->id === (int) $customer->id,
                    'pharmacy_ids' => $assignedPharmacyIds,
                    'pharmacy_names' => $pharmacyNames,
                    'pharmacies_display' => $pharmaciesDisplay,
                    'uses_crm_relief_fallback' => $usesCrmReliefFallback,
                    'created_at' => $user->created_at,
                    'last_login_at' => $user->last_login_at,
                ];
            })->values();

            // Format the data for the frontend
            $formattedCustomer = [
                'id' => $customer->id,
                'registration_number' => $customer->registration_number ?? null,
                'name' => $customer->name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'pharmacy_name' => $customer->pharmacy_name,
                'credits' => $this->formatCredits($customer->total_credit),
                'openai_cost' => $customer->openai_cost ?? 0,
                'sms_cost' => $customer->sms_cost ?? 0,
                'subscription_status' => $customer->subscription_status ?? 'N/A',
                'status' => $customer->status,
                'email_verified' => !is_null($customer->email_verified_at),
                'last_login' => $customer->last_login_at,
                'start_date' => $customer->start_date,
                'expiry_date' => $customer->expiry_date,
                'created_at' => $customer->created_at,
                'updated_at' => $customer->updated_at ?? null,
                'superintendent_name' => $customer->superintendent_name ?? null,
                'superintendent_email' => $customer->superintendent_email ?? null,
                'superintendent_contact' => $customer->superintendent_contact ?? null,
                'pharmacy_address' => $customer->pharmacy_address ?? null,
                'pharmacies' => $pharmacies->values()->all(),
                'staff' => $formattedStaff,
                'isolation' => [
                    'customer_id' => (int) $customer->id,
                    'pharmacy_count' => $pharmacies->count(),
                    'staff_count' => $formattedStaff->count(),
                    'note' => \App\Support\CustomerCdIsolationSummary::investigationNote((int) $customer->id),
                ],
            ];

            return response()->json([
                'success' => true,
                'data' => $formattedCustomer
            ]);

        } catch (\Exception $e) {
            \Log::error('Error fetching customer data: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch customer data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Change customer status
     */
    public function changeCustomerStatus(Request $request)
    {
        try {
            $request->validate([
                'customer_id' => 'required|integer',
                'status' => 'required|string|in:active,deactive,freeze',
            ]);

            $customer = DB::table('users')
                ->where('id', $request->customer_id)
                ->where('user_type', 'admin')
                ->first();

            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer not found'
                ], 404);
            }

            DB::table('users')
                ->where('id', $request->customer_id)
                ->update(['status' => $request->status]);

            return response()->json([
                'success' => true,
                'message' => 'Customer status updated successfully'
            ]);

        } catch (\Exception $e) {
            \Log::error('Error updating customer status: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update customer status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add package plan to customer
     */
    public function addPackagePlan(Request $request, $customerId)
    {
        try {
            $request->validate([
                'total_credit' => 'required|numeric|min:0',
                'openai_cost' => 'required|numeric|min:0',
                'sms_cost' => 'required|numeric|min:0',
            ]);

            $customer = DB::table('users')
                ->where('id', $customerId)
                ->where('user_type', 'admin')
                ->first();

            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer not found'
                ], 404);
            }

            $balanceBefore = (float) ($customer->total_credit ?? 0);
            $balanceAfter = (float) $request->total_credit;

            DB::table('users')
                ->where('id', $customerId)
                ->update([
                    'total_credit' => $request->total_credit,
                    'openai_cost' => $request->openai_cost,
                    'sms_cost' => $request->sms_cost,
                    'updated_at' => now()
                ]);

            \App\Support\CreditUsageLogger::record(
                (int) $customerId,
                'manual_topup',
                $balanceAfter - $balanceBefore,
                $balanceBefore,
                $balanceAfter,
                ['reason' => 'add_package_plan']
            );

            return response()->json([
                'success' => true,
                'message' => 'Package plan added successfully'
            ]);

        } catch (\Exception $e) {
            \Log::error('Error adding package plan: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to add package plan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update package plan for customer
     */
    public function updatePackagePlan(Request $request, $customerId)
    {
        try {
            $request->validate([
                'total_credit' => 'required|numeric|min:0',
                'openai_cost' => 'required|numeric|min:0',
                'sms_cost' => 'required|numeric|min:0',
            ]);

            $customer = DB::table('users')
                ->where('id', $customerId)
                ->where('user_type', 'admin')
                ->first();

            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer not found'
                ], 404);
            }

            $balanceBefore = (float) ($customer->total_credit ?? 0);
            $balanceAfter = (float) $request->total_credit;

            DB::table('users')
                ->where('id', $customerId)
                ->update([
                    'total_credit' => $request->total_credit,
                    'openai_cost' => $request->openai_cost,
                    'sms_cost' => $request->sms_cost,
                    'updated_at' => now()
                ]);

            \App\Support\CreditUsageLogger::record(
                (int) $customerId,
                'manual_set',
                $balanceAfter - $balanceBefore,
                $balanceBefore,
                $balanceAfter,
                ['reason' => 'update_package_plan']
            );

            return response()->json([
                'success' => true,
                'message' => 'Package plan updated successfully'
            ]);

        } catch (\Exception $e) {
            \Log::error('Error updating package plan: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update package plan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Change subscription status
     */
    public function changeSubscriptionStatus(Request $request)
    {
        try {
            $request->validate([
                'customer_id' => 'required|integer',
                'status' => 'required|string|in:active,deactive,freeze',
            ]);

            $customer = DB::table('users')
                ->where('id', $request->customer_id)
                ->where('user_type', 'admin')
                ->first();

            if (!$customer) {
                return response()->json([
                    'success' => false,
                    'message' => 'Customer not found'
                ], 404);
            }

            // Update the subscription status in pharmacy_subscriptions table
            DB::table('pharmacy_subscriptions')
                ->where('id', $customer->pharmacy_subscription_id)
                ->update([
                    'status' => $request->status,
                    'updated_at' => now()
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Subscription status updated successfully'
            ]);

        } catch (\Exception $e) {
            \Log::error('Error updating subscription status: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update subscription status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function formatCredits(mixed $value): float
    {
        return round((float) ($value ?? 0), 2);
    }

    private function formatUserRole(?string $role): string
    {
        if (!$role) {
            return 'Unknown';
        }

        if ($role === 'fos') {
            return 'FOS';
        }

        return collect(explode('_', $role))
            ->map(fn ($part) => ucfirst($part))
            ->implode(' ');
    }

    private function onboardingRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'pharmacy_name' => ['required', 'string', 'max:255'],
            'pharmacy_address' => ['required', 'string', 'max:500'],
            'registration_number' => ['required', 'string', 'max:50', 'regex:/^[0-9]+$/'],
            'superintendent_name' => ['nullable', 'string', 'max:255'],
            'superintendent_contact' => ['required', 'string', 'regex:/^[1-9][0-9]{6,14}$/', 'max:15'],
            'superintendent_country_code' => ['required', 'string', Rule::in(['353', '44'])],
        ];
    }

    private function onboardingMessages(): array
    {
        return [
            'superintendent_contact.regex' => 'Phone number must start with 1-9 and contain 7-15 digits (no leading 0).',
            'registration_number.regex' => 'PSI registration number must contain digits only.',
        ];
    }
}
