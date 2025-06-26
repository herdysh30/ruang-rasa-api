<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use OpenApi\Annotations as OA;

/**
 * @OA\Tag(
 * name="Authentication",
 * description="API Endpoints for User Authentication (Register, Login, Logout)"
 * )
 */
class AuthController extends Controller
{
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
     * @OA\Property(property="user", ref="#/components/schemas/UserAuthResponse"),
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
     * @OA\Property(property="user", ref="#/components/schemas/UserAuthResponse"),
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
     * @OA\Property(property="user", ref="#/components/schemas/UserAuthResponse")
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
}
