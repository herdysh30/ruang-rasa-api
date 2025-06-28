<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Journal;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use OpenApi\Annotations as OA;
use Mews\Purifier\Facades\Purifier;

/**
 * @OA\Tag(
 * name="Authentication",
 * description="API Endpoints for User Authentication (Register, Login, Logout)"
 * )
 */
class AuthController extends Controller
{

    use AuthorizesRequests;

    public function statusCheck()
    {
        return response()->json([
            'status' => 'success',
            'message' => 'API is running smoothly!',
            'timestamp' => now()->toDateTimeString(), // Waktu saat ini
            'environment' => config('app.env'), // Lingkungan (local/production)
            'app_url' => config('app.url'), // URL aplikasi dari config
        ], Response::HTTP_OK);
    }
    /**
     * @OA\Post(
     * path="/register",
     * operationId="registerUser",
     * tags={"Authentication"},
     * summary="Register a new user",
     * description="Registers a new user with a username, email, and password. An avatar_url can be provided or a default will be assigned. The user role is set to 'user' by default.",
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * required={"username","email","password","password_confirmation"},
     * @OA\Property(property="username", type="string", example="john_doe"),
     * @OA\Property(property="email", type="string", format="email", example="john.doe@example.com"),
     * @OA\Property(property="password", type="string", format="password", example="password"),
     * @OA\Property(property="password_confirmation", type="string", format="password", example="password"),
     * @OA\Property(property="avatar_url", type="string", nullable=true, example="https:\/\/api.dicebear.com\/8.x\/pixel-art\/svg?seed=john_doe", description="Optional URL for user's avatar."),
     * )
     * ),
     * @OA\Response(
     * response=201,
     * description="User registered successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="User registered successfully!"),
     * @OA\Property(property="user", ref="#/components/schemas/User"),
     * )
     * ),
     * @OA\Response(
     * response=422,
     * description="Validation error",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="The given data was invalid."),
     * @OA\Property(property="errors", type="object")
     * )
     * )
     * )
     */
    public function register(Request $request)
    {
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'], 
            'username' => ['required', 'string', 'max:255', 'unique:users'],
            'avatar_url' => ['nullable', 'url', 'max:255'],
        ]);

        $user = User::create([
            'username' => $request->username,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'avatar_url' => $request->avatar_url ?? 'default_avatar.png',
            'role' => 'user',
            'email_verified_at' => null,
            'verification_token' => null,
            'verification_token_expires_at' => null,
        ]);

        return response()->json([
            'message' => 'User registered successfully!',
            'user' => $user->only(['id', 'username', 'email', 'avatar_url']), 
            
        ], 201);
    }

    /**
     * @OA\Post(
     * path="/login",
     * operationId="loginUser",
     * tags={"Authentication"},
     * summary="Log in an existing user",
     * description="Authenticates a user with email and password, returning user details and an API token for subsequent requests.",
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * required={"email","password"},
     * @OA\Property(property="email", type="string", format="email", example="john.doe@example.com"),
     * @OA\Property(property="password", type="string", format="password", example="password"),
     * )
     * ),
     * @OA\Response(
     * response=200,
     * description="Login successful",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Login successful!"),
     * @OA\Property(property="user", ref="#/components/schemas/User"),
     * @OA\Property(property="token", type="string", example="7|D3O19Kc4B4REqbOkR1LVl8Lmk2jxbFOqLDIg43Tm5a34636b", description="Authentication token for API requests.")
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthorized",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="The provided credentials do not match our records.")
     * )
     * ),
     * @OA\Response(
     * response=422,
     * description="Validation error",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="The given data was invalid."),
     * @OA\Property(property="errors", type="object")
     * )
     * )
     * )
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($request->only('email', 'password'))) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match our records.'],
            ]);
        }

        $user = $request->user();

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful!',
            'user' => $user->only(['id', 'username', 'email', 'avatar_url']),
            'token' => $token,
        ], 200);
    }

    /**
     * @OA\Post(
     * path="/logout",
     * operationId="logoutUser",
     * tags={"Authentication"},
     * summary="Log out the authenticated user",
     * description="Invalidates the current session/API token, effectively logging out the user.",
     * security={{"bearerAuth": {}}}, 
     * @OA\Response(
     * response=200,
     * description="Logged out successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Logged out successfully!")
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda harus login untuk mengakses ini.")
     * )
     * )
     * )
     */
    public function logout(Request $request)
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logged out successfully!'], 200);
    }

    /**
     * @OA\Get(
     * path="/user",
     * operationId="getAuthenticatedUser",
     * tags={"Authentication"},
     * summary="Get details of the authenticated user",
     * description="Retrieves the profile information for the currently authenticated user.",
     * security={{"bearerAuth": {}}}, 
     * @OA\Response(
     * response=200,
     * description="Successful operation",
     * @OA\JsonContent(
     * @OA\Property(property="user", ref="#/components/schemas/User")
     * )
     * ),
     * @OA\Response(
     * response=401,
     * description="Unauthenticated",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda harus login untuk mengakses ini.")
     * )
     * )
     * )
     */
    public function user(Request $request)
    {
        return response()->json([
            'user' => $request->user()->only(['id', 'username', 'email', 'avatar_url']),
        ], 200);
    }

    /**
     * Update the authenticated user's profile information.
     *
     * @OA\Put(
     * path="/user/profile",
     * operationId="updateUserProfile",
     * tags={"Users"},
     * summary="Update authenticated user's profile",
     * description="Allows the logged-in user to update their username (if not generated randomly) and avatar URL. If username is changed via this endpoint, username_change_count is not affected unless generated via /user/generate-username.",
     * security={{"bearerAuth": {}}},
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * @OA\Property(property="username", type="string", nullable=true, description="New username. Must be unique.", example="new_user_name"),
     * @OA\Property(property="avatar_url", type="string", nullable=true, format="url", description="New avatar URL (e.g., from Dicebear).", example="https://api.dicebear.com/8.x/pixel-art/svg?seed=new")
     * )
     * ),
     * @OA\Response(response=200, description="Profile updated successfully", @OA\JsonContent(ref="#/components/schemas/User")),
     * @OA\Response(response=401, description="Unauthenticated"),
     * @OA\Response(response=403, description="Forbidden (not authorized)",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda tidak memiliki izin untuk mengubah profil pengguna ini.")
     * )
     * ),
     * @OA\Response(response=422, description="Validation error")
     * )
     */
    public function updateProfile(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $this->authorize('update', $user);

        $request->validate([
            'username' => ['sometimes', 'string', 'max:255', 'unique:users,username,' . $user->id],
            'avatar_url' => ['nullable', 'url', 'max:255'],
        ]);

        $updateData = [];
        if ($request->has('username')) {
            $updateData['username'] = Purifier::clean($request->username);
        }
        if ($request->has('avatar_url')) {
            $updateData['avatar_url'] = Purifier::clean($request->avatar_url);
        }

        $user->update($updateData);

        return response()->json([
            'message' => 'Profile updated successfully!',
            'user' => $user->only(['id', 'username', 'email', 'avatar_url', 'role']),
        ], Response::HTTP_OK);
    }

    /**
     * Generate a new random username for the authenticated user (1 free change).
     *
     * @OA\Post(
     * path="/user/generate-username",
     * operationId="generateNewUsername",
     * tags={"Users"},
     * summary="Generate a new random username (1 free change)",
     * description="Allows the logged-in user to generate a new random username. This feature is free once. Subsequent changes require payment (not implemented yet). Increments username_change_count.",
     * security={{"bearerAuth": {}}},
     * @OA\Response(response=200, description="Username generated successfully", @OA\JsonContent(ref="#/components/schemas/User")),
     * @OA\Response(response=401, description="Unauthenticated"),
     * @OA\Response(response=403, description="Forbidden (Free change limit reached or not authorized)", 
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda telah mencapai batas maksimal ganti username gratis. Fitur ini selanjutnya berbayar.")
     * )
     * )
     * )
     */
    public function generateNewUsername(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $this->authorize('generateNewUsername', $user);

        $freeChangeLimit = 1;
        if ($user->username_change_count >= $freeChangeLimit) {
            // Implementasi pembayaran di sini jika sudah ada
            return response()->json(
                ['message' => 'Anda telah mencapai batas maksimal ganti username gratis. Fitur ini selanjutnya berbayar.'],
                Response::HTTP_FORBIDDEN
            );
        }

        // Generate username baru (simulasi Dicebear, tapi di backend)
        $newUsernameSeed = uniqid(); // Contoh seed unik
        $newRandomUsername = 'Anon-' . substr(md5($newUsernameSeed), 0, 8); // Contoh format username

        // Pastikan username yang digenerate unik
        $i = 0;
        while (User::where('username', $newRandomUsername)->exists()) {
            $newRandomUsername = 'Anon-' . substr(md5(uniqid() . $i++), 0, 8);
        }

        $user->username = $newRandomUsername;
        $user->increment('username_change_count');
        $user->save();

        return response()->json([
            'message' => 'Username generated successfully!',
            'user' => $user->only(['id', 'username', 'email', 'avatar_url', 'role', 'username_change_count']),
        ], Response::HTTP_OK);
    }

    /**
     * Change the authenticated user's password.
     *
     * @OA\Put(
     * path="/user/password",
     * operationId="changeUserPassword",
     * tags={"Users"},
     * summary="Change authenticated user's password",
     * description="Allows the logged-in user to change their password. Requires verification of the current password and new password confirmation.",
     * security={{"bearerAuth": {}}},
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * @OA\Property(property="current_password", type="string", format="password", description="User's current password."),
     * @OA\Property(property="password", type="string", format="password", minLength=8, description="User's new password."),
     * @OA\Property(property="password_confirmation", type="string", format="password", minLength=8, description="Confirmation of the new password. Must match 'password' field.")
     * )
     * ),
     * @OA\Response(response=200, description="Password changed successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Password changed successfully!")
     * )
     * ),
     * @OA\Response(response=401, description="Unauthenticated"),
     * @OA\Response(response=403, description="Forbidden (not authorized)",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Anda tidak memiliki izin untuk mengubah kata sandi pengguna ini.")
     * )
     * ),
     * @OA\Response(response=422, description="Validation error",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="The given data was invalid."),
     * @OA\Property(property="errors", type="object")
     * )
     * )
     * )
     */
    public function changePassword(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $this->authorize('update', $user); 

        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'], // 'confirmed' butuh password_confirmation
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Kata sandi saat ini tidak cocok.'],
            ]);
        }

        // Perbarui kata sandi
        $user->forceFill([
            'password' => Hash::make($request->password),
        ])->save();

        return response()->json(['message' => 'Password changed successfully!'], Response::HTTP_OK);
    }
}
