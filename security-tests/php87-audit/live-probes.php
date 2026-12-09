<?php
/*
 * PHP 8.7-dev security audit live probes.
 * These are bounded regression probes, not exploit payloads. Each probe emits
 * an explicit status; a sanitizer crash or assertion is captured by CI.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

function report(string $id, string $status, string $detail): void {
    printf("[%s] %s: %s\n", $id, $status, $detail);
}

/* F-1: re-enter SplPriorityQueue::__unserialize() from user compare(). */
try {
    class AuditReentrantQueue extends SplPriorityQueue {
        public bool $armed = false;
        public array $nestedState = [];
        public int $calls = 0;
        public function compare(mixed $a, mixed $b): int {
            $this->calls++;
            if ($this->armed) {
                $this->armed = false;
                $this->__unserialize($this->nestedState);
            }
            return $a <=> $b;
        }
    }
    $q = new AuditReentrantQueue();
    $q->setExtractFlags(SplPriorityQueue::EXTR_BOTH);
    $q->insert('seed-a', 1);
    $q->insert('seed-b', 2);
    $serialized = serialize($q);
    $state = unserialize($serialized, ['allowed_classes' => [AuditReentrantQueue::class]]);
    $reflection = new ReflectionMethod(SplPriorityQueue::class, '__unserialize');
    $q->nestedState = [[], ['flags' => SplPriorityQueue::EXTR_BOTH, 'heap_elements' => [
        ['data' => 'nested-a', 'priority' => 3],
        ['data' => 'nested-b', 'priority' => 4],
    ]]];
    $q->armed = true;
    try {
        $q->__unserialize([[], ['flags' => SplPriorityQueue::EXTR_BOTH, 'heap_elements' => [
            ['data' => 'outer-a', 'priority' => 5],
            ['data' => 'outer-b', 'priority' => 6],
        ]]]);
        report('F-1', 'EXECUTED', 're-entrant __unserialize callback path completed; compare calls=' . $q->calls . '; method=' . ($reflection->isPublic() ? 'public' : 'non-public'));
    } catch (Throwable $e) {
        report('F-1', 'BLOCKED', get_class($e) . ': ' . $e->getMessage());
    }
} catch (Throwable $e) {
    report('F-1', 'UNAVAILABLE', get_class($e) . ': ' . $e->getMessage());
}

/* F-2: attempt legacy DOM insertion of a DocumentType under an element. */
try {
    if (!class_exists('DOMDocument')) {
        report('F-2', 'UNAVAILABLE', 'DOM extension is not loaded');
    } else {
        $doc = new DOMDocument();
        $doctype = $doc->implementation->createDocumentType('audit-root');
        $root = $doc->createElement('root');
        $doc->appendChild($root);
        try {
            $root->appendChild($doctype);
            report('F-2', 'OBSERVED', 'appendChild accepted DocumentType under an element; parent=' . ($doctype->parentNode?->nodeName ?? 'null'));
        } catch (Throwable $e) {
            report('F-2', 'BLOCKED', get_class($e) . ': ' . $e->getMessage());
        }
        unset($root, $doctype, $doc);
        gc_collect_cycles();
        report('F-2', 'CLEANUP', 'document teardown completed');
    }
} catch (Throwable $e) {
    report('F-2', 'ERROR', get_class($e) . ': ' . $e->getMessage());
}

/* F-3: destructor suspends during cyclic GC; inspect weak reference after resume. */
try {
    if (!class_exists('Fiber')) {
        report('F-3', 'UNAVAILABLE', 'Fibers are unavailable');
    } else {
        $weak = null;
        $events = [];
        $makeCycle = static function () use (&$weak, &$events): void {
            $GLOBALS['audit_events'] = [];\n            $o = new class {
                public mixed $self = null;
                public function __construct() {}
                public function __destruct() {
                    $GLOBALS['audit_events'][] = 'destructor-enter';
                    Fiber::suspend('audit-suspended');
                    $GLOBALS['audit_events'][] = 'destructor-resumed';
                }
            };
            $o->self = $o;
            $weak = WeakReference::create($o);
            unset($o);
        };
        $makeCycle();
        $collected = gc_collect_cycles();
        $first = $weak?->get();
        unset($first);
        $eventsBeforeResume = implode(',', $GLOBALS['audit_events']);
        report('F-3', 'OBSERVED', 'gc_collect_cycles=' . $collected . '; events=' . $eventsBeforeResume . '; weakref=' . ($weak?->get() ? 'alive' : 'cleared'));
        gc_collect_cycles();
    }
} catch (Throwable $e) {
    report('F-3', 'ERROR', get_class($e) . ': ' . $e->getMessage());
}

/* F-4: 64-bit length truncation probe on a tiny array; bounded memory use. */
try {
    if (PHP_INT_SIZE < 8) {
        report('F-4', 'UNAVAILABLE', 'requires 64-bit zend_long');
    } else {
        $a = range(0, 99);
        $length = 0x100000000 + 7;
        $removed = array_splice($a, 5, $length);
        report('F-4', 'OBSERVED', 'requested=' . $length . '; removed=' . count($removed) . '; remaining=' . count($a) . '; first=' . ($a[0] ?? 'none'));
    }
} catch (Throwable $e) {
    report('F-4', 'ERROR', get_class($e) . ': ' . $e->getMessage());
}
