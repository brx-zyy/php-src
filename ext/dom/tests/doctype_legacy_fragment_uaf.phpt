--TEST--
Legacy DOMParentNode::append of a DocumentType into a DocumentFragment corrupts DTD ownership
--EXTENSIONS--
dom
--FILE--
<?php
$doc = new DOMDocument();
$doc->loadXML('<!DOCTYPE root [<!ENTITY probe "value">]><root/>');

$doctype = $doc->doctype;
$fragment = $doc->createDocumentFragment();

/* The fragment is not a Document, but legacy DOM accepts the DTD child. */
$fragment->append($doctype);

unset($doctype, $fragment, $doc);
gc_collect_cycles();

echo "completed\n";
?>
--EXPECT--
completed
