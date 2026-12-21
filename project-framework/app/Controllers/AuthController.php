<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Framework\Controller;
use App\Framework\Response;
use App\Models\User;
use App\Requests\LoginRequest;
use App\Requests\RegisterRequest;
use App\Exceptions\ValidationException;
use PDOException;

final class AuthController extends Controller
{
    public function showLogin(): Response
    {
        return $this->view('login', ['title' => 'Login']);
    }

    public function login(LoginRequest $request): Response
    {
        $credentials = $request->validate();
        $authenticated = $this->auth()->attempt($credentials, $request->boolean('remember'));
        if (!$authenticated) {
            throw new ValidationException(['email' => ['These credentials do not match our records.']]);
        }

        return $this->redirect('/dashboard');
    }

    public function showRegister(): Response
    {
        return $this->view('register', ['title' => 'Create an account']);
    }

    public function register(RegisterRequest $request): Response
    {
        $data = $request->validate();
        try {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => password_hash($data['password'], PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() === '23000') {
                throw new ValidationException(['email' => ['This email address is already registered.']], previous: $exception);
            }
            throw $exception;
        }

        $this->auth()->login($user);
        return $this->redirect('/dashboard');
    }

    public function logout(): Response
    {
        $this->auth()->logout();
        return $this->redirect('/login');
    }
}
