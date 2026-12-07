--TEST--
SplPriorityQueue::__unserialize() re-entrancy can exceed the fixed heap capacity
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
/* Fill the default 64-slot allocation without triggering re-entrancy. */
for ($i = 0; $i < 63; $i++) {
    $q->insert("item-$i", $i);
}

ReentrantPriorityQueue::$armed = true;
$q->insert("outer", 100);
echo "COUNT_AFTER_REENTRY=", $q->count(), "\n";

/* This extraction is the memory-safety trigger after the re-entrant insert. */
$q->extract();
?>
--EXPECT--
REENTRANT_UNSERIALIZE_ACCEPTED
COUNT_AFTER_REENTRY=65
