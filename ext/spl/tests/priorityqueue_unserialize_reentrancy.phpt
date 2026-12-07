--TEST--
SplPriorityQueue::__unserialize() must reject re-entrant modification while compare() is running
--FILE--
<?php
class ReentrantPriorityQueue extends SplPriorityQueue {
    public static array $state;
    private static bool $entered = false;

    public function compare(mixed $priority1, mixed $priority2): int {
        if (!self::$entered) {
            self::$entered = true;
            try {
                $this->__unserialize(self::$state);
                echo "REENTRANT_UNSERIALIZE_ACCEPTED\n";
            } catch (RuntimeException $e) {
                echo "REENTRANT_UNSERIALIZE_REJECTED: ", $e->getMessage(), "\n";
            }
        }
        return $priority1 <=> $priority2;
    }
}

$seed = new SplPriorityQueue();
$seed->insert("seed-a", 1);
$seed->insert("seed-b", 2);
ReentrantPriorityQueue::$state = $seed->__serialize();

$q = new ReentrantPriorityQueue();
$q->insert("initial", 0);
try {
    $q->insert("trigger", 3);
    echo "OUTER_INSERT_COMPLETED count=", $q->count(), "\n";
} catch (Throwable $e) {
    echo "OUTER_INSERT_THROWN: ", $e::class, ": ", $e->getMessage(), "\n";
}
?>
--EXPECT--
REENTRANT_UNSERIALIZE_REJECTED: Heap cannot be changed when it is already being modified.
OUTER_INSERT_COMPLETED count=2
