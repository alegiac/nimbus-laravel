<?php

namespace Nimbus\Laravel;

class ProviderRegistry
{
    private array $providers;

    public function __construct(array $providers)
    {
        $this->providers = $providers;
    }

    public function get(string $name): ?array
    {
        return $this->providers[$name] ?? null;
    }

    public function all(): array
    {
        return $this->providers;
    }

    public function register(string $name, array $config): void
    {
        $this->providers[$name] = array_merge([
            'url' => null,
            'jwks_url' => null,
            'version' => null,
            'timeout' => 5000,
            'verify_ssl' => true,
        ], $config);
    }

    public function resolve(string $component): ?array
    {
        // Parse "B::Customers/List" -> provider="B", component="Customers/List"
        if (!str_contains($component, '::')) {
            return null; // Local component
        }

        [$provider, $path] = explode('::', $component, 2);
        
        $config = $this->get($provider);
        if (!$config) {
            throw new \RuntimeException("Provider '{$provider}' not registered in Nimbus config");
        }

        return [
            'provider' => $provider,
            'component' => $path,
            'config' => $config,
        ];
    }
}

