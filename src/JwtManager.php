<?php

namespace Nimbus\Laravel;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Support\Facades\Auth;

class JwtManager
{
    public function __construct(
        private array $config
    ) {}

    /**
     * Generate JWT token for cross-app authentication
     */
    public function generate(array $claims = []): string
    {
        $user = Auth::user();
        
        $payload = array_merge([
            'iss' => $this->config['issuer'],
            'iat' => time(),
            'exp' => time() + $this->config['ttl'],
            'sub' => $user?->id,
            'email' => $user?->email,
            'scopes' => ['read', 'write'], // Default scopes
        ], $claims);

        return JWT::encode($payload, $this->config['secret'], $this->config['algo']);
    }

    /**
     * Verify and decode JWT token
     */
    public function verify(string $token): ?object
    {
        try {
            JWT::$leeway = $this->config['leeway'];
            return JWT::decode($token, new Key($this->config['secret'], $this->config['algo']));
        } catch (\Exception $e) {
            logger()->warning('JWT verification failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Check if token has specific scope
     */
    public function hasScope(object $payload, string $scope): bool
    {
        return in_array($scope, $payload->scopes ?? []);
    }

    /**
     * Generate token for specific resource action
     */
    public function forResource(string $provider, string $resource, string $action = 'read'): string
    {
        return $this->generate([
            'aud' => $provider,
            'resource' => $resource,
            'action' => $action,
            'scopes' => [$action],
        ]);
    }
}

