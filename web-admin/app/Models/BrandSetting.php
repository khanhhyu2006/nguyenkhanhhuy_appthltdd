<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BrandSetting extends Model
{
    protected $attributes = ['name' => 'BillTrack', 'accent' => '#593598'];

    // Chọn màu chữ để dấu hiệu thương hiệu dễ đọc.
    public function markTextColor(): string
    {
        $rgb = sscanf($this->accent, '#%2x%2x%2x');
        $linear = array_map(function ($component) {
            $value = $component / 255;
            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2] > 0.179 ? '#000000' : '#ffffff';
    }
}
