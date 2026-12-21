<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceUser;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'locale' => ['sometimes', 'string', 'max:8'],
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password_hash' => Hash::make($data['password']),
                'locale' => $data['locale'] ?? 'bn',
            ]);

            $workspace = Workspace::create([
                'name' => $data['name']."'s workspace",
                'slug' => $this->uniqueWorkspaceSlug($data['name']),
                'owner_id' => $user->id,
                'settings_json' => [],
            ]);

            WorkspaceUser::create([
                'workspace_id' => $workspace->id,
                'user_id' => $user->id,
                'role' => 'owner',
                'joined_at' => now(),
            ]);

            return $user;
        });

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        Auth::forgetGuards();

        return $this->created([
            'user' => $this->userResource($user),
            'workspaces' => $this->workspaces($user),
        ]);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('web')->attempt($credentials, true)) {
            app(AuditLogger::class)->record($request, 'auth.login.failed', 'user', null, null, [
                'email' => $credentials['email'],
            ]);

            return $this->apiError('unauthenticated', 'Invalid credentials', 401);
        }

        $user = Auth::guard('web')->user();
        $user->forceFill(['last_login_at' => now()])->save();
        $request->session()->regenerate();
        Auth::forgetGuards();

        return $this->success([
            'user' => $this->userResource($user),
            'workspaces' => $this->workspaces($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Auth::forgetGuards();

        return $this->noContent();
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->success([
            'user' => $this->userResource($user),
            'workspaces' => $this->workspaces($user),
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink($request->only('email'));

        return $this->accepted(['accepted' => true]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password_hash' => Hash::make($password)])->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return $this->apiError('validation_failed', 'Password reset failed', 422, [
                ['field' => 'token', 'messages' => [__($status)]],
            ]);
        }

        return $this->success(['reset' => true]);
    }

    private function workspaces(User $user): array
    {
        return $user->workspaces()->withPivot('role')->get()
            ->map(fn (Workspace $workspace) => $this->workspaceResource($workspace, $user))
            ->all();
    }

    private function uniqueWorkspaceSlug(string $name): string
    {
        $base = $this->slug($name);
        $slug = $base;
        $suffix = 2;

        while (Workspace::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return Str::limit($slug, 80, '');
    }
}
