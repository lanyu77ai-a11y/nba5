<?php
/**
 * 日志追踪
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueTracer extends QueueBase {
    /** @var string $queueName */
    private $queueName = 'queue_tracer_list';

    private $nodeCount = 1;

    public function run($mod) {
        $this->init();
        $nodes = C('REDIS.QUEUE_NODES');
        if($nodes) {
            $this->nodeCount = count($nodes);
        }
        $node = ($mod + 1) % $this->nodeCount;
        $queueKey = tt_create_rkey(array($this->queueName, $node));
        while(true) {
            pcntl_signal_dispatch();

            if($this->isStop()) {
                break;
            }

            try {
                $queue = $this->redis->blPopNode($node, $queueKey, $this->timeout);
                if($queue) {
                    unset($queue[0]);
                    $data = json_decode($queue[1], true);
                } else {
                    usleep(200000);
                    continue;
                }
                $this->redis->clear();
                M('Common_Tracer')->dispatch($data);
            } catch (Exception $e) {
                echo $e->getMessage()."\n";
            }
        }
    }
}