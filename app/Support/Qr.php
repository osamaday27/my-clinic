<?php
namespace App\Support;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class Qr
{
    /** Inline SVG data-URI (no GD/Imagick needed) for verification codes on printed documents. */
    public static function svg(string $data): string
    {
        $options = new QROptions(['outputBase64' => true, 'outputType' => 'svg', 'eccLevel' => QRCode::ECC_M, 'addQuietzone' => true]);

        return (new QRCode($options))->render($data);
    }
}
