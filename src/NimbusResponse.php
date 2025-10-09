<?php

namespace Nimbus\Laravel;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class NimbusResponse implements Responsable
{
    public function __construct(
        private string $component,
        private mixed $data,
        private string $source = 'local',
        private array $meta = []
    ) {}

    public function toResponse($request)
    {
        // API request (JSON)
        if ($request->wantsJson() || $request->header('X-Nimbus-Mode') === 'data') {
            return new JsonResponse([
                'component' => $this->component,
                'props' => $this->data,
                'source' => $this->source,
                'meta' => $this->meta,
            ]);
        }

        // SSR HTML request from another Nimbus app
        if ($request->header('X-Nimbus-Mode') === 'snapshot' && $this->source === 'remote') {
            return new Response($this->data, 200, [
                'Content-Type' => 'text/html+nimbus; charset=utf-8',
            ]);
        }

        // Remote content for browser: render in RemotePage with Inertia
        if ($this->source === 'remote' && function_exists('inertia')) {
            // Return the Inertia response directly
            $inertiaResponse = inertia('RemotePage', [
                'remoteHtml' => is_string($this->data) ? $this->data : '',
                'remoteError' => $this->meta['error'] ?? null,
                'component' => $this->component,
            ]);
            
            // Convert to HTTP response via Inertia's own toResponse
            return $inertiaResponse->toResponse($request);
        }

        // Local component: use Inertia
        if ($this->source === 'local' && function_exists('inertia')) {
            $inertiaResponse = inertia($this->component, is_array($this->data) ? $this->data : ['data' => $this->data]);
            return $inertiaResponse->toResponse($request);
        }

        // Fallback: plain response
        return new Response(is_string($this->data) ? $this->data : json_encode($this->data));
    }

    public function getData(): mixed
    {
        return $this->data;
    }

    public function getComponent(): string
    {
        return $this->component;
    }

    public function getSource(): string
    {
        return $this->source;
    }
}
