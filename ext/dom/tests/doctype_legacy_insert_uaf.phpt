--TEST--
Legacy DOM: DocumentType insertion and removal corrupts DTD ownership during teardown
--EXTENSIONS--
dom
--FILE--
<?php
function run_case(): void
{
    $doc = new DOMDocument();
    $doc->loadXML('<!DOCTYPE root [<!ENTITY probe "value">]><root/>');

    $doctype = $doc->doctype;
    $root = $doc->documentElement;

    /* Legacy DOM accepts a DocumentType under an element. */
    $root->appendChild($doctype);

    /* The DTD's parent pointer now incorrectly says that it belongs to the document. */
    if ($doctype->parentNode !== $doc) {
        echo "unexpected-parent\n";
        return;
    }

    /* This appears valid through parentNode, but the DTD is still linked under $root. */
    $doc->removeChild($doctype);

    /* Releasing the now-unlinked DTD wrapper may free storage still referenced by the tree. */
    unset($doctype);

    unset($root, $doc);
    gc_collect_cycles();
}

run_case();
echo "completed\n";
?>
--EXPECT--
completed
