#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Generate resources/lang/{locale}/modules.php for every Filament locale.
 *
 * Usage: php bin/generate-translations.php
 */
$packageRoot = dirname(__DIR__);
$filamentLang = $packageRoot.'/vendor/filament/filament/resources/lang';

if (! is_dir($filamentLang)) {
    fwrite(STDERR, "Filament lang path not found: {$filamentLang}\n");
    exit(1);
}

$locales = array_values(array_filter(
    scandir($filamentLang) ?: [],
    fn (string $name): bool => $name !== '.' && $name !== '..' && is_dir("{$filamentLang}/{$name}"),
));

sort($locales);

/** @var array<string, array{panels: string, back_home: string}> $translations */
$translations = [
    'en' => ['panels' => 'Panels', 'back_home' => 'Back Home'],
    'am' => ['panels' => 'ፓነሎች', 'back_home' => 'ወደ መነሻ ተመለስ'],
    'ar' => ['panels' => 'اللوحات', 'back_home' => 'العودة للرئيسية'],
    'az' => ['panels' => 'Panellər', 'back_home' => 'Ana səhifəyə qayıt'],
    'bg' => ['panels' => 'Панели', 'back_home' => 'Обратно към началото'],
    'bn' => ['panels' => 'প্যানেল', 'back_home' => 'হোমে ফিরে যান'],
    'bs' => ['panels' => 'Paneli', 'back_home' => 'Nazad na početnu'],
    'ca' => ['panels' => 'Panells', 'back_home' => 'Torna a l’inici'],
    'ckb' => ['panels' => 'پانێڵەکان', 'back_home' => 'گەڕانەوە بۆ سەرەتا'],
    'cs' => ['panels' => 'Panely', 'back_home' => 'Zpět domů'],
    'da' => ['panels' => 'Paneler', 'back_home' => 'Tilbage til forsiden'],
    'de' => ['panels' => 'Panels', 'back_home' => 'Zurück zur Startseite'],
    'el' => ['panels' => 'Πίνακες', 'back_home' => 'Επιστροφή στην αρχική'],
    'es' => ['panels' => 'Paneles', 'back_home' => 'Volver al inicio'],
    'et' => ['panels' => 'Paneelid', 'back_home' => 'Tagasi avalehele'],
    'eu' => ['panels' => 'Panelak', 'back_home' => 'Itzuli hasierara'],
    'fa' => ['panels' => 'پنل‌ها', 'back_home' => 'بازگشت به خانه'],
    'fi' => ['panels' => 'Paneelit', 'back_home' => 'Takaisin etusivulle'],
    'fil' => ['panels' => 'Mga Panel', 'back_home' => 'Bumalik sa Home'],
    'fr' => ['panels' => 'Panneaux', 'back_home' => 'Retour à l’accueil'],
    'he' => ['panels' => 'לוחות', 'back_home' => 'חזרה לדף הבית'],
    'hi' => ['panels' => 'पैनल', 'back_home' => 'होम पर वापस जाएँ'],
    'hr' => ['panels' => 'Paneli', 'back_home' => 'Natrag na početnu'],
    'hu' => ['panels' => 'Panelek', 'back_home' => 'Vissza a kezdőlapra'],
    'hy' => ['panels' => 'Պանելներ', 'back_home' => 'Վերադառնալ գլխավոր'],
    'id' => ['panels' => 'Panel', 'back_home' => 'Kembali ke Beranda'],
    'it' => ['panels' => 'Pannelli', 'back_home' => 'Torna alla home'],
    'ja' => ['panels' => 'パネル', 'back_home' => 'ホームに戻る'],
    'ka' => ['panels' => 'პანელები', 'back_home' => 'მთავარზე დაბრუნება'],
    'km' => ['panels' => 'ផែនែល', 'back_home' => 'ត្រឡប់ទៅទំព័រដើម'],
    'ko' => ['panels' => '패널', 'back_home' => '홈으로 돌아가기'],
    'ku' => ['panels' => 'Panel', 'back_home' => 'Vegere Serûpelê'],
    'lt' => ['panels' => 'Skydeliai', 'back_home' => 'Grįžti į pradžią'],
    'lus' => ['panels' => 'Panel-te', 'back_home' => 'Home-ah kir leh rawh'],
    'lv' => ['panels' => 'Paneļi', 'back_home' => 'Atpakaļ uz sākumu'],
    'mk' => ['panels' => 'Панели', 'back_home' => 'Назад кон почеток'],
    'mn' => ['panels' => 'Панелууд', 'back_home' => 'Нүүр рүү буцах'],
    'ms' => ['panels' => 'Panel', 'back_home' => 'Kembali ke Laman Utama'],
    'my' => ['panels' => 'ပန်နယ်များ', 'back_home' => 'ပင်မစာမျက်နှာသို့ ပြန်သွားရန်'],
    'nb' => ['panels' => 'Paneler', 'back_home' => 'Tilbake til startsiden'],
    'ne' => ['panels' => 'प्यानलहरू', 'back_home' => 'गृहपृष्ठमा फर्कनुहोस्'],
    'nl' => ['panels' => 'Panels', 'back_home' => 'Terug naar home'],
    'pl' => ['panels' => 'Panele', 'back_home' => 'Powrót do strony głównej'],
    'pt' => ['panels' => 'Painéis', 'back_home' => 'Voltar ao início'],
    'pt_BR' => ['panels' => 'Painéis', 'back_home' => 'Voltar ao início'],
    'ro' => ['panels' => 'Panouri', 'back_home' => 'Înapoi acasă'],
    'ru' => ['panels' => 'Панели', 'back_home' => 'На главную'],
    'si' => ['panels' => 'පැනල', 'back_home' => 'මුල් පිටුවට ආපසු'],
    'sk' => ['panels' => 'Panely', 'back_home' => 'Späť domov'],
    'sl' => ['panels' => 'Paneli', 'back_home' => 'Nazaj na domov'],
    'sq' => ['panels' => 'Panele', 'back_home' => 'Kthehu në krye'],
    'sr_Cyrl' => ['panels' => 'Панели', 'back_home' => 'Назад на почетну'],
    'sr_Latn' => ['panels' => 'Paneli', 'back_home' => 'Nazad na početnu'],
    'sv' => ['panels' => 'Paneler', 'back_home' => 'Tillbaka till startsidan'],
    'sw' => ['panels' => 'Paneli', 'back_home' => 'Rudi Nyumbani'],
    'tg' => ['panels' => 'Панелҳо', 'back_home' => 'Бозгашт ба асосӣ'],
    'th' => ['panels' => 'แผงควบคุม', 'back_home' => 'กลับหน้าแรก'],
    'tr' => ['panels' => 'Paneller', 'back_home' => 'Ana sayfaya dön'],
    'uk' => ['panels' => 'Панелі', 'back_home' => 'На головну'],
    'ur' => ['panels' => 'پینلز', 'back_home' => 'ہوم پر واپس جائیں'],
    'uz' => ['panels' => 'Panellar', 'back_home' => 'Bosh sahifaga qaytish'],
    'vi' => ['panels' => 'Bảng điều khiển', 'back_home' => 'Về trang chủ'],
    'zh_CN' => ['panels' => '面板', 'back_home' => '返回首页'],
    'zh_HK' => ['panels' => '面板', 'back_home' => '返回主頁'],
    'zh_TW' => ['panels' => '面板', 'back_home' => '返回首頁'],
];

$missing = [];

foreach ($locales as $locale) {
    if (! isset($translations[$locale])) {
        $missing[] = $locale;
        $strings = $translations['en'];
    } else {
        $strings = $translations[$locale];
    }

    $dir = "{$packageRoot}/resources/lang/{$locale}";
    if (! is_dir($dir) && ! mkdir($dir, 0777, true) && ! is_dir($dir)) {
        fwrite(STDERR, "Unable to create {$dir}\n");
        exit(1);
    }

    $lines = ['<?php', '', 'declare(strict_types=1);', '', 'return ['];
    foreach ($strings as $key => $value) {
        $lines[] = '    '.var_export($key, true).' => '.var_export($value, true).',';
    }
    $lines[] = '];';
    $contents = implode("\n", $lines)."\n";

    file_put_contents("{$dir}/modules.php", $contents);
    echo "Wrote {$locale}/modules.php\n";
}

if ($missing !== []) {
    fwrite(STDERR, 'Fallback to English for: '.implode(', ', $missing)."\n");
    exit(1);
}

fwrite(STDOUT, 'Generated translations for '.count($locales)." locales.\n");
exit(0);
