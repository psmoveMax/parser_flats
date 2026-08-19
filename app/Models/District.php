<?php

namespace App\Models;

use App\HouseKg\Catalog;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class District extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'child_id';

    protected $keyType = 'string';

    protected $fillable = [
        'child_id',
        'name',
        'parent_id',
        'parent_name',
        'enabled',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }

    public static function addFromCatalog(string $childId, string $name = ''): self
    {
        $childId = trim($childId);
        if ($childId === '') {
            throw new InvalidArgumentException('пустой id района');
        }
        $info = Catalog::get($childId);
        if ($info) {
            $name = $name !== '' ? $name : $info['name'];
            $parentId = $info['parent_id'];
            $parentName = $info['parent_name'];
        } else {
            if ($name === '') {
                throw new InvalidArgumentException("неизвестный район {$childId}");
            }
            $parentId = '';
            $parentName = '';
        }

        $row = static::query()->updateOrCreate(
            ['child_id' => $childId],
            [
                'name' => $name,
                'parent_id' => $parentId,
                'parent_name' => $parentName,
                'enabled' => true,
            ]
        );

        return $row;
    }
}
