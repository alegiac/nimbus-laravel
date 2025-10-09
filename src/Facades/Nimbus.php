<?php
namespace Nimbus\Laravel\Facades;
use Illuminate\Support\Facades\Facade;
class Nimbus extends Facade {
    protected static function getFacadeAccessor() { return \Nimbus\Laravel\NimbusManager::class; }
}
