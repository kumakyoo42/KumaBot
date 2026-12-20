<?php

Settings::init();

class Settings
{
    final const CHECK_FOR_BROKEN_LANGS                  = 1<<0;
    final const CHECK_ORDER_OF_LANGS                    = 1<<1;
    final const CHECK_FOR_DISALLOWED_ITEMS_IN_LANGUAGES = 1<<2;
    final const CHECK_FOR_MAINHEADER_LANGS              = 1<<3;
    final const CHECK_FOOTER_SORTED                     = 1<<4;
    final const CHECK_HEADER_CLEANED                    = 1<<5;
    final const CHECK_CAPTIONS                          = 1<<6;

    static public $flags = 0;

    //////////////////////////////////////////////////////////////////

    final const GREEK         = 100;
    final const INTERNATIONAL = 200;
    final const OTHER         = 300;

    static public $order =
      array(self::GREEK =>
            "el", "cpg", "grk-ita", "el-crt", "el-cyp", "grk-mar", "pnt", "tsd",
            "gkm", "xmk", "grc", "gmy", "grk-pro",

            self::INTERNATIONAL =>
            "mul", "uni",

            self::OTHER =>
            "en", "enm", "xno", "ang", "az", "arz", "ay", "ht", "sq", "sqj-pro",
            "alq", "gsw", "ab", "am", "chm", "ar", "an", "arc", "hy", "xcl",
            "egy", "roa-rup", "as", "ast", "aa", "af", "wa", "eu", "bar", "ve",
            "vec", "vep", "vi", "my", "vo", "bs", "bg", "br", "gl", "fr", "fro",
            "frm", "frp", "de", "gem-pro", "gmh", "goh", "pdc", "pfl", "ka",
            "sah", "yi", "yo", "gal", "gn", "gu", "aaa", "got", "war", "wo", "kl",
            "da", "mlq", "he", "hbo", "lad", "elx", "ext", "ee", "et", "eo",
            "ett", "diq", "zea", "zu", "bo", "jv", "ja", "ig", "ilo", "ine",
            "ine-pro", "id", "iu", "ia", "ie", "io", "ga", "sga", "is", "es",
            "osp", "it", "itc-pro", "kab", "kk", "kn", "zh-yue", "pam", "krc",
            "ks", "csb", "ca", "nds", "nds-nl", "qu", "zh", "gan", "wuu",
            "zh-min-nan", "rw", "ky", "kbd", "ady", "rn", "ksh", "kg", "cop",
            "ko", "kw", "co", "xh", "avk", "ku", "ckb", "cr", "crh", "hr", "acy",
            "lld", "lkt", "lo", "smi", "smn", "se", "la", "lv", "be", "liv",
            "lij", "lt", "li", "ln", "jbo", "lmo", "lb", "xld", "yua", "ml", "ms",
            "mg", "mt", "gv", "mnc", "mi", "arn", "mr", "mwl", "mn", "mdf", "mo",
            "bm", "ba", "bem", "bn", "bi", "bh", "nv", "nah", "nci", "nhn", "na",
            "nap", "new", "la-new", "ne", "nov", "no", "nn", "nb", "non", "nrm",
            "dv", "nl", "dum", "oc", "pro", "or", "os", "oj", "cy", "hu", "uga",
            "uz", "ug", "uk", "udm", "ur", "pi", "pa", "pnb", "pap", "ps", "fa",
            "peo", "pms", "pl", "pt", "ine-bsl-pro", "dra-pro", "sla-pro", "rm",
            "rap", "rom", "roa", "rue", "ro", "ru", "sm", "bat-smg", "sa", "sc",
            "ceb", "see", "sr", "sh", "sei", "scn", "si", "sco", "cu", "orv",
            "gd", "mk", "sk", "sl", "so", "sn", "wen", "hsb", "dsb", "nso", "st",
            "ss", "sw", "sv", "su", "srn", "syc", "tnq", "th", "ty", "ta",
            "roa-tara", "tt", "tg", "te", "tet", "jam", "dz", "tpi", "to", "tpw",
            "tr", "ota", "otk", "trk-pro", "tk", "ch", "chy", "chr", "ce", "cs",
            "ts", "tn", "za", "cv", "fo", "tl", "bcl", "fi", "fj", "hif", "vls",
            "stq", "fy", "fur", "haw", "hak", "ha", "hz", "hit", "hi", "km"
            );

    static public $part_of_speech =
      array(
            'ανορθογραφία', 'αντωνυμία', 'απαρέμφατο', 'άρθρο', 'αριθμητικό',
            'γερουνδιακό', 'γερούνδιο', 'έκφραση', 'ένθημα', 'επίθετο', 'επίθημα',
            'επίρρημα', 'επιρρηματική έκφραση', 'επιφώνημα', 'κατάληξη',
            'κατάληξη αρσενικών επιθέτων', 'κατάληξη αρσενικών και θηλυκών ουσιαστικών',
            'κατάληξη αρσενικών ουσιαστικών', 'κατάληξη επιρρημάτων',
            'κατάληξη θηλυκών ουσιαστικών', 'κατάληξη ουδέτερων ουσιαστικών',
            'κατάληξη ρημάτων', 'κύριο όνομα', 'μεταγραφή', 'μετοχή', 'μόριο',
            'μορφή αντωνυμίας', 'μορφή άρθρου', 'μορφή αριθμητικού',
            'μορφή γερουνδιακού', 'μορφή επιθέτου', 'μορφή επιθήματος',
            'μορφή επιρρήματος', 'μορφή κυρίου ονόματος', 'μορφή μετοχής',
            'μορφή ουσιαστικού', 'μορφή πολυλεκτικού όρου', 'μορφή ρήματος',
            'ρηματική φωνή', 'μορφή σύνθετου όρου', 'ουσιαστικό', 'παροιμία',
            'πολυλεκτικός όρος', 'πρόθεση', 'πρόθημα', 'προσδιοριστής', 'πρόσφυμα',
            'ρήμα', 'ρηματική έκφραση', 'ρίζα', 'σουπίνο', 'συγχώνευση', 'σύμβολο',
            'σύνδεσμος', 'συντομομορφή', 'βιβλίο φράσεων', 'φράση', 'χαρακτήρας'
            );

    static public $level3 = array('ετυμολογία','προφορά','αναφορές','πηγές');

    static public $level4 =
      array('μορφές','άλλη γραφή','συνώνυμα','αντώνυμα','υπερώνυμα','υπώνυμα',
            'πολυλεκτικοί όροι','εκφράσεις','παροιμίες','παράγωγα','σύνθετα',
            'συγγενικά','διαλεκτικά','βλέπε','κλίση','μεταφράσεις','μεταγραφές',
            'απόγονοι');

    static public function init()
    {
        if (!isset(self::$order['el']))
          self::$order = array_flip(self::$order);
    }
}

?>
