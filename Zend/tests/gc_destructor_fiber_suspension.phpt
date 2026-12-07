--TEST--
GC destructor Fiber suspension preserves object lifetime and completes cleanup
--FILE--
<?php
class SuspendDuringDestruction
{
    public $self;
    public static int $destructorCalls = 0;

    public function __destruct()
    {
        self::$destructorCalls++;
        Fiber::suspend();
    }
}

$object = new SuspendDuringDestruction();
$object->self = $object;
$weak = WeakReference::create($object);
unset($object);

$fiber = new Fiber(function (): void {
    for ($i = 0; $i < 4; $i++) {
        gc_collect_cycles();
    }
});
$fiber->start();

var_dump($weak->get() === null);
var_dump(SuspendDuringDestruction::$destructorCalls);
?>
--EXPECT--
bool(true)
int(1)
