--TEST--
SplPriorityQueue::__unserialize() rejects re-entrancy while the heap is write-locked
--FILE--
<?php
class ReentrantPriorityQueue extends SplPriorityQueue {
    public static array $state;
    public static bool $armed = false;

    public function compare(mixed $priority1 = null, mixed $priority2 = null): int {
        if (self::$armed) {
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

$pqSeed = new SplPriorityQueue();
$pqSeed->insert("nested", 1);
ReentrantPriorityQueue::$state = $pqSeed->__serialize();

$pq = new ReentrantPriorityQueue();
$pq->insert("one", 1);
$pq->insert("two", 2);
ReentrantPriorityQueue::$armed = true;
$pq->insert("outer", 3);
echo "PRIORITY_QUEUE_COUNT=", $pq->count(), "\n";
echo "PRIORITY_QUEUE_SERIALIZE=", (serialize($pq) !== "" ? "OK" : "FAIL"), "\n";
?>
--EXPECT--
PRIORITY_QUEUE_NESTED_UNSERIALIZE_REJECTED
PRIORITY_QUEUE_COUNT=3
PRIORITY_QUEUE_SERIALIZE=OK
