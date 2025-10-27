<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Settings extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'category',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Get a setting value by key
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        $cacheKey = 'setting:' . $key;
        
        return Cache::remember($cacheKey, 3600, function () use ($key, $default) {
            $setting = self::where('key', $key)->where('is_active', true)->first();
            
            if (!$setting) {
                return $default;
            }
            
            return self::castValue($setting->value, $setting->type);
        });
    }

    /**
     * Set a setting value
     *
     * @param string $key
     * @param mixed $value
     * @param string $type
     * @param string $category
     * @param string $description
     * @return self
     */
    public static function set(string $key, $value, string $type = 'string', string $category = 'general', string $description = null)
    {
        $cacheKey = 'setting:' . $key;
        
        $setting = self::updateOrCreate(
            ['key' => $key],
            [
                'value' => self::prepareValue($value, $type),
                'type' => $type,
                'category' => $category,
                'description' => $description,
                'is_active' => true,
            ]
        );
        
        Cache::forget($cacheKey);
        
        return $setting;
    }

    /**
     * Get all settings by category
     *
     * @param string $category
     * @return \Illuminate\Support\Collection
     */
    public static function getByCategory(string $category)
    {
        return self::where('category', $category)
            ->where('is_active', true)
            ->get()
            ->mapWithKeys(function ($setting) {
                return [$setting->key => self::castValue($setting->value, $setting->type)];
            });
    }

    /**
     * Get all categories
     *
     * @return \Illuminate\Support\Collection
     */
    public static function getCategories()
    {
        return self::where('is_active', true)
            ->distinct()
            ->pluck('category')
            ->sort()
            ->values();
    }

    /**
     * Cast value based on type
     *
     * @param mixed $value
     * @param string $type
     * @return mixed
     */
    private static function castValue($value, string $type)
    {
        switch ($type) {
            case 'integer':
                return (int) $value;
            case 'float':
                return (float) $value;
            case 'boolean':
                return filter_var($value, FILTER_VALIDATE_BOOLEAN);
            case 'json':
                return json_decode($value, true);
            default:
                return $value;
        }
    }

    /**
     * Prepare value for storage based on type
     *
     * @param mixed $value
     * @param string $type
     * @return mixed
     */
    private static function prepareValue($value, string $type)
    {
        switch ($type) {
            case 'json':
                return json_encode($value);
            case 'boolean':
                return $value ? '1' : '0';
            default:
                return (string) $value;
        }
    }

    /**
     * Clear all setting cache
     */
    public static function clearCache()
    {
        $keys = self::where('is_active', true)->pluck('key');
        foreach ($keys as $key) {
            Cache::forget('setting:' . $key);
        }
    }
}
