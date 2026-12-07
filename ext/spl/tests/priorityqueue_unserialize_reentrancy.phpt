--TEST--
SplPriorityQueue::__unserialize() re-entrancy bypasses the heap write lock
--FILE--
<?php
class ReentrantPriorityQueue extends SplPriorityQueue {
    public static array $state;
    public static bool $armed = false;

    public function compare(mixed $priority1 = null, mixed $priority2 = null): int {
        if (self::$armed) {
            self::$armed = false;
            $this->__unserialize(self::$state);
            echo "REENTRANT_UNSERIALIZE_ACCEPTED\n";
        }
        return 0;
    }
}

/* The nested unserialize adds exactly one element to the in-progress heap. */
$seed = new SplPriorityQueue();
$seed->insert("nested", 1);
ReentrantPriorityQueue::$state = $seed->__serialize();

$q = new ReentrantPriorityQueue();
/* Leave one slot available in the initial 64-element allocation. */
for ($i = 0; $i < 63; $i++) {
    $q->insert("item-$i", $i);
}

ReentrantPriorityQueue::$armed = true;
$q->insert("outer", 100);
echo "COUNT_AFTER_REENTRY=", $q->count(), "\n";

/* Keep this PHPT focused on the observable count invariant. The ASan script
 * separately triggers the out-of-bounds read through __serialize(). */
$q->extract();
?>
--EXPECT--
REENTRANT_UNSERIALIZE_ACCEPTED
COUNT_AFTER_REENTRY=65
