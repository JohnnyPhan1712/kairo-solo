<?php

namespace App\Support;

/** Tên múi giờ trình duyệt gửi lên -> tên IANA chuẩn mà PHP trên mọi máy đều biết */
class TimeZones
{
    // Chrome (ICU) vẫn báo tên cũ IANA đã đổi; PHP trên Linux thiếu tzdata-legacy từ chối chúng.
    // Bảng thay cho intl: IntlTimeZone::getCanonicalID trả lại chính tên cũ, getIanaID cần ICU 74 mà máy chủ chưa chắc có.
    private const LEGACY = [
        'Asia/Saigon' => 'Asia/Ho_Chi_Minh', 'Asia/Calcutta' => 'Asia/Kolkata', 'Asia/Katmandu' => 'Asia/Kathmandu',
        'Asia/Rangoon' => 'Asia/Yangon', 'Europe/Kiev' => 'Europe/Kyiv', 'Pacific/Truk' => 'Pacific/Chuuk',
        'Pacific/Ponape' => 'Pacific/Pohnpei', 'Pacific/Enderbury' => 'Pacific/Kanton', 'Atlantic/Faeroe' => 'Atlantic/Faroe',
        'America/Godthab' => 'America/Nuuk', 'America/Buenos_Aires' => 'America/Argentina/Buenos_Aires',
        'America/Catamarca' => 'America/Argentina/Catamarca', 'America/Cordoba' => 'America/Argentina/Cordoba',
        'America/Jujuy' => 'America/Argentina/Jujuy', 'America/Mendoza' => 'America/Argentina/Mendoza',
        'America/Indianapolis' => 'America/Indiana/Indianapolis', 'America/Louisville' => 'America/Kentucky/Louisville',
    ];

    public static function canonical(mixed $tz): mixed
    {
        return is_string($tz) ? (self::LEGACY[$tz] ?? $tz) : $tz;
    }
}
