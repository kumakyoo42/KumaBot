<?php

class Footer
{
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

    public function prependText($text)
    {
        $this->text = $text.$this->text;
    }

    //////////////////////////////////////////////////////////////////

    public function analyze()
    {
        if (Settings::$flags & Settings::CHECK_FOOTER_SORTED)
          if (!$this->checkFooterSorted())
            Store::$unsorted_footer[] = $this->word;
    }

    private function checkFooterSorted()
    {
        if ($this->text=='') return true;

        preg_match_all('/({{κλείδα-ελλ}})|(\[\[Κατηγορία:.*\]\])/Usi',$this->text,$erg);
        $elems = $erg[0];
        for ($i=0;$i<count($elems)-1;$i++)
          if (strcmp($elems[$i],$elems[$i+1])>=0)
            return false;

        return true;
    }

    public function sort()
    {
        if ($this->text=='') return;

        preg_match_all('/({{κλείδα-ελλ}})|(\[\[Κατηγορία:.*\]\])/Usi',$this->text,$erg);
        $elems = array_unique($erg[0]);
        sort($elems);

        $this->text = trim(implode(PHP_EOL,$elems));
    }
}
?>
