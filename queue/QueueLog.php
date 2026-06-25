<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2016/7/21
 * Time: 9:47
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class QueueLog extends QueueBase{
    /**
     * @var array
     */
    private $sources = array();

    /** @var string $queueName */
    private $queueName = 'queue_log_list';

    /**
     * 获取所有的来源
     */
    private function initSources() {
        $list = $this->mysql->query('dic_source', 'id, source');
        foreach($list as $row) {
            $this->sources[$row['source']] = $row['id'];
        }
    }

    /**
     * @param $source
     * @return int
     */
    private function getSourceId($source) {
        $id = 0;
        $list = $this->mysql->query('dic_source', 'id', 'source=?', array($source));
        if($list && isset($list[0])) {
            $id = $list[0]['id'];
        }
        return $id;
    }

    protected function init() {
        $this->mysqlConnect(C('MYSQL.LOG'));
        $this->initSources();
        parent::init();
    }

    public function run() {
        $this->init();
        while(true) {
            pcntl_signal_dispatch();

            if($this->isStop()) {
                break;
            }

            $nowTime = tt_time();
            if($this->expire <= $nowTime && !$this->redis->ping()) {
                $this->redisConnect();
            }

            try {
                $queue = $this->redis->blPop($this->queueName, $this->timeout);
                if($queue) {
                    unset($queue[0]);
                    $data = json_decode($queue[1], true);
                    if (is_array($data)) {
                        if(isset($data['table']) && $data['table']) {
                            $table = $data['table'];
                            unset($data['table']);
                            $this->mysql->insert($table, $data);
                        } else {
                            if(!isset($this->sources[$data['source']])) {
                                $id = $this->getSourceId($data['source']);
                                if(empty($id)) {
                                    $time = tt_time();
                                    $lock = $this->redis->lock('DIC_SOURCE:LOCK_'.$data['source'], 5);
                                    if($lock) {
                                        $id = $this->mysql->insert(
                                            'dic_source',
                                            array(
                                                'source' => $data['source'],
                                                'create_time' => $time,
                                            )
                                        );
                                        $this->sources[$data['source']] = $id;
                                    }
                                    else {
                                        $tries = 1;
                                        while($tries <= 10) {
                                            usleep(50000);
                                            $id = $this->getSourceId($data['source']);
                                            if($id) {
                                                break;
                                            }
                                            $tries++;
                                        }
                                    }
                                }

                                $this->sources[$data['source']] = $id;
                            }
                            $data['source'] = $this->sources[$data['source']];
                            $this->mysql->insert("trace", $data);
                        }
                    }
                } else {
                    usleep(200000);
                    continue;
                }
            } catch (Exception $e) {
                echo $e->getMessage()."\n";
            }
        }
    }
}