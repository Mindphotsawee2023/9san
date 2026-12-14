<?php

namespace App\Filament\Support;

use Illuminate\Support\HtmlString;

/** Image slips are shown inline; PDFs get a link. Both go through a protected slip route. */
class SlipPreview
{
    public static function html(string $url, ?string $path): HtmlString
    {
        $url = e($url);
        $isImage = preg_match('/\.(jpe?g|png|webp)$/i', (string) $path);

        return new HtmlString($isImage
            ? '<a href="'.$url.'" target="_blank" rel="noopener"><img src="'.$url.'" alt="สลิปการชำระเงิน" style="max-height:420px;max-width:100%;border-radius:12px;border:1px solid rgb(0 0 0 / .1)"></a>'
            : '<a href="'.$url.'" target="_blank" rel="noopener" style="text-decoration:underline">เปิดไฟล์สลิป (PDF)</a>');
    }
}
