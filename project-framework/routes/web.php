<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\ProfileController;
use App\Framework\Response;
use App\Middlewares\AuthMiddleware;
use App\Middlewares\GuestMiddleware;
use App\Middlewares\RateLimitMiddleware;

$router->get('/', function (): Response {
    return Response::redirect('/dashboard');
})->name('home');
$router->get('/login', [AuthController::class, 'showLogin'])->middleware(GuestMiddleware::class)->name('login');
$router->post('/login', [AuthController::class, 'login'])->middleware([GuestMiddleware::class, RateLimitMiddleware::class])->name('login.attempt');
$router->get('/register', [AuthController::class, 'showRegister'])->middleware(GuestMiddleware::class)->name('register');
$router->post('/register', [AuthController::class, 'register'])->middleware([GuestMiddleware::class, RateLimitMiddleware::class])->name('register.create');
$router->post('/logout', [AuthController::class, 'logout'])->middleware(AuthMiddleware::class)->name('logout');
$router->get('/dashboard', [DashboardController::class, 'index'])->middleware(AuthMiddleware::class)->name('dashboard');
$router->get('/profile', [ProfileController::class, 'show'])->middleware(AuthMiddleware::class)->name('profile');
$router->patch('/profile', [ProfileController::class, 'update'])->middleware(AuthMiddleware::class)->name('profile.update');
