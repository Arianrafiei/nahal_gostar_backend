<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Standard API response.
     */
    private function apiResponse(
        mixed $data = null,
        string $message = 'عملیات با موفقیت انجام شد.',
        int $status = 200
    ) {
        return ApiResponse::success(
            $data,
            $message,
            $status
        );
    }

    /**
     * Display all users.
     */
    public function index(Request $request)
    {
        $users = User::query()
            ->select([
                'id',
                'username',
                'name',
                'family',
                'email',
                'phone',
                'is_active',
            ])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');

                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('family', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($request->has('is_active'), function ($query) use ($request) {
                $query->where('is_active', $request->boolean('is_active'));
            })
            ->latest()
            ->paginate(15);

        $data = [
            'users' => $users->items(),

            'pagination' => [
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
                'last_page' => $users->lastPage(),
            ],
        ];

        return $this->apiResponse(
            $data,
            'لیست کاربران دریافت شد.'
        );
    }


    /**
     * Store a new user.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'family' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
            ],
            'phone' => [
                'nullable',
                'string',
                'max:20',
            ],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'alpha_dash',
                'unique:users,username',
            ],
            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        return $this->apiResponse(
            $user,
            'کاربر با موفقیت ایجاد شد.',
            201
        );
    }

    /**
     * Display a specific user.
     */
    public function show(string $id)
    {
        $user = User::findOrFail($id);

        return $this->apiResponse(
            $user,
            'اطلاعات کاربر با موفقیت دریافت شد.'
        );
    }

    /**
     * Update an existing user.
     */
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],
            'family' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'username' => [
                'sometimes',
                'required',
                'string',
                'min:3',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'password' => [
                'sometimes',
                'nullable',
                'string',
                'min:8',
            ],
            'phone' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
            ],
            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        // Hash password only when a new password is provided.
        if (empty($validated['password'])) {
            unset($validated['password']);
        } else {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return $this->apiResponse(
            $user->fresh(),
            'اطلاعات کاربر با موفقیت ویرایش شد.'
        );
    }

    /**
     * Soft delete a user.
     */
    public function destroy(string $id)
    {
        $user = User::findOrFail($id);

        $user->delete();

        return $this->apiResponse(
            null,
            'کاربر با موفقیت حذف شد.'
        );
    }

    /**
     * Display deleted users.
     */
    public function trashed()
    {
        $users = User::onlyTrashed()
            ->latest('deleted_at')
            ->paginate(15);

        return $this->apiResponse(
            $users,
            'لیست کاربران حذف‌شده دریافت شد.'
        );
    }

    /**
     * Restore a deleted user.
     */
    public function restore(string $id)
    {
        $user = User::onlyTrashed()->findOrFail($id);

        $user->restore();

        return $this->apiResponse(
            $user->fresh(),
            'کاربر با موفقیت بازیابی شد.'
        );
    }

    /**
     * Permanently delete a user.
     */
    public function forceDestroy(string $id)
    {
        $user = User::onlyTrashed()->findOrFail($id);

        $user->forceDelete();

        return $this->apiResponse(
            null,
            'کاربر برای همیشه حذف شد.'
        );
    }
}