<?php

namespace Illuminate\Support\Facades;

class Config
{
    private static $items = [];

    public static function set($key, $value)
    {
        static::setByPath(static::$items, explode('.', $key), $value);
    }

    public static function get($key, $default = null)
    {
        $found = false;
        $value = static::getByPath(static::$items, explode('.', $key), $found);
        return $found ? $value : $default;
    }

    private static function setByPath(&$array, array $path, $value)
    {
        $current = &$array;
        foreach ($path as $segment) {
            if (!isset($current[$segment]) || !is_array($current[$segment])) {
                $current[$segment] = [];
            }
            $current = &$current[$segment];
        }
        $current = $value;
    }

    private static function getByPath($array, array $path, &$found)
    {
        $found = true;
        $current = $array;
        foreach ($path as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                $found = false;
                return null;
            }
            $current = $current[$segment];
        }
        return $current;
    }
}
