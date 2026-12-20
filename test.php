<?php

/*
$lexi = array(
              'SORTFOOT' => 'Σάββατο',
              'CLEANHEAD' => 'πέλαγος',
              'SORTHEAD' => 'orient',
              'FIXLANG' => 'ψευδολόγος',
              'ADDLANG' => 'gr',
              'SORTLANGS' => 'a',
              'MERGELANGS' => 'Orion',
              'FIXALSO' => 'Ares',
              'FIXKAT' => 'a',
              'FIXELL' => 'σιαγόνα',
              'FIXHEADER' => 'μέτοικοι',
              );

$f = fopen('tests.json','w');

$doc = new DOMDocument;

$xml = new XMLReader();
$xml->open($argv[1]);

while ($xml->read() && $xml->name !== 'page');

while ($xml->name === 'page')
{
    $node = simplexml_import_dom($doc->importNode($xml->expand(), true));
    $xml->next('page');

    if ($node->ns!='0') continue;

    $word = strval($node->title);
    $text = strval($node->revision->text);

    foreach ($lexi as $cmd=>$w)
      if ($w===$word)
        fwrite($f,json_encode([$word,$cmd,$text],JSON_UNESCAPED_UNICODE)."\n");
}
$xml->close();

fclose($f);
 */

/*
require_once('page.php');

$out = fopen('tests2.json','w');
$f = file('tests.json');
$c = 0;
foreach ($f as $line)
{
    $c++;
    $data = json_decode(trim($line));
    echo $c.': '.$data[0].' '.$data[1].PHP_EOL;
    $page = new Page($data[0],$data[2]);
    switch ($data[1])
    {
     case 'SORTLANGS':
        Settings::$flags = Settings::CHECK_FOR_BROKEN_LANGS|Settings::CHECK_ORDER_OF_LANGS;
        $page->dissect();
        $page->analyze();
        $page->sortLanguages();
        break;
     case 'FIXKAT': case 'FIXELL': case 'SORTFOOT':
        Settings::$flags = Settings::CHECK_FOR_DISALLOWED_ITEMS_IN_LANGUAGES|Settings::CHECK_FOOTER_SORTED;
        $page->dissect();
        $page->analyze();
        if ($data[1]=='FIXKAT')
          $page->moveKatToFooter();
        if ($data[1]=='FIXELL')
          $page->moveEllToFooter();
        if ($data[1]=='SORTFOOT')
          $page->sortFooter();
        break;
     case 'CORRECTCAPTIONS':
        Settings::$flags = Settings::CHECK_CAPTIONS;
        $page->dissect();
        $page->analyze();
        $page->fixWrongCaptions();
        break;
     default:
        $page->dissect();
        break;
    }
    $new_text = $page->join();
    fwrite($out,json_encode([$data[0],$data[1],$data[2],$new_text],JSON_UNESCAPED_UNICODE)."\n");
    $res = fopen('A'.$c,'w');
    fwrite($res,$data[2]);
    fclose($res);
    $res = fopen('B'.$c,'w');
    fwrite($res,$new_text);
    fclose($res);
}
fclose($out);
 */

require_once('page.php');

$f = file('tests.json');
$c = 0;
foreach ($f as $line)
{
    $c++;
    $data = json_decode(trim($line));
    echo '[....] '.$c.': '.$data[0].' '.$data[1];
    $page = new Page($data[0],$data[2]);
    switch ($data[1])
    {
     case 'SORTLANGS':
        Settings::$flags = Settings::CHECK_FOR_BROKEN_LANGS|Settings::CHECK_ORDER_OF_LANGS;
        $page->dissect();
        $page->analyze();
        $page->sortLanguages();
        break;
     case 'FIXKAT': case 'FIXELL': case 'SORTFOOT':
        Settings::$flags = Settings::CHECK_FOR_DISALLOWED_ITEMS_IN_LANGUAGES|Settings::CHECK_FOOTER_SORTED;
        $page->dissect();
        $page->analyze();
        if ($data[1]=='FIXKAT')
          $page->moveKatToFooter();
        if ($data[1]=='FIXELL')
          $page->moveEllToFooter();
        if ($data[1]=='SORTFOOT')
          $page->sortFooter();
        break;
     case 'CORRECTCAPTIONS':
        Settings::$flags = Settings::CHECK_CAPTIONS;
        $page->dissect();
        $page->analyze();
        $page->fixWrongCaptions();
        break;
     default:
        $page->dissect();
        break;
    }
    $new_text = $page->join();
    if ($new_text!==$data[3])
    {
        $res = fopen('A','w');
        fwrite($res,$data[2]);
        fclose($res);
        $res = fopen('B','w');
        fwrite($res,$new_text);
        fclose($res);
        echo "\r[\033[31mFAIL\033[0m]".PHP_EOL;
    }
    else
      echo "\r[\033[32m OK \033[0m]".PHP_EOL;
}

?>
