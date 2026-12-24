<?php
/**
 * languages.php
 * Centralized Language Registry for ReviewFlow AI.
 * 
 * Supports the 22 languages recognized in the Eighth Schedule of the
 * Constitution of India + Hinglish + popular global business languages.
 */

class AILanguages {
    /**
     * All supported languages with metadata:
     * - name: English display name
     * - native: Native script / vernacular name
     * - group: 'indian' or 'international'
     * - prompt_note: specific guidance for authentic human-written reviews
     */
    private static $languages = [
        // ── Indian Languages (Eighth Schedule of the Constitution of India + Hinglish) ──
        'Hindi' => [
            'name' => 'Hindi',
            'native' => 'हिन्दी',
            'group' => 'Indian Languages',
            'script' => 'Devanagari',
            'prompt_note' => 'Write entirely in authentic Hindi (Devanagari script: हिन्दी). Use natural, everyday conversational phrases that real customers in India use when writing 5-star Google reviews (e.g., "बहुत बढ़िया सर्विस", "शानदार अनुभव", "ज़रूर विज़िट करें"). Avoid overly formal or archaic Sanskritized vocabulary.'
        ],
        'Hinglish' => [
            'name' => 'Hinglish',
            'native' => 'Hindi in English Script',
            'group' => 'Indian Languages',
            'script' => 'Latin / Romanized',
            'prompt_note' => 'Write in natural, conversational Hinglish (Hindi words written in English/Latin script). Use common everyday expressions like "Bohot badhiya service thi", "Staff ka behaviour bohot polite tha", "Super tasty food", "Must visit place, 10/10 recommend!". Sound like a genuine modern Indian customer sharing a review.'
        ],
        'Marathi' => [
            'name' => 'Marathi',
            'native' => 'मराठी',
            'group' => 'Indian Languages',
            'script' => 'Devanagari',
            'prompt_note' => 'Write entirely in natural Marathi (Devanagari script: मराठी). Use authentic everyday phrases that customers in Maharashtra use on Google (e.g., "उत्कृष्ट सेवा", "खूप छान अनुभव", "नक्की भेट द्या", "स्टाफ खूप चांगला आहे"). Avoid robotic translation.'
        ],
        'Gujarati' => [
            'name' => 'Gujarati',
            'native' => 'ગુજરાતી',
            'group' => 'Indian Languages',
            'script' => 'Gujarati',
            'prompt_note' => 'Write entirely in natural Gujarati (ગુજરાતી લિપિ). Use warm, authentic everyday phrases used by Gujarati customers (e.g., "ખૂબ જ સરસ સર્વિસ", "અદભુત અનુભવ", "સ્ટાફનો સ્વભાવ ખૂબ સારો છે", "ચોક્કસ મુલાકાત લો").'
        ],
        'Bengali' => [
            'name' => 'Bengali',
            'native' => 'বাংলা',
            'group' => 'Indian Languages',
            'script' => 'Bengali',
            'prompt_note' => 'Write entirely in authentic Bengali (বাংলা লিপি). Use natural, warm phrasing commonly used in West Bengal and Bangladesh (e.g., "দারুণ সার্ভিস", "অসাধারণ অভিজ্ঞতা", "স্টাফদের ব্যবহার খুব ভালো", "সবাইকে আসার জন্য অনুরোধ করছি").'
        ],
        'Tamil' => [
            'name' => 'Tamil',
            'native' => 'தமிழ்',
            'group' => 'Indian Languages',
            'script' => 'Tamil',
            'prompt_note' => 'Write entirely in natural Tamil (தமிழ் எழுத்துக்கள்). Use conversational, authentic phrasing used by customers in Tamil Nadu (e.g., "மிகச் சிறந்த சேவை", "அருமையான அனுபவம்", "ஊழியர்களின் கனிவான அணுகுமுறை", "கண்டிப்பாக செல்ல வேண்டிய இடம்").'
        ],
        'Telugu' => [
            'name' => 'Telugu',
            'native' => 'తెలుగు',
            'group' => 'Indian Languages',
            'script' => 'Telugu',
            'prompt_note' => 'Write entirely in natural Telugu (తెలుగు లిపి). Use authentic everyday customer phrases (e.g., "చాలా మంచి సర్వీస్", "అద్భుతమైన అనుభవం", "సిబ్బంది చాలా మర్యాదగా ఉన్నారు", "తప్పకుండా సందర్శించండి").'
        ],
        'Kannada' => [
            'name' => 'Kannada',
            'native' => 'ಕನ್ನಡ',
            'group' => 'Indian Languages',
            'script' => 'Kannada',
            'prompt_note' => 'Write entirely in natural Kannada (ಕನ್ನಡ ಲಿಪಿ). Use authentic phrases used by customers in Karnataka (e.g., "ಅತ್ಯುತ್ತಮ ಸೇವೆ", "ತುಂಬಾ ಒಳ್ಳೆಯ ಅನುಭವ", "ಸಿಬ್ಬಂದಿ ತುಂಬಾ ಸ್ನೇಹಪರ", "ಖಂಡಿತವಾಗಿಯೂ ಭೇಟಿ ನೀಡಿ").'
        ],
        'Malayalam' => [
            'name' => 'Malayalam',
            'native' => 'മലയാളം',
            'group' => 'Indian Languages',
            'script' => 'Malayalam',
            'prompt_note' => 'Write entirely in natural Malayalam (മലയാളം ലിപി). Use authentic conversational phrases used by customers in Kerala (e.g., "വളരെ നല്ല സേവനം", "മികച്ച അനുഭവം", "നല്ല പെരുമാറ്റമുള്ള ജീവനക്കാർ", "തീർച്ചയായും സന്ദർശിക്കുക").'
        ],
        'Punjabi' => [
            'name' => 'Punjabi',
            'native' => 'ਪੰਜਾਬੀ',
            'group' => 'Indian Languages',
            'script' => 'Gurmukhi',
            'prompt_note' => 'Write entirely in natural Punjabi (Gurmukhi script: ਪੰਜਾਬੀ). Use warm, authentic customer expressions (e.g., "ਬਹੁਤ ਵਧੀਆ ਸਰਵਿਸ", "ਕਮਾਲ ਦਾ ਤਜਰਬਾ", "ਸਟਾਫ ਬਹੁਤ ਮਿਲਣਸਾਰ ਹੈ", "ਜ਼ਰੂਰ ਆਓ ਸਾਰੇ").'
        ],
        'Odia' => [
            'name' => 'Odia',
            'native' => 'ଓଡ଼ିଆ',
            'group' => 'Indian Languages',
            'script' => 'Odia',
            'prompt_note' => 'Write entirely in natural Odia (ଓଡ଼ିଆ ଲିପି). Use authentic everyday phrases used in Odisha (e.g., "ବହୁତ ଭଲ ସର୍ଭିସ", "ଉତ୍ତମ ଅନୁଭୂତି", "ଷ୍ଟାଫଙ୍କ ବ୍ୟବହାର ବହୁତ ଭଲ", "ନିଶ୍ଚୟ ଆସନ୍ତୁ").'
        ],
        'Assamese' => [
            'name' => 'Assamese',
            'native' => 'অসমীয়া',
            'group' => 'Indian Languages',
            'script' => 'Bengali-Assamese',
            'prompt_note' => 'Write entirely in natural Assamese (অসমীয়া). Use authentic expressions used by customers in Assam (e.g., "অতি উৎকৃষ্ট সেৱা", "বৰ ভাল অভিজ্ঞতা", "ষ্টাফৰ ব্যৱহাৰ অতি ভদ্ৰ").'
        ],
        'Urdu' => [
            'name' => 'Urdu',
            'native' => 'اردو',
            'group' => 'Indian Languages',
            'script' => 'Arabic-Persian',
            'prompt_note' => 'Write entirely in natural, polite Urdu (اردو رسم الخط). Use elegant yet simple conversational expressions (e.g., "بہت شاندار سروس", "بہترین تجربہ", "عملے کا رویہ بہت عمدہ رہا").'
        ],
        'Sanskrit' => [
            'name' => 'Sanskrit',
            'native' => 'संस्कृतम्',
            'group' => 'Indian Languages',
            'script' => 'Devanagari',
            'prompt_note' => 'Write in clear, graceful classical Sanskrit (संस्कृतम्).'
        ],
        'Maithili' => [
            'name' => 'Maithili',
            'native' => 'मैथिली',
            'group' => 'Indian Languages',
            'script' => 'Devanagari',
            'prompt_note' => 'Write in natural Maithili (मैथिली) with authentic Mithila conversational idioms.'
        ],
        'Konkani' => [
            'name' => 'Konkani',
            'native' => 'कोंकणी',
            'group' => 'Indian Languages',
            'script' => 'Devanagari',
            'prompt_note' => 'Write in natural Konkani (कोंकणी).'
        ],
        'Sindhi' => [
            'name' => 'Sindhi',
            'native' => 'सिन्धी / سنڌي',
            'group' => 'Indian Languages',
            'script' => 'Devanagari / Arabic',
            'prompt_note' => 'Write in natural Sindhi.'
        ],
        'Nepali' => [
            'name' => 'Nepali',
            'native' => 'नेपाली',
            'group' => 'Indian Languages',
            'script' => 'Devanagari',
            'prompt_note' => 'Write in natural, polite Nepali (नेपाली).'
        ],
        'Dogri' => [
            'name' => 'Dogri',
            'native' => 'डोगरी',
            'group' => 'Indian Languages',
            'script' => 'Devanagari',
            'prompt_note' => 'Write in natural Dogri (डोगरी).'
        ],
        'Kashmiri' => [
            'name' => 'Kashmiri',
            'native' => 'कॉशुर / كأشُر',
            'group' => 'Indian Languages',
            'script' => 'Devanagari / Perso-Arabic',
            'prompt_note' => 'Write in natural Kashmiri.'
        ],
        'Bodo' => [
            'name' => 'Bodo',
            'native' => 'बड़ो',
            'group' => 'Indian Languages',
            'script' => 'Devanagari',
            'prompt_note' => 'Write in natural Bodo.'
        ],
        'Manipuri' => [
            'name' => 'Manipuri (Meitei)',
            'native' => 'মৈতৈলোন্',
            'group' => 'Indian Languages',
            'script' => 'Bengali / Meitei Mayek',
            'prompt_note' => 'Write in natural Manipuri.'
        ],
        'Santali' => [
            'name' => 'Santali',
            'native' => 'संथाली / ᱥᱟᱱᱛᱟᱲᱤ',
            'group' => 'Indian Languages',
            'script' => 'Ol Chiki / Devanagari',
            'prompt_note' => 'Write in natural Santali.'
        ],

        // ── Universal Language ──
        'English' => [
            'name' => 'English',
            'native' => 'English',
            'group' => 'General / Global',
            'script' => 'Latin',
            'prompt_note' => 'Write naturally in English. If the business is based in India, write in smooth, authentic Indian English with natural local warmth.'
        ]
    ];

    /**
     * Get all supported languages.
     * @return array
     */
    public static function getAll(): array {
        return self::$languages;
    }

    /**
     * Get languages grouped by category.
     * @return array
     */
    public static function getGrouped(): array {
        $groups = [];
        foreach (self::$languages as $key => $data) {
            $group = $data['group'];
            if (!isset($groups[$group])) {
                $groups[$group] = [];
            }
            $groups[$group][$key] = $data;
        }
        return $groups;
    }

    /**
     * Check if a language key is valid.
     * @param string $key
     * @return bool
     */
    public static function isValid(string $key): bool {
        return isset(self::$languages[$key]);
    }

    /**
     * Get formatted display label for a language.
     * @param string $key
     * @return string
     */
    public static function getLabel(string $key): string {
        if (!isset(self::$languages[$key])) {
            return htmlspecialchars($key);
        }
        $info = self::$languages[$key];
        if ($info['name'] === $info['native']) {
            return $info['name'];
        }
        return "{$info['name']} ({$info['native']})";
    }

    /**
     * Get language metadata.
     * @param string $key
     * @return array|null
     */
    public static function get(string $key): ?array {
        return self::$languages[$key] ?? null;
    }

    /**
     * Get prompt linguistic instruction for AI generation.
     * @param string $key
     * @return string
     */
    public static function getPromptInstruction(string $key): string {
        if (isset(self::$languages[$key]['prompt_note'])) {
            return self::$languages[$key]['prompt_note'];
        }
        return "Write naturally and authentically in {$key}. Ensure proper grammar, colloquial phrasing, and natural customer voice.";
    }
}
