--TEST--
SplPriorityQueue::__unserialize() rejects re-entrancy while the heap is write-locked
--FILE--
<?php
class ReentrantPriorityQueue extends SplPriorityQueue {
    public static array $state;
    public static bool $armed = false;

    public function compare(mixed $priority1 = null, mixed $priority2 = null): int {
        if (self::$armed && $this->count() === 2) {
            self::$armed = false;
            try {
                $this->__unserialize(self::$state);
                echo "PRIORITY_QUEUE_NESTED_UNSERIALIZE_ACCEPTED\n";
            } catch (RuntimeException $e) {
                echo "PRIORITY_QUEUE_NESTED_UNSERIALIZE_REJECTED\n";
            }
        }
        return 0;
    }
}

$nestedSeed = new SplPriorityQueue();
$nestedSeed->insert("nested", 1);
ReentrantPriorityQueue::$state = $nestedSeed->__serialize();

$seed = new ReentrantPriorityQueue();
$seed->insert("one", 1);
$seed->insert("two", 2);
$seed->insert("three", 3);
$payload = serialize($seed);

ReentrantPriorityQueue::$armed = true;
$q = unserialize($payload);
echo "PRIORITY_QUEUE_COUNT=", $q->count(), "\n";
echo "PRIORITY_QUEUE_SERIALIZE=", (serialize($q) !== "" ? "OK" : "FAIL"), "\n";
?>
--EXPECT--
PRIORITY_QUEUE_NESTED_UNSERIALIZE_REJECTED
PRIORITY_QUEUE_COUNT=3
PRIORITY_QUEUE_SERIALIZE=OK
