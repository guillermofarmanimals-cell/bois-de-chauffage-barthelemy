<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $row = static::query()->find($key);
        if (! $row) {
            return $default;
        }
        $decoded = json_decode($row->value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $row->value;
    }

    public static function putValue(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
        );
    }

    public static function fallbackStore(): array
    {
        return [
            'name' => 'Tienda Biomasa',
            'legalName' => 'Leñas Oliver SL',
            'nif' => 'B12757431',
            'address' => 'C/ Pintor Cantalapiedra nº 1, 12192 Vilafamés (Castellón)',
            'phoneDisplay' => '964 329 086',
            'phoneTel' => '+34964329086',
            'whatsapp' => 'https://api.whatsapp.com/send?phone=34964329086',
            'email' => 'atencionalcliente@tiendabiomasa.com',
            'warehouse' => 'Vilafamés (Castellón)',
            'logo' => '/media/logo/default/logo_biomasa.png',
            'favicon' => '/media/favicon/default/favicon.ico',
            'hero' => '/media/wysiwyg/img_headerTiendaBiomasa.jpg',
            'metaTitle' => 'Boutique de bois de chauffage et de charbon. Spécialistes de la biomasse',
            'metaDescription' => 'Boutique de biomasse en ligne : charbon de bois, granulés, bois de chauffage et briquettes.',
        ];
    }

    public static function store(): array
    {
        return array_merge(static::fallbackStore(), static::getValue('store', []) ?? []);
    }
}
