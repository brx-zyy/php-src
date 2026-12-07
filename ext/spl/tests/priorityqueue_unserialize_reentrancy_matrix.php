<?php
class ReentrantPriorityQueue extends SplPriorityQueue {
    public static array $state;
    public static bool $armed = false;
    public mixed $cycle = null;

    public function compare(mixed $priority1 = null, mixed $priority2 = null): int {
        if (self::$armed) {
            self::$armed = false;
            $this->__unserialize(self::$state);
            echo "NESTED_UNSERIALIZE_RETURNED count=", $this->count(), "\n";
        }
        return 0;
    }
}

$trigger = $argv[1] ?? "serialize";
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

switch ($trigger) {
    case "serialize":
        serialize($q);
        break;
    case "debug":
        var_dump($q);
        break;
    case "clone":
        $copy = clone $q;
        break;
    case "extract":
        $q->extract();
        break;
    case "iterate":
        foreach ($q as $value) {
            // Exercise the iterator's heap deletion path.
        }
        break;
    case "gc":
        $q->cycle = $q;
        unset($q);
        gc_collect_cycles();
        break;
    default:
        fwrite(STDERR, "Unknown trigger: $trigger\n");
        exit(2);
}
echo "TRIGGER_RETURNED=$trigger\n";
