--TEST--
Legacy DOM rejects multi-node append containing a DocumentType under an element
--EXTENSIONS--
dom
--FILE--
<?php
$doc = new DOMDocument();
$doc->loadXML('<!DOCTYPE root [<!ENTITY probe "value">]><root/>');

$doctype = $doc->doctype;
$root = $doc->documentElement;
$comment = $doc->createComment('tail');

try {
    $root->append($doctype, $comment);
    echo "accepted\n";
} catch (DOMException $e) {
    echo "rejected\n";
}

unset($doctype, $root, $comment, $doc);
gc_collect_cycles();

echo "completed\n";
?>
--EXPECT--
rejected
completed
