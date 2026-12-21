<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Exceptions\AuthorizationException;
use App\Framework\Controller;
use App\Framework\Model;
use App\Framework\Request;
use App\Framework\Response;
use App\Framework\Validator;

final class ProfileController extends Controller
{
    public function show(): Response
    {
        return $this->view('dashboard', ['title' => 'Profile', 'profileMode' => true]);
    }

    public function update(Request $request): Response
    {
        $user = $this->user();
        if (!$user instanceof Model) {
            throw new AuthorizationException();
        }
        $data = Validator::make($request->all(), ['name' => 'required|string|min:2|max:100'])->validate();
        $user->fill(['name' => $data['name']])->save();
        $request->session()->flash('success', 'Your profile has been updated.');
        return $this->redirect('/profile');
    }
}
