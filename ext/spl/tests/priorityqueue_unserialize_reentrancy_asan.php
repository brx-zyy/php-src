<?php
class ReentrantPriorityQueue extends SplPriorityQueue {
    public static array $state;
    public static bool $armed = false;

    public function compare(mixed $priority1 = null, mixed $priority2 = null): int {
        if (self::$armed && $this->count() === 63) {
            self::$armed = false;
            try {
                $this->__unserialize(self::$state);
                echo "NESTED_UNSERIALIZE_ACCEPTED\n";
            } catch (RuntimeException $e) {
                echo "NESTED_UNSERIALIZE_REJECTED\n";
            }
        }
        return 0;
    }
}

$nestedSeed = new SplPriorityQueue();
$nestedSeed->insert("nested", 1);
ReentrantPriorityQueue::$state = $nestedSeed->__serialize();

$seed = new ReentrantPriorityQueue();
for ($i = 0; $i < 64; $i++) {
    $seed->insert("item-$i", $i);
}
$payload = serialize($seed);

ReentrantPriorityQueue::$armed = true;
$q = unserialize($payload);
echo "COUNT_AFTER_UNSERIALIZE=", $q->count(), "\n";
serialize($q);
echo "SERIALIZE_RETURNED_WITHOUT_ASAN\n";
