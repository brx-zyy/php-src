--TEST--
Legacy DOM rejects DocumentType insertion under an element
--EXTENSIONS--
dom
--FILE--
<?php
$doc = new DOMDocument();
$doc->loadXML('<!DOCTYPE root [<!ENTITY probe "value">]><root/>');

$doctype = $doc->doctype;
$root = $doc->documentElement;

try {
    $root->append($doctype);
    echo "accepted\n";
} catch (DOMException $e) {
    echo "rejected\n";
}

unset($doctype, $root, $doc);
gc_collect_cycles();

echo "completed\n";
?>
--EXPECT--
rejected
completed
