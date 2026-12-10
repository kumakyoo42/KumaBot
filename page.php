<?php

const GREEK         = 100;
const INTERNATIONAL = 200;
const OTHER         = 300;

$order = array(GREEK =>
               "el", "cpg", "grk-ita", "el-crt", "el-cyp", "grk-mar", "pnt", "tsd",
               "gkm", "xmk", "grc", "gmy", "grk-pro",

               INTERNATIONAL =>
               "mul", "uni",

               OTHER =>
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

Page::setOrder(array_flip($order));
unset($order);

class Page
{
    final const CHECK_FOR_BROKEN_LANGS                  = 1<<0;
    final const CHECK_ORDER_OF_LANGS                    = 1<<1;
    final const CHECK_FOR_DISALLOWED_ITEMS_IN_LANGUAGES = 1<<2;
    final const CHECK_FOR_MAINHEADER_LANGS              = 1<<3;
    final const CHECK_FOOTER_SORTED                     = 1<<4;
    final const CHECK_HEADER_CLEANED                    = 1<<5;

    static private $order;

    static public function setOrder($order)
    {
        self::$order = $order;
    }

    //////////////////////////////////////////////////////////////////

    private $is_valid = false;
    private $flags = 0;

    private $word;
    private $text;
    private $insert;
    private $prefix;
    private $langs;
    private $postfix;

    public $broken_langs = array();
    public $double_langs = array();
    public $unknown_langs = array();
    public $unsorted_word = array();
    public $disallowed_in_langs = array();
    public $mainheader_langs = array();
    public $footer_sorted = true;
    public $header_sorted = true;

    public function __construct($word, $text)
    {
        $this->word = $word;
        $this->text = $text;
    }

    public function isValid()
    {
        return $this->is_valid;
    }

    public function addFlag($flag)
    {
        $this->flags |= $flag;
    }

    public function setFlags($flags)
    {
        $this->flags = $flags;
    }

    //////////////////////////////////////////////////////////////////

    public function dissect()
    {
        $this->is_valid = true;
        if ($this->isGeneralPage())
        {
            $this->is_valid = false;
            return;
        }

        $this->removeNoWikiAndComments();

        if ($this->isRedirect())
        {
            $this->is_valid = false;
            return;
        }

        $this->splitIntoLanguageParts();
    }

    public function join()
    {
        $this->joinLanguageParts();

        $this->addNoWikiAndComments();
        return $this->text;
    }

    public function sortLanguages()
    {
        usort($this->langs, array($this, 'cmpLanguage'));
        $last = array_key_last($this->langs);
        foreach ($this->langs as $k=>$lang)
        {
            $text = trim($lang[1]);
            preg_match('/((\s|-)*)$/',$text,$erg);
            $text = substr($text,0,strlen($text)-strlen($erg[1]));
            if ($k!=$last)
              $text .= PHP_EOL.PHP_EOL.PHP_EOL.'----'.PHP_EOL.PHP_EOL;
            $this->langs[$k] = array($lang[0],$text);
        }
    }

    private function cmpLanguage($a, $b)
    {
        return self::$order[$a[0]]-self::$order[$b[0]];
    }

    public function moveKatToFooter()
    {
        $this->movePatternToFooter('/(\s*\[\[Κατηγορία:.*?\]\]\s*)/');
    }

    public function moveEllToFooter()
    {
        $this->movePatternToFooter('/(\s*{{κλείδα-ελλ}}\s*)/');
    }

    private function movePatternToFooter($pattern)
    {
        $new_prefix = $this->moveToFooter($pattern,$this->prefix);
        if ($new_prefix!==$this->prefix)
          $this->prefix = $new_prefix;

        foreach ($this->langs as $k=>list($lang,$text))
        {
            $new_text = $this->moveToFooter($pattern,$text);
            if ($new_text!==$text)
              $this->langs[$k] = array($lang,$new_text);
        }

        $this->sortFooter();
    }

    private function moveToFooter($pattern,$text)
    {
        $parts = preg_split($pattern,$text,-1,PREG_SPLIT_DELIM_CAPTURE);
        if (count($parts)==1) return $text;

        for ($i=1;$i<count($parts);$i+=2)
        {
            $trimmed = trim($parts[$i]);
            $pos = strpos($parts[$i],$trimmed);
            $remaining = substr($parts[$i],0,$pos).substr($parts[$i],$pos+strlen($trimmed));
            $this->postfix = $trimmed.PHP_EOL.$this->postfix;
            if (strpos($remaining,PHP_EOL)!==false)
              $parts[$i] = PHP_EOL;
            elseif (strpos($remaining,' ')!==false)
              $parts[$i] = ' ';
            else
              $parts[$i] = '';
        }

        return implode('',$parts);
    }

    public function sortFooter()
    {
        if ($this->postfix=='') return;

        preg_match_all('/({{κλείδα-ελλ}})|(\[\[Κατηγορία:.*\]\])/Usi',$this->postfix,$erg);
        $elems = array_unique($erg[0]);
        sort($elems);

        $this->postfix = implode(PHP_EOL,$elems);
    }

    //////////////////////////////////////////////////////////////////

    private function isGeneralPage()
    {
        if (str_starts_with($this->word,'Κύρια Σελίδα')) return true;
        if (str_starts_with($this->word,'Πύλη:')) return true;
        return false;
    }

    private function isRedirect()
    {
        if (str_starts_with($this->text,'#REDIRECT')) return true;
        if (str_starts_with($this->text,'#ΑΝΑΚΑΤΕΥΘΥΝΣΗ')) return true;
        if (str_starts_with($this->text,'#redirect')) return true;
        if (str_starts_with($this->text,'#ανακατευθυνση')) return true;
        return false;
    }

    private function removeNoWikiAndComments()
    {
        $parts = preg_split('|(<nowiki>.*</nowiki>)|Usi',$this->text,-1,PREG_SPLIT_DELIM_CAPTURE);
        for ($i=0;$i<count($parts);$i+=2)
          $parts[$i] = preg_split('|(<!--.*-->)|Us',$parts[$i],-1,PREG_SPLIT_DELIM_CAPTURE);

        $nr = 0;

        $this->insert = array();
        $used = array();
        for ($i=0;$i<count($parts);$i++)
        {
            if ($i%2==0)
            {
                for ($j=0;$j<count($parts[$i]);$j++)
                {
                    if ($j%2==0)
                      $used[] = $parts[$i][$j];
                    else
                    {
                        $this->insert[$nr] = $parts[$i][$j];
                        $used[] = chr(1).$nr.chr(2);
                        $nr++;
                    }
                }
            }
            else
            {
                $this->insert[$nr] = $parts[$i];
                $used[] = chr(1).$nr.chr(2);
                $nr++;
            }
        }
        $this->text = implode('', $used);
    }

    private function addNoWikiAndComments()
    {
        foreach ($this->insert as $marker=>$replace)
          $this->text = str_replace(chr(1).$marker.chr(2),$replace,$this->text);
    }

    private function splitIntoLanguageParts()
    {
        preg_match('/((\n{{κλείδα-ελλ}})|\n\[\[Κατηγορία:(.*)\]\]|\n)*$/',$this->text,$erg);
        $pos = strrpos($this->text,trim($erg[0]));
        $mainpart = substr($this->text,0,$pos);
        $this->postfix = substr($this->text,$pos);

        $parts = preg_split('/^==\s*{{-([a-z-]+)-}}\s*==\s*$/Um',$mainpart,-1,PREG_SPLIT_DELIM_CAPTURE);
        $this->prefix = $parts[0];
        $this->langs = array();
        for ($i=1;$i<count($parts);$i+=2)
          $this->langs[] = array($parts[$i],ltrim($parts[$i+1]));
    }

    private function joinLanguageParts()
    {
        $this->text = $this->prefix;
        foreach ($this->langs as $lang)
        {
            $this->text .= '=={{-'.$lang[0].'-}}=='.PHP_EOL.PHP_EOL;
            $this->text .= $lang[1];
        }

        if (trim($this->postfix)!=='')
        {
            $this->text = rtrim($this->text);
            $this->text .= PHP_EOL.PHP_EOL.trim($this->postfix);
        }
    }

    //////////////////////////////////////////////////////////////////

    public function analyze()
    {
        $this->checkPrefix();
        $this->checkLangs();
        $this->checkPostfix();
    }

    private function checkPrefix()
    {
        $found = false;
        if ($this->flags & self::CHECK_FOR_BROKEN_LANGS)
          foreach (self::$order as $l=>$_)
            if (strpos($this->prefix,'{{-'.$l.'-}}')!==false)
            {
                $found = true;
                $this->broken_langs[] = array('',$l);
            }

        if ($this->flags & self::CHECK_FOR_MAINHEADER_LANGS)
          if (preg_match('/^\s*==?[^=]+=+/',$this->prefix,$erg))
          {
              $found = true;
              $this->mainheader_langs[] = '';
          }

        if ($this->flags & self::CHECK_FOR_DISALLOWED_ITEMS_IN_LANGUAGES)
          if ($this->checkDisallowedPrefixItems())
            $found = true;

        if (!$found && ($this->flags & self::CHECK_HEADER_CLEANED))
          $this->checkPrefixCleaned();
    }

    private function checkPrefixCleaned()
    {
        $lines = explode("\n",$this->prefix);
        foreach ($lines as $line)
        {
            $line = preg_replace('/'.chr(1).'[0-9]+'.chr(2).'/',' ',$line);
            if (trim($line)==='') continue;

            if (preg_match('/^\s*{{δείτε\|.*}}\s*$/',$line)) continue;
            if (preg_match('/^\s*{{also\|.*}}\s*$/',$line)) continue;
            if (preg_match('/^\s*{{voir\|.*}}\s*$/',$line)) continue;

            if (preg_match('/^\s*{{μορφοποίηση.*}}\s*$/',$line)) continue;
            if (preg_match('/^\s*{{επιμέλεια.*}}\s*$/',$line)) continue;
            if (preg_match('/^\s*{{χρειάζεται.*}}\s*$/',$line)) continue;
            if (preg_match('/^\s*{{έλεγχος\|.*}}\s*$/',$line)) continue;
            if (preg_match('/^\s*{{έλεγχος}}\s*$/',$line)) continue;
            if (preg_match('/^\s*{{έλεγχος .*}}\s*$/',$line)) continue;
            if (preg_match('/^\s*{{επέκταση.*}}\s*$/',$line)) continue;
            if (preg_match('/^\s*{{προσχέδιο.*}}\s*$/',$line)) continue;
            if (preg_match('/^\s*{{αναθεώρηση.*}}\s*$/',$line)) continue;

            if (preg_match('/^\s*{{delete.*}}\s*$/',$line)) continue;
            if (preg_match('/^\s*{{διαγραφή.*}}\s*$/',$line)) continue;

            if ($line=="{{title|vertical-lr}}") continue;

            if ($this->word=='αμμοδοχείο' &&
                $line==":''Για το αμμοδοχείο του [[Βικιλεξικό|Βικιλεξικού]] πηγαίνετε στο [[Βικιλεξικό:Αμμοδοχείο]]''")
              continue;

            $this->header_sorted = false;
            return;
        }

        $stage = 0;
        foreach ($lines as $line)
        {
            $line = preg_replace('/'.chr(1).'[0-9]+'.chr(2).'/',' ',$line);
            if (trim($line)==='') continue;

            if ($line=="{{title|vertical-lr}}")
            {
                if ($stage!=0)
                {
                    $this->header_sorted = 'bot';
                    return;
                }
                $stage = 1;
            }

            if (str_starts_with($line,'{{δείτε|'))
            {
                if ($stage>1 && $this->word!='α')
                {
                    $this->header_sorted = 'bot';
                    return;
                }
                $stage = 2;
            }
            if (str_starts_with($line,'{{also|') || str_starts_with($line,'{{voir|'))
            {
                $this->header_sorted = 'bot';
                return;
            }
        }
    }

    private function checkLangs()
    {
        if ($this->flags & self::CHECK_FOR_BROKEN_LANGS)
          foreach ($this->langs as list($ll,$t))
            foreach (self::$order as $l=>$_)
              if (strpos($t,'{{-'.$l.'-}}')!==false)
                $this->broken_langs[] = array($ll,$l);

        if ($this->flags & self::CHECK_FOR_MAINHEADER_LANGS)
          foreach ($this->langs as list($ll,$t))
            if (preg_match('/^\s*==?[^=]+=+/',$t,$erg))
              $this->mainheader_langs[] = $ll;

        if ($this->flags & self::CHECK_FOR_DISALLOWED_ITEMS_IN_LANGUAGES)
          $this->checkDisallowedLanguageItems();

        if ($this->flags & self::CHECK_ORDER_OF_LANGS)
          $this->checkOrderOfLangs();
    }

    private function checkPostfix()
    {
        if ($this->flags & self::CHECK_FOOTER_SORTED)
          if (!$this->checkFooterSorted())
            $this->footer_sorted = false;
    }

    private function checkDisallowedPrefixItems()
    {
        return $this->checkDisallowedItems($this->prefix);
    }

    private function checkDisallowedLanguageItems($prefix=false)
    {
        $found = false;
        foreach ($this->langs as list($ll,$t))
          if ($this->checkDisallowedItems($t,$ll))
            $found = true;
        return $found;
    }

    private function checkDisallowedItems($text, $lang='')
    {
        $found = false;
        if ($lang!=='')
        {
            if (strpos($text,'{{δείτε'))
            {
                $found = true;
                $this->disallowed_in_langs['δείτε'][] = $lang;
            }
            if (strpos($text,'{{also'))
            {
                $found = true;
                $this->disallowed_in_langs['also'][] = $lang;
            }
        }
        if (strpos($text,'[[Κατηγορία:'))
        {
            $found = true;
            $this->disallowed_in_langs['Κατηγορία'][] = $lang;
        }
        if (strpos($text,'{{κλείδα-ελλ}}'))
        {
            $found = true;
            $this->disallowed_in_langs['κλείδα-ελλ'][] = $lang;
        }

        return $found;
    }

    private function checkOrderOfLangs()
    {
        $report = false;
        $greek = false;
        $non_greek = false;
        $last = -1;
        $codes = array();
        foreach ($this->langs as list($ln,$_))
        {
            if (isset($codes[$ln]))
              @$this->double_langs[$ln]++;
            $codes[$ln] = true;

            if (!isset(self::$order[$ln]))
              @$this->unknown_langs[] = $ln;
            else
            {
                $nr = self::$order[$ln];
                if ($nr<INTERNATIONAL) $greek = true; else $non_greek = true;
                if ($nr<$last) $report = true;
                $last = $nr;
            }
        }

        if ($report)
        {
            if ($greek && $non_greek)
              $this->unsorted_word['mixed'] = true;
            else if ($greek)
              $this->unsorted_word['greek'] = true;
            else if ($non_greek)
              $this->unsorted_word['non_greek'] = true;
        }
    }

    private function checkFooterSorted()
    {
        if ($this->postfix=='') return true;

        preg_match_all('/({{κλείδα-ελλ}})|(\[\[Κατηγορία:.*\]\])/Usi',$this->postfix,$erg);
        $elems = $erg[0];
        for ($i=0;$i<count($elems)-1;$i++)
          if (strcmp($elems[$i],$elems[$i+1])>=0)
            return false;

        return true;
    }
}

?>
