--TEST--
SplPriorityQueue::__unserialize() re-entrancy bypasses the heap write lock
--FILE--
<?php
class ReentrantPriorityQueue extends SplPriorityQueue {
    public static array $state;
    public static bool $armed = false;

    public function compare(mixed $priority1 = null, mixed $priority2 = null): int {
        if (self::$armed && $this->count() === 2) {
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
        if (self::$armed && $this->count() === 2) {
            self::$armed = false;
            try {
                $this->__unserialize(self::$state);
            } catch (RuntimeException $e) {
                echo "MAX_HEAP_NESTED_UNSERIALIZE_REJECTED\n";
            }
        }
        return 0;
    }
}

$pqNestedSeed = new SplPriorityQueue();
$pqNestedSeed->insert("nested", 1);
ReentrantPriorityQueue::$state = $pqNestedSeed->__serialize();

$pqSeed = new ReentrantPriorityQueue();
$pqSeed->insert("one", 1);
$pqSeed->insert("two", 2);
$pqSeed->insert("three", 3);
ReentrantPriorityQueue::$armed = true;
$pq = unserialize(serialize($pqSeed));
echo "PRIORITY_QUEUE_COUNT=", $pq->count(), "\n";

$heapNestedSeed = new SplMaxHeap();
$heapNestedSeed->insert("nested");
ReentrantMaxHeap::$state = $heapNestedSeed->__serialize();

$heapSeed = new ReentrantMaxHeap();
$heapSeed->insert("one");
$heapSeed->insert("two");
$heapSeed->insert("three");
ReentrantMaxHeap::$armed = true;
$heap = unserialize(serialize($heapSeed));
echo "MAX_HEAP_COUNT=", $heap->count(), "\n";
?>
--EXPECT--
PRIORITY_QUEUE_NESTED_UNSERIALIZE_ACCEPTED
PRIORITY_QUEUE_COUNT=4
MAX_HEAP_NESTED_UNSERIALIZE_REJECTED
MAX_HEAP_COUNT=3
