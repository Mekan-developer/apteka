<?php

namespace App\Support;

/**
 * The countries named in a manufacturer as the price sheets write it: «БЗМП, БЕЛАРУСЬ», «Glow Pharma - INDIA».
 *
 * Only a country that is written there counts. It is never guessed from a company name: one brand
 * has factories in several countries.
 */
final class ManufacturerCountry
{
    /**
     * ISO 3166-1 alpha-2 code => how the sheets begin the country's name (regular expression).
     *
     * Every code needs a flag in resources/js/lib/flags.ts.
     */
    private const array NAMES = [
        'AE' => 'оаэ|эмират|дубай|uae|dubai|emirates',
        'AM' => 'армени|armenia',
        'AT' => 'австри|austria',
        'BA' => 'босни[яи]|bosnia',
        'BE' => 'бельги|белги|belgi',
        'BG' => 'болгари|bulgari',
        'BY' => 'беларус|белорус|belarus',
        'CH' => 'швейцар|switzerland|swiss',
        'CN' => 'кита[йяе]|china|kitay|hyta[ýy]',
        'CZ' => 'чехи|чешск|czech',
        'DE' => 'германи|german',
        'DK' => 'дани[яи]|denmark',
        'EG' => 'египет|egypt',
        'ES' => 'испани|spain',
        'FI' => 'финлянд|finland',
        'FR' => 'франци|france',
        'GB' => 'великобритан|англи[яи]|соединенное королевство|united kingdom|great britain|england|uk(?!\p{L})',
        'GE' => 'грузи[яи]|georgia',
        'GR' => 'греци|greece',
        'HR' => 'хорвати|харвати|croatia',
        'HU' => 'венгри|hungary',
        'IE' => 'ирланди|ireland',
        'IN' => 'инди[яи]|indiy?a(?!\p{L})',
        'IT' => 'итали|italy|italia',
        'JP' => 'япони|japan',
        'KR' => 'коре[яи]|korea',
        'KZ' => 'казахстан|kazakhstan',
        'LT' => 'литв|lithuania',
        'LV' => 'латви|latvia',
        'MK' => 'македони|macedonia',
        'MY' => 'малайзи|malaysia',
        'NL' => 'нидерланд|голланди|netherlands|holland',
        'NO' => 'норвеги|norway',
        'PK' => 'пакистан|pakistan',
        'PL' => 'польш|полша|poland',
        'PT' => 'португали|portugal',
        'RO' => 'румыни|romania',
        'RS' => 'серби|serbia',
        'RU' => 'росси|росия|рф(?!\p{L})|russia|rossi[yý]a',
        'SE' => 'швеци[яи]|sweden',
        'SI' => 'словени|slovenia',
        'SK' => 'словаки|словацк|slovakia',
        'TH' => 'таиланд|тайланд|thailand',
        'TM' => 'туркмен|turkmen|türkmen',
        'TR' => 'турци|туркия|турецк|turkey|turki|türki',
        'UA' => 'украин|ukrain',
        'US' => 'сша(?!\p{L})|usa(?!\p{L})|united states',
        'UZ' => 'узбекистан|uzbekistan|özbegistan',
        'VN' => 'вьетнам|vietnam',
    ];

    /**
     * Codes of the named countries in the order they are written: «Индия / Германия» → IN, DE.
     * The customer in «(для Эбботт - Германия) Индия» did not make the product, so it is left out.
     *
     * @return list<string>
     */
    public static function codes(?string $manufacturer): array
    {
        if ($manufacturer === null || $manufacturer === '') {
            return [];
        }

        $maker = (string) preg_replace('/\(\s*для\s[^)]*\)/iu', ' ', $manufacturer);
        $positions = [];

        foreach (self::NAMES as $code => $names) {
            if (preg_match("/(?<!\p{L})(?:{$names})/iu", $maker, $match, PREG_OFFSET_CAPTURE) === 1) {
                $positions[$code] = $match[0][1];
            }
        }

        asort($positions);

        return array_keys($positions);
    }
}
