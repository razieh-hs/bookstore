<?php

namespace App\Services;

class PersianTextProcessor
{
    private array $stopWords = [
        'و', 'در', 'به', 'از', 'که', 'این', 'را', 'با', 'است', 'برای',
        'آن', 'یک', 'شود', 'شده', 'خود', 'ها', 'های', 'هایی', 'اما',
        'یا', 'هم', 'تا', 'کن', 'کرد', 'کند', 'بود', 'بودن', 'شدن',
        'می', 'نمی', 'بر', 'بی', 'چه', 'چی', 'چرا', 'کی', 'کجا',
        'من', 'تو', 'او', 'ما', 'شما', 'آنها', 'ایشان', 'اینها',
        'همه', 'هیچ', 'بعضی', 'دیگر', 'فقط', 'نیز', 'هنوز', 'همیشه',
        'هرگز', 'اگر', 'چون', 'زیرا', 'پس', 'بعد', 'قبل', 'حال',
        'وجود', 'دارد', 'دارند', 'داشت', 'داشته', 'خواهد', 'خواهند',
        'شوند', 'کرده', 'کردند', 'باشد', 'باشند', 'باشیم',
        'هست', 'هستند', 'هستیم', 'نیست', 'نیستند',
        'یکی', 'چند', 'اول', 'دوم', 'سوم', 'آخر', 'اولین', 'آخرین',
        'بیشتر', 'کمتر', 'بسیار', 'خیلی', 'کمی', 'تقریباً',
        'درباره', 'مورد', 'توسط', 'طی', 'ضمن', 'علاوه', 'برخی',
        'باید', 'نباید', 'شاید', 'حتماً', 'قطعاً', 'البته',
        'اینجا', 'آنجا', 'جایی',
        'کردن', 'داشتن', 'بودن', 'شدن', 'رفتن', 'آمدن', 'دادن',
        'گرفت', 'گرفتند', 'داد', 'دادند', 'آمد', 'آمدند', 'رفت', 'رفتند',
    ];

    public function normalize(string $text): string
    {
        if (empty($text)) return '';

        $replacements = [
            'ي' => 'ی', 'ك' => 'ک', 'ة' => 'ه', 'ۀ' => 'ه',
            'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ؤ' => 'و', 'ئ' => 'ی', 'ء' => '',
        ];
        $text = str_replace(array_keys($replacements), array_values($replacements), $text);

        $text = preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{06D6}-\x{06DC}]/u', '', $text);
        $text = str_replace(['‌', '‎', '‏', "\u{200C}"], ' ', $text);
        $text = preg_replace('/[^\p{L}\s]/u', ' ', $text);
        $text = preg_replace('/\s+/u', ' ', $text);

        return trim(mb_strtolower($text, 'UTF-8'));
    }

    public function tokenize(string $text): array
    {
        $text = $this->normalize($text);
        if ($text === '') return [];

        $tokens = explode(' ', $text);
        $tokens = array_filter($tokens, function ($t) {
            return mb_strlen($t, 'UTF-8') > 2 && !in_array($t, $this->stopWords);
        });

        return array_values($tokens);
    }

    public function tokenizeWithWeights(string $text, float $weight = 1.0): array
    {
        $tokens = $this->tokenize($text);
        $result = [];
        foreach ($tokens as $token) {
            $result[$token] = ($result[$token] ?? 0) + $weight;
        }
        return $result;
    }
}