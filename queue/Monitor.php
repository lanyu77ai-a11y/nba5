<?php
/**
 * 守护进程监控
 */
Yaf_Loader::import(QUEUE_PATH.'QueueBase.php');
class Monitor extends QueueBase {
    /**
     * 周期(单位:秒)
     * @var int
     */
    private $cycle = 5;

    /**
     * 最大尝试次数
     * @var int
     */
    private $maxTry = 5;

    /**
     * mysql列表
     * @var array
     */
    private $mysqlList = array();

    /**
     * redis列表
     * @var array
     */
    private $redisList = array();

    protected function init() {
        $this->baseInit();
        $this->intSignal();
    }

    /**
     * 执行逻辑
     * @param $request
     * @param $fileName
     */
    public function run($request, $fileName) {
        $this->init();

        $this->mysqlList = C('MYSQL');
        $this->redisList = array_merge(array(C('SOLID_REDIS.MASTER')), C('SOLID_REDIS.SLAVES'),
            array(C('REDIS.MASTER')), C('REDIS.SLAVES'), array(C('REDIS.QUEUE')),
            C('REDIS.QUEUE_NODES'), array(C('STATIC_REDIS.MASTER')), C('STATIC_REDIS.SLAVES'),
            array(C('REDIS.CROSS.MASTER')), C('REDIS.CROSS.SLAVES'),
        );

        while(true) {
            pcntl_signal_dispatch();

            if($this->isStop()) {
                break;
            }

            $exit = false;
            foreach ($this->mysqlList as $config) {
                $tries = 0;
                do {
                    $errorMsg = '';
                    $result = false;
                    $db = new MysqlCore($config);
                    try {
                        $result = $db->executeSql("SELECT NOW()");
                        $db->destroy();
                        if (!empty($result)) {
                            break;
                        } else {
                            usleep(1000000);
                        }
                    } catch (Exception $e) {
                        $errorMsg = $e->getMessage();
                        usleep(1000000);
                    }
                } while (++$tries < 10);

                if(empty($result)) {
                    $exit = true;
                    $this->echoError($config, $errorMsg);
                    break;
                }
            }

            if(empty($exit)) {
                foreach ($this->redisList as $config) {
                    try {
                        $rdb = RDB();
                        $db = $rdb->monitorConnect($config, $this->maxTry);
                        $db->ping();
                        $rdb->destroy();
                    } catch (Exception $e) {
                        $this->echoError($config, $e->getMessage());
                        $exit = true;
                        break;
                    }
                }
            }

            if(!empty($exit)) {
                $stopStarTime = tt_time();
                $stopEndTime = $stopStarTime + 86400;
                $value = implode('|', array($stopStarTime, $stopEndTime, 1, 1));

                //执行停服操作
                try {
                    Dao('Static_Parameter')->update(array(
                        'value' => $value,
                    ), 'id = ?', array(Constant_Param::SOLID_PARAMETER_NOTICE_STOP));
                    Static_ResetData::param(Constant_Param::SOLID_PARAMETER_NOTICE_STOP);
                } catch (Exception $e) {
                    try {
                        //数据库可能失败，直接更新静态缓存
                        Static_Data::setStopCache($value);
                    } catch (Exception $e2) {
                        $this->echoError($value, 'Static_Data::setStopCache failed, err:'.$e2->getMessage());
                    }
                    $this->echoError($value, 'update solid_parameter failed, err:'.$e->getMessage());
                }

                $execCmd = "ps -ef | grep ".$request->getControllerName()." | grep ".$request->getActionName()." | grep '".$fileName."' | grep -v grep | awk '{print \$2}' | xargs kill -9\n";
                shell_exec($execCmd);
            }

            sleep($this->cycle);
        }
    }

    /**
     * 输出错误信息
     * @param $config
     * @param $errorMessage
     */
    private function echoError($config, $errorMessage) {
        echo '['.date('Y-m-d H:i:s').'] '.$errorMessage."(config:".json_encode($config).")\n";
    }
}