--TEST--
Legacy DOM: inserting a DocumentType under an element leaves a stale DTD child pointer during document destruction
--EXTENSIONS--
dom
--FILE--
<?php
$doc = new DOMDocument();
$doc->loadXML('<!DOCTYPE root [<!ENTITY probe "value">]><root/>');

$doctype = $doc->doctype;
$root = $doc->documentElement;

/* Legacy DOM accepts this insertion, although a DocumentType belongs to a Document. */
$root->appendChild($doctype);

unset($doctype, $root, $doc);
gc_collect_cycles();

echo "completed\n";
?>
--EXPECT--
completed
