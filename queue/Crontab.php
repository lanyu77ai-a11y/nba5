<?php
/**
 * 计划任务
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class Crontab extends QueueBase {
    /**
     * php执行路径
     * @var null
     */
    private $exec = null;

    /**
     * 程序目录
     * @var null
     */
    private $cli = null;

    /**
     * 周期(单位:秒)
     * @var int
     */
    private $cycle = 1;

    /**
     * 数据库查询周期(单位:秒)
     * @var int
     */
    private $dbQueryCycle = 10;

    /**
     * 计划任务列表
     * @var array
     */
    private $tasks = array();

    protected function init() {
        $this->baseInit();
        $this->intSignal();
        $this->mysqlConnect();
        $this->exec = C('PHP_EXEC');
        $this->cli = C('PHP_CLI');
    }

    public function run() {
        $this->init();

        while(true) {
            $now = time();

            // 固定时间清除缓存
            if(!($now % $this->dbQueryCycle)) {
                $this->tasks = array();
            }
            $this->getTasks();
            if(empty($this->tasks)) {
                break;
            }

            foreach($this->tasks as &$task) {
                pcntl_signal_dispatch();

                if($this->isStop()) {
                    break 2;
                }

                if($now >= $task['exec_time']+$task['cycle']) {
                    $execTime = $now;
                    if($task['format']) {
                        $formatTime = strtotime(date($task['format']));
                        if (!($task['exec_time'] < $formatTime && $now >= $formatTime)) {
                            continue;
                        }
                        $execTime = $formatTime;
                    }

                    if($task['exec']) {
                        exec("nohup ".$this->exec." ".$this->cli." request_uri=".$task['exec']." >> ".DAEMON_LOG_PATH.C('DAEMON.log')."/crontab.log 2>&1 &");
                    }
                    $this->updateTaskExecTime($task, $execTime);
                }
            }
            sleep($this->cycle);
        }
    }

    /**
     * 获取任务
     */
    private function getTasks() {
        if(!$this->tasks) {
            $this->tasks = $this->mysql->query('crontab', '*');
        }
    }

    /**
     * 更新执行时间
     * @param $task
     * @param $execTime
     */
    private function updateTaskExecTime(&$task, $execTime) {
        $task['exec_time'] = $execTime;
        $this->mysql->update('crontab', array(
            'exec_time' => $execTime,
        ), 'id=?', array($task['id']));
    }
}