--TEST--
Legacy DOM rejects a DocumentType appended to a DocumentFragment
--EXTENSIONS--
dom
--FILE--
<?php
$doc = new DOMDocument();
$doc->loadXML('<!DOCTYPE root [<!ENTITY probe "value">]><root/>');

$doctype = $doc->doctype;
$fragment = $doc->createDocumentFragment();

try {
    $fragment->append($doctype);
    echo "accepted\n";
} catch (DOMException $e) {
    echo "rejected\n";
}

unset($doctype, $fragment, $doc);
gc_collect_cycles();

echo "completed\n";
?>
--EXPECT--
rejected
completed
