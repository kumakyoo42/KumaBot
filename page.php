<?php

require_once('settings.php');
require_once('store.php');

require_once('header.php');
require_once('language.php');
require_once('footer.php');

class Page
{
    private $word;
    private $text;

    private $is_valid = false;
    private $insert;

    private $header;
    private $langs;
    private $footer;

    public function __construct($word, $text)
    {
        $this->word = $word;
        $this->text = $text;
    }

    public function isValid()
    {
        return $this->is_valid;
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

        $this->removeNowikiAndComments();

        if ($this->isRedirect())
        {
            $this->is_valid = false;
            return;
        }

        $this->splitIntoParts();
    }

    public function join()
    {
        $this->joinParts();
        $this->addNoWikiAndComments();
        return $this->text;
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

    private function removeNowikiAndComments()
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

    private function splitIntoParts()
    {
        preg_match('/((\n{{κλείδα-ελλ}})|\n\[\[Κατηγορία:(.*)\]\]|\n)*$/',$this->text,$erg);
        $pos = strrpos($this->text,trim($erg[0]));
        $mainpart = substr($this->text,0,$pos);
        $this->footer = new Footer($this->word,trim(substr($this->text,$pos)));

        $parts = preg_split('/^==\s*{{-([a-z-]+)-}}\s*==\s*$/Um',$mainpart,-1,PREG_SPLIT_DELIM_CAPTURE);
        $this->header = new Header($this->word,$parts[0]);
        $this->langs = array();
        for ($i=1;$i<count($parts);$i+=2)
          $this->langs[] = new Language($this->word,$parts[$i],ltrim($parts[$i+1]));
    }

    private function joinParts()
    {
        $this->text = $this->header->getText();

        $last = array_key_last($this->langs);
        foreach ($this->langs as $k=>$lang)
          $this->text .= $lang->join($k==$last);

        $this->text = rtrim($this->text).PHP_EOL.PHP_EOL.$this->footer->getText();
    }

    //////////////////////////////////////////////////////////////////

    public function sortLanguages()
    {
        usort($this->langs, array($this, 'cmpLanguage'));
    }

    public function moveKatToFooter()
    {
        $this->movePatternToFooter('/(\s*\[\[Κατηγορία:.*?\]\]\s*)/');
    }

    public function moveEllToFooter()
    {
        $this->movePatternToFooter('/(\s*{{κλείδα-ελλ}}\s*)/');
    }

    public function fixWrongCaptions()
    {
        foreach ($this->langs as $lang)
          $lang->fixWrongCaptions();
    }

    public function sortFooter()
    {
        $this->footer->sort();
    }

    //////////////////////////////////////////////////////////////////

    private function cmpLanguage($a, $b)
    {
        return Settings::$order[$a->getLang()]-Settings::$order[$b->getLang()];
    }

    private function movePatternToFooter($pattern)
    {
        $new_header = $this->moveToFooter($pattern,$this->header->getText());
        $this->header->setText($new_header);

        foreach ($this->langs as $k=>$lang)
        {
            $new_text = $this->moveToFooter($pattern,$lang->getText());
            $this->langs[$k]->setText($new_text);
        }

        $this->footer->sort();
    }

    private function moveToFooter($pattern,$text)
    {
        $parts = preg_split($pattern,$text,-1,PREG_SPLIT_DELIM_CAPTURE);
        if (count($parts)==1) return $text;

        for ($i=1;$i<count($parts);$i+=2)
        {
            $trimmed = trim($parts[$i]);
            $this->footer->prependText($trimmed.PHP_EOL);

            $pos = strpos($parts[$i],$trimmed);
            $remaining = substr($parts[$i],0,$pos).substr($parts[$i],$pos+strlen($trimmed));
            if (strpos($remaining,PHP_EOL)!==false)
              $parts[$i] = PHP_EOL;
            elseif (strpos($remaining,' ')!==false)
              $parts[$i] = ' ';
            else
              $parts[$i] = '';
        }

        return implode('',$parts);
    }

    //////////////////////////////////////////////////////////////////

    public function analyze()
    {
        $this->checkHeader();
        $this->checkLangs();
        $this->checkFooter();
    }

    private function checkHeader()
    {
        if (Settings::$flags & Settings::CHECK_FOR_DISALLOWED_ITEMS_IN_LANGUAGES)
          $this->checkDisallowedItems($this->header->getText());

        $this->header->analyze();
    }

    private function checkLangs()
    {
        if (Settings::$flags & Settings::CHECK_ORDER_OF_LANGS)
          $this->checkOrderOfLangs();

        foreach ($this->langs as $lang)
          $lang->analyze();

        if (Settings::$flags & Settings::CHECK_FOR_DISALLOWED_ITEMS_IN_LANGUAGES)
          $this->checkDisallowedLanguageItems();
    }

    private function checkFooter()
    {
        $this->footer->analyze();
    }

    //////////////////////////////////////////////////////////////////

    private function checkDisallowedLanguageItems()
    {
        $found = false;
        foreach ($this->langs as $lang)
          if ($this->checkDisallowedItems($lang->getText(),$lang->getLang()))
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
                Store::$disallowed_in_langs['δείτε'][$this->word][] = $lang;
            }
            if (strpos($text,'{{also'))
            {
                $found = true;
                Store::$disallowed_in_langs['also'][$this->word][] = $lang;
            }
        }
        if (strpos($text,'[[Κατηγορία:'))
        {
            $found = true;
            Store::$disallowed_in_langs['Κατηγορία'][$this->word][] = $lang;
        }
        if (strpos($text,'{{κλείδα-ελλ}}'))
        {
            $found = true;
            Store::$disallowed_in_langs['κλείδα-ελλ'][$this->word][] = $lang;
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

        foreach ($this->langs as $lang)
        {
            $ln = $lang->getLang();
            if (isset($codes[$ln]))
              @Store::$double_langs[$this->word][$ln]++;
            $codes[$ln] = true;

            if (!isset(Settings::$order[$ln]))
              @Store::$unknown_langs[$ln][] = $this->word;
            else
            {
                $nr = Settings::$order[$ln];
                if ($nr<Settings::INTERNATIONAL) $greek = true; else $non_greek = true;
                if ($nr<$last) $report = true;
                $last = $nr;
            }
        }

        if ($report)
        {
            if ($greek && $non_greek)
              Store::$unsorted_words['mixed'][] = $this->word;
            else if ($greek)
              Store::$unsorted_words['greek'][] = $this->word;
            else if ($non_greek)
              Store::$unsorted_words['non_greek'][] = $this->word;
        }
    }
}

?>
