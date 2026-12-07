<?php
class ReentrantPriorityQueue extends SplPriorityQueue {
    public static array $state;
    public static bool $armed = false;

    public function compare(mixed $priority1 = null, mixed $priority2 = null): int {
        if (self::$armed) {
            self::$armed = false;
            $this->__unserialize(self::$state);
            echo "NESTED_UNSERIALIZE_RETURNED count=", $this->count(), "\n";
        }
        return 0;
    }
}

$seed = new SplPriorityQueue();
$seed->insert("nested", 1);
ReentrantPriorityQueue::$state = $seed->__serialize();

$q = new ReentrantPriorityQueue();
for ($i = 0; $i < 63; $i++) {
    $q->insert("item-$i", $i);
}

ReentrantPriorityQueue::$armed = true;
$q->insert("outer", 100);
echo "COUNT_AFTER_OUTER_INSERT=", $q->count(), "\n";

/* __serialize() walks every element using heap->count. */
serialize($q);
echo "SERIALIZE_RETURNED_WITHOUT_ASAN\n";
