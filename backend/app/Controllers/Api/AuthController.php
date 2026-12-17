<?php

namespace App\Controllers\Api;

use App\Models\RoleModel;
use App\Models\UserModel;
use App\Services\InteropJwt;

class AuthController extends ApiController
{
    public function register()
    {
        $input = $this->input();
        $rawName = $input['name'] ?? null;
        $rawEmail = $input['email'] ?? null;
        $rawPassword = $input['password'] ?? null;
        $name = is_string($rawName) ? trim($rawName) : '';
        $email = is_string($rawEmail) ? strtolower(trim($rawEmail)) : '';
        $password = is_string($rawPassword) ? $rawPassword : '';
        $errors = [];

        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'Name is required and must be 100 characters or fewer.';
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors['email'] = 'Enter a valid email address (maximum 190 characters).';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors['password'] = 'Password must contain between 8 and 72 characters.';
        }
        if ($errors !== []) {
            return $this->failure('Validation failed.', 422, $errors);
        }

        $users = new UserModel();
        if ($users->where('email', $email)->first() !== null) {
            return $this->failure('An account with this email already exists.', 422, ['email' => 'Email is already registered.']);
        }

        $userRole = (new RoleModel())->where('name', 'user')->first();
        if ($userRole === null) {
            return $this->failure('Roles are not seeded. Run the database seeder first.', 500);
        }

        $id = $users->insert([
            'name' => $name,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'role_id' => (int) $userRole['id'],
        ], true);

        if ($id === false) {
            return $this->failure('Account could not be created.', 500, $users->errors());
        }

        return $this->success([
            'user' => ['id' => (int) $id, 'name' => $name, 'email' => $email, 'role' => 'user'],
        ], 201, null, 'Registration successful. Please log in.');
    }

    public function login()
    {
        $input = $this->input();
        $rawEmail = $input['email'] ?? null;
        $rawPassword = $input['password'] ?? null;
        $email = is_string($rawEmail) ? strtolower(trim($rawEmail)) : '';
        $password = is_string($rawPassword) ? $rawPassword : '';

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            return $this->failure('Email and password are required.', 422);
        }

        $user = (new UserModel())
            ->select('users.id, users.name, users.email, users.password_hash, roles.name AS role')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.email', $email)
            ->first();

        if ($user === null || ! password_verify($password, $user['password_hash'])) {
            return $this->failure('Invalid email or password.', 401);
        }

        session()->regenerate(true);
        // Rotate the session-bound CSRF token after privilege elevation.
        session()->set('api_csrf_token', bin2hex(random_bytes(32)));
        session()->set('user_id', (int) $user['id']);
        $publicUser = [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        session()->set('auth_user', $publicUser);

        $data = ['user' => $publicUser];
        $interopToken = InteropJwt::issue($publicUser);
        if ($interopToken !== null) {
            $data['interop_token'] = $interopToken;
            $data['interop_token_expires_in'] = (int) env('BONUS_JWT_TTL', 900);
        }

        return $this->success($data, 200, null, 'Login successful.');
    }

    public function me()
    {
        $user = $this->currentUser();
        return $this->success(['user' => $user]);
    }

    public function logout()
    {
        session()->remove(['user_id', 'auth_user', 'api_csrf_token']);
        session()->destroy();
        return $this->success(null, 200, null, 'Logged out successfully.');
    }
}
