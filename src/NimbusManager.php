<?php

namespace Nimbus\Laravel;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class NimbusManager
{
    public function __construct(
        private $app
    ) {}

    /**
     * Render a component (local or remote)
     */
    public function render(string $component, array $props = [], array $options = []): NimbusResponse
    {
        $registry = $this->app->make(ProviderRegistry::class);
        $resolved = $registry->resolve($component);

        // Local component (normal Inertia-like behavior)
        if (!$resolved) {
            return new NimbusResponse($component, $props, 'local');
        }

        // Remote component
        return $this->renderRemote($resolved, $props, $options);
    }

    /**
     * Render remote component from provider
     */
    private function renderRemote(array $resolved, array $props, array $options): NimbusResponse
    {
        $jwtManager = $this->app->make(JwtManager::class);
        $config = $resolved['config'];
        $component = $resolved['component'];
        $provider = $resolved['provider'];

        $mode = $options['mode'] ?? 'snapshot';
        $url = rtrim($config['url'], '/') . '/nimbus/components/' . $component;

        // Generate JWT for cross-app auth
        $token = $jwtManager->forResource($provider, $component, 'read');

        // Cache key
        $cacheKey = "nimbus:{$provider}:{$component}:" . md5(json_encode($props));

        if (config('nimbus.cache.enabled') && $cached = Cache::get($cacheKey)) {
            return new NimbusResponse($component, $cached['data'], 'remote', $cached);
        }

        // Fetch from remote provider
        $response = Http::withoutVerifying()
            ->timeout($config['timeout'] / 1000)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept' => $mode === 'data' ? 'application/vnd.nimbus+json' : 'text/html+nimbus',
                'X-Nimbus-Component' => $component,
                'X-Nimbus-Mode' => $mode,
                'X-Nimbus-Version' => $config['version'] ?? '',
            ])
            ->get($url, array_merge(['mode' => $mode], $props));

        if (!$response->successful()) {
            logger()->error('Nimbus remote fetch failed', [
                'provider' => $provider,
                'component' => $component,
                'status' => $response->status(),
            ]);
            
            // Fallback
            return new NimbusResponse($component, [], 'error', [
                'error' => $response->status() . ' ' . $response->reason(),
            ]);
        }

        $data = $mode === 'data' ? $response->json() : $response->body();

        // Cache response
        if (config('nimbus.cache.enabled')) {
            $ttl = config('nimbus.cache.ttl');
            Cache::put($cacheKey, ['data' => $data, 'fetched_at' => now()], $ttl);
        }

        return new NimbusResponse($component, $data, 'remote');
    }

    /**
     * CRUD: Store resource in remote provider
     */
    public function store(string $resource, array $data): array
    {
        return $this->crudAction($resource, 'store', $data);
    }

    /**
     * CRUD: Update resource in remote provider
     */
    public function update(string $resource, mixed $id, array $data): array
    {
        return $this->crudAction($resource, 'update', $data, $id);
    }

    /**
     * CRUD: Delete resource in remote provider
     */
    public function destroy(string $resource, mixed $id): array
    {
        return $this->crudAction($resource, 'destroy', [], $id);
    }

    /**
     * Execute CRUD action on remote provider
     */
    private function crudAction(string $resource, string $action, array $data = [], mixed $id = null): array
    {
        $registry = $this->app->make(ProviderRegistry::class);
        $jwtManager = $this->app->make(JwtManager::class);
        
        $resolved = $registry->resolve($resource);
        if (!$resolved) {
            throw new \RuntimeException("Resource '{$resource}' is not a remote component");
        }

        $config = $resolved['config'];
        $provider = $resolved['provider'];
        $path = $resolved['component'];

        // Generate JWT with write scope
        $token = $jwtManager->forResource($provider, $path, 'write');

        // Build URL
        $baseUrl = rtrim($config['url'], '/') . '/nimbus/resources/' . $path;
        $url = $id ? "{$baseUrl}/{$id}" : $baseUrl;

        // HTTP method mapping
        $method = match($action) {
            'store' => 'post',
            'update' => 'patch',
            'destroy' => 'delete',
            default => 'get',
        };

        $response = Http::withoutVerifying()
            ->timeout($config['timeout'] / 1000)
            ->withHeaders([
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
                'X-Nimbus-Action' => $action,
            ])
            ->$method($url, $data);

        if (!$response->successful()) {
            return [
                'success' => false,
                'errors' => $response->json('errors', []),
                'message' => $response->json('message', 'CRUD action failed'),
            ];
        }

        return [
            'success' => true,
            'data' => $response->json('data'),
            'message' => $response->json('message'),
        ];
    }
}

