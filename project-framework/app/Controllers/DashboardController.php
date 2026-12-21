<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Framework\Controller;
use App\Framework\Response;

final class DashboardController extends Controller
{
    public function index(): Response
    {
        return $this->view('dashboard', ['title' => 'Dashboard']);
    }
}
