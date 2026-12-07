--TEST--
Legacy DOM: removing a reparented DocumentType leaves a freed DTD in the element child list
--EXTENSIONS--
dom
--FILE--
<?php
$doc = new DOMDocument();
$doc->loadXML('<!DOCTYPE root [<!ENTITY probe "value">]><root/>');

$doctype = $doc->doctype;
$root = $doc->documentElement;

/* The legacy ParentNode path corrupts the DTD's parent link. */
$root->append($doctype);

if ($doctype->parentNode !== $doc) {
    echo "unexpected-parent\n";
    exit(1);
}

/* xmlUnlinkNode clears doc->intSubset, but the DTD remains linked in $root->children. */
$doc->removeChild($doctype);
unset($doctype);

/* Traverse the stale child pointer while the document is still live. */
$children = $root->childNodes;
var_dump($children->length);

unset($children, $root, $doc);
gc_collect_cycles();
?>
--EXPECT--
int(1)
