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
            'legalName' => 'SAS BOIS DE CHAUFFAGE BARTHELEMY',
            'tradeName' => 'BOIS DE CHAUFFAGE BARTHELEMY',
            'legalForm' => 'SAS',
            'siren' => '910 265 180',
            'siret' => '910 265 180 00018',
            'vatNumber' => 'FR45910265180',
            'euid' => 'FR1203.910265180',
            'rcs' => '910 265 180 RCS RODEZ',
            'address' => 'LE BOURG, 12550 SAINT-JUERY (France)',
            'phoneDisplay' => '964 329 086',
            'phoneTel' => '+34964329086',
            'whatsapp' => 'https://api.whatsapp.com/send?phone=34964329086',
            'email' => 'atencionalcliente@tiendabiomasa.com',
            'emailAlt' => 'info@lenasoliver.com',
            'warehouse' => 'SAINT-JUERY (France)',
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

    public static function legalNotice(): string
    {
        $store = static::store();

        return sprintf(
            '%s — SIREN %s — SIRET %s — N° TVA %s — %s — EUID %s — %s',
            $store['legalName'],
            $store['siren'],
            $store['siret'],
            $store['vatNumber'],
            $store['rcs'],
            $store['euid'],
            $store['address'],
        );
    }
}
