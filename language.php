<?php

class Language
{
    private $word;
    private $lang;
    private $text;

    public function __construct($word, $lang, $text)
    {
        $this->word = $word;
        $this->lang = $lang;
        $this->text = $this->standardize($text);
    }

    private function standardize($text)
    {
        $text = trim($text);
        preg_match('/((\s|-)*)$/',$text,$erg);
        return substr($text,0,strlen($text)-strlen($erg[1]));
    }

    public function getLang()
    {
        return $this->lang;
    }

    public function getText()
    {
        return $this->text;
    }

    public function setText($text)
    {
        $this->text = $text;
    }

    public function join($last)
    {
        $ret = '=={{-'.$this->lang.'-}}=='.PHP_EOL.PHP_EOL.$this->text;
        if (!$last)
          $ret .= PHP_EOL.PHP_EOL.PHP_EOL.'----'.PHP_EOL.PHP_EOL;
        return $ret;
    }

    public function fixWrongCaptions()
    {
        $parts = preg_split('/^((?:=+?)\s*(?:.*)\s*(?:[0-9]*)(?:=+)\s*)$/Um',
                            $this->text,-1,PREG_SPLIT_DELIM_CAPTURE);

        foreach ($parts as $k=>$part)
        {
            if (preg_match('/^(=+?)\s*(.*)\s*([0-9]*)(=+)\s*$/Um',$part,$erg))
            {
                $level = $this->getCaptionLevel($erg[2]);
                if ($level>0)
                {
                    $equal = substr('======',0,$level);
                    $parts[$k] = $equal.$erg[2].($erg[3]!==''?(' '.$erg[3]):'').$equal;
                }
            }
        }

        $this->text = implode('',$parts);
    }

    private function getCaptionLevel($c)
    {
        foreach (Settings::$level3 as $name)
          if ($c=='{{'.$name.'}}' || str_starts_with($c, '{{'.$name.'|'))
            return 3;

        foreach (Settings::$part_of_speech as $name)
          if ($c=='{{'.$name.'}}' || str_starts_with($c, '{{'.$name.'|'))
            return 3;

        foreach (Settings::$level4 as $name)
          if ($c=='{{'.$name.'}}' || str_starts_with($c, '{{'.$name.'|'))
            return 4;

        return -1;
    }

    //////////////////////////////////////////////////////////////////

    public function analyze()
    {
        if (Settings::$flags & Settings::CHECK_FOR_BROKEN_LANGS)
          foreach (Settings::$order as $l=>$_)
            if (strpos($this->text,'{{-'.$l.'-}}')!==false)
              Store::$broken_langs[$this->word][] = array($this->lang,$l);

        if (Settings::$flags & Settings::CHECK_FOR_MAINHEADER_LANGS)
          if (preg_match('/^\s*==?[^=]+=+/',$this->text,$erg))
            Store::$mainheader_langs[$this->word][] = $this->lang;
    }
}

?>
