<?php

declare(strict_types=1);

namespace App\Framework;

abstract class Controller
{
    public function __construct(protected Container $container)
    {
    }

    protected function view(string $view, array $data = []): Response
    {
        $session = $this->container->make(SessionManager::class);
        $auth = $this->container->make(AuthManager::class);
        $defaults = [
            'title' => 'Project Framework',
            'user' => $auth->user(),
            'csrf_token' => $session->token(),
            'old' => $session->getOld(),
            'errors' => $session->getFlash('errors', []),
            'success' => $session->getFlash('success'),
        ];
        $content = $this->container->make(View::class)->render($view, array_merge($defaults, $data));
        return new Response($content);
    }

    protected function redirect(string $url): Response
    {
        return Response::redirect($url);
    }

    protected function json(mixed $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function auth(): AuthManager
    {
        return $this->container->make(AuthManager::class);
    }

    protected function user(): ?Model
    {
        return $this->auth()->user();
    }
}
