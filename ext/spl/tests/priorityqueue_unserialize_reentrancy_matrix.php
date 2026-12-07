<?php
class ReentrantPriorityQueue extends SplPriorityQueue {
    public static array $state;
    public static bool $armed = false;
    public mixed $cycle = null;

    public function compare(mixed $priority1 = null, mixed $priority2 = null): int {
        if (self::$armed && $this->count() === 63) {
            self::$armed = false;
            $this->__unserialize(self::$state);
            echo "NESTED_UNSERIALIZE_RETURNED count=", $this->count(), "\n";
        }
        return 0;
    }
}

$trigger = $argv[1] ?? "serialize";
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
