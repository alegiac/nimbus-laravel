<?php

if (!function_exists('nimbus')) {
    function nimbus(string $component, array $props = [], array $options = []) {
        return app(\Nimbus\Laravel\NimbusManager::class)->render($component, $props, $options);
    }
}

if (!function_exists('nimbus_token')) {
    function nimbus_token(array $claims = []): string {
        return app(\Nimbus\Laravel\JwtManager::class)->generate($claims);
    }
}
