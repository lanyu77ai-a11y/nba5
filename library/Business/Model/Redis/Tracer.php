<?php
class Model_Redis_Tracer extends Model_Redis_Base {
    /**
     * @var string
     */
    const TABLE_TRACER = 'queue_tracer_list';

    /**
     * 日志队列名
     * @var string
     */
    const TABLE_LOG = 'queue_log_list';

    /**
     * 追踪日志添加
     * @param $node
     * @param $type
     * @param $playerId
     * @param $amount
     * @param $refer
     * @param $args
     * @param $controller
     * @param $action
     * @param $time
     * @param $isRaw
     */
    public function add($node, $type, $playerId, $amount, $refer, $args, $controller, $action, $time, $isRaw = false) {
        $this->redis->setBatchId();
        $queueKey = tt_create_rkey(array(self::TABLE_TRACER, $node));
        $value = json_encode(array(
            'type' => $type,
            'batch_id' => $this->redis->batchId,
            'player_id' => $playerId,
            'amount' => $amount,
            'refer' => $refer,
            'args' => $args,
            'controller' => $controller,
            'action' => $action,
            'create_time' => $time,
        ));
        if ($isRaw) {
            $this->redis->rawRPushNode($node, $queueKey, $value);
        } else {
            $this->redis->rPushNode($node, $queueKey, $value);
        }
    }

    /**
     * @param $data
     */
    public function addLog($data) {
        $this->redis->rPush(self::TABLE_LOG, json_encode($data), true);
    }
}