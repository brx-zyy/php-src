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
            echo "PRIORITY_QUEUE_NESTED_UNSERIALIZE_ACCEPTED\n";
        }
        return 0;
    }
}

class ReentrantMaxHeap extends SplMaxHeap {
    public static array $state;
    public static bool $armed = false;

    public function compare(mixed $value1 = null, mixed $value2 = null): int {
        if (self::$armed) {
            self::$armed = false;
            try {
                $this->__unserialize(self::$state);
            } catch (RuntimeException $e) {
                echo "HEAP_NESTED_UNSERIALIZE_REJECTED\n";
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

$heapSeed = new SplMaxHeap();
$heapSeed->insert("nested");
ReentrantMaxHeap::$state = $heapSeed->__serialize();

$heap = new ReentrantMaxHeap();
$heap->insert("one");
$heap->insert("two");
ReentrantMaxHeap::$armed = true;
$heap->insert("outer");
echo "MAX_HEAP_COUNT=", $heap->count(), "\n";
?>
--EXPECT--
PRIORITY_QUEUE_NESTED_UNSERIALIZE_ACCEPTED
PRIORITY_QUEUE_COUNT=4
HEAP_NESTED_UNSERIALIZE_REJECTED
MAX_HEAP_COUNT=3
