<?php

class Header
{
    static private $header_patterns =
      array(
            'δείτε', 'also', 'voir', 'delete', 'διαγραφή',
            'μορφοποίηση', 'επιμέλεια', 'χρειάζεται', 'έλεγχος',
            'επέκταση', 'προσχέδιο', 'αναθεώρηση',
            );

    private $word;
    private $text;

    public function __construct($word, $text)
    {
        $this->word = $word;
        $this->text = $text;
    }

    public function getText()
    {
        return $this->text;
    }

    public function setText($text)
    {
        $this->text = $text;
    }

    //////////////////////////////////////////////////////////////////

    public function analyze()
    {
        $found = false;
        if (Settings::$flags & Settings::CHECK_FOR_BROKEN_LANGS)
          foreach (Settings::$order as $l=>$_)
            if (strpos($this->text,'{{-'.$l.'-}}')!==false)
            {
                $found = true;
                Store::$broken_langs[$this->word][] = array('',$l);
            }

        if (Settings::$flags & Settings::CHECK_FOR_MAINHEADER_LANGS)
          if (preg_match('/^\s*==?[^=]+=+/',$this->text,$erg))
          {
              $found = true;
              Store::$mainheader_langs[$this->word][] = '';
          }

        if ($found) return;

        if (Settings::$flags & Settings::CHECK_HEADER_CLEANED)
          $this->checkCleaned();
    }

    private function checkCleaned()
    {
        $lines = explode("\n",$this->text);
        if ($this->containsWrongLine($lines))
        {
            Store::$uncleaned_header[] = $this->word;
            return;
        }

        $this->checkSorted($lines);
    }

    private function containsWrongLine($lines)
    {
        foreach ($lines as $line)
        {
            $line = preg_replace('/'.chr(1).'[0-9]+'.chr(2).'/',' ',$line);
            if (trim($line)==='') continue;

            foreach (self::$header_patterns as $pattern)
              if (preg_match('/^\s*{{'.$pattern.'.*}}\s*$/',$line)) continue 2;

            if ($line=="{{title|vertical-lr}}") continue;

            if ($this->word=='αμμοδοχείο' &&
                $line==":''Για το αμμοδοχείο του [[Βικιλεξικό|Βικιλεξικού]] πηγαίνετε στο [[Βικιλεξικό:Αμμοδοχείο]]''")
              continue;

            return true;
        }

        return false;
    }

    private function checkSorted($lines)
    {
        $stage = 0;
        foreach ($lines as $line)
        {
            $line = preg_replace('/'.chr(1).'[0-9]+'.chr(2).'/',' ',$line);
            if (trim($line)==='') continue;

            if ($line=="{{title|vertical-lr}}")
            {
                if ($stage!=0)
                {
                    Store::$unsorted_header[] = $this->word;
                    return;
                }
                $stage = 1;
            }

            if (str_starts_with($line,'{{δείτε|'))
            {
                if ($stage>1 && $this->word!='α')
                {
                    Store::$unsorted_header[] = $this->word;
                    return;
                }
                $stage = 2;
            }

            if (str_starts_with($line,'{{also|') || str_starts_with($line,'{{voir|'))
            {
                Store::$unsorted_header[] = $this->word;
                return;
            }
        }
    }
}
?>
