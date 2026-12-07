--TEST--
Legacy DOMParentNode::append of a DocumentType leaves stale DTD ownership during teardown
--EXTENSIONS--
dom
--FILE--
<?php
$doc = new DOMDocument();
$doc->loadXML('<!DOCTYPE root [<!ENTITY probe "value">]><root/>');

$doctype = $doc->doctype;
$root = $doc->documentElement;

/* Exercise ext/dom/parentnode/tree.c, not legacy DOMNode::appendChild(). */
$root->append($doctype);

if ($doctype->parentNode !== $doc) {
    echo "unexpected-parent\n";
    exit(1);
}

unset($doctype, $root, $doc);
gc_collect_cycles();

echo "completed\n";
?>
--EXPECT--
completed
