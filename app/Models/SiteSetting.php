<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

#[Fillable([
    'company_name',
    'trade_name',
    'tagline',
    'short_description',
    'logo_path',
    'favicon_path',
    'apple_touch_icon_path',
    'email',
    'phone',
    'whatsapp',
    'address',
    'city',
    'state',
    'postal_code',
    'business_hours',
    'map_url',
    'contact_confirmation_message',
    'meta_title',
    'meta_description',
    'og_title',
    'og_description',
    'og_image_path',
    'twitter_card',
    'robots_index',
    'robots_follow',
    'primary_color',
    'secondary_color',
    'accent_color',
    'theme_color',
])]
class SiteSetting extends Model
{
    /** @return array<string, string> */
    public static function defaultAppearance(): array
    {
        return [
            'primary_color' => '#8b5cf6',
            'secondary_color' => '#22d3ee',
            'accent_color' => '#b8ef93',
            'theme_color' => '#071018',
        ];
    }

    /** @return array<string, string|bool|null> */
    public static function defaultSeo(): array
    {
        return [
            'meta_title' => null,
            'meta_description' => null,
            'og_title' => null,
            'og_description' => null,
            'twitter_card' => 'summary_large_image',
            'robots_index' => true,
            'robots_follow' => true,
        ];
    }

    protected function casts(): array
    {
        return [
            'robots_index' => 'boolean',
            'robots_follow' => 'boolean',
        ];
    }

    public static function current(): ?self
    {
        return once(fn (): ?self => Schema::hasTable('site_settings')
            ? static::query()->first()
            : null);
    }

    public function displayName(): string
    {
        return $this->trade_name ?: $this->company_name ?: config('app.name', 'Sigevetec');
    }

    public function contactAddress(): ?string
    {
        $parts = array_filter([$this->address, $this->city, $this->state]);

        return $parts === [] ? null : implode(', ', $parts);
    }

    public function brandColor(string $attribute, string $fallback): string
    {
        $value = $this->getAttribute($attribute);

        return is_string($value) && preg_match('/^#[0-9A-Fa-f]{6}$/', $value) === 1
            ? $value
            : $fallback;
    }
}
