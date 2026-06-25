<?php
/**
 * Created by PhpStorm.
 * User: weilai
 * Date: 2021/6/10
 * Time: 20:01
 */
class QueueBase {
    /**
     * 是否停止任务处理
     * @var bool
     */
    private $stop = false;

    /**
     * 守护进程日志
     * @var string
     */
    private $logDir;

    /**
     * 守护进程名称
     * @var string
     */
    private $serviceName;

    /**
     * 队列阻塞时间
     * @var int
     */
    protected $timeout = 2;

    protected $redisConfig = [];

    /** @var Parent_Redis_Base $redis */
    protected $redis = null;

    /**
     * @var int
     */
    protected $expire = 0;

    /** @var Parent_Redis_Base $redis */
    protected $solidRedis = null;

    /** @var MysqlCore $mysql */
    protected $mysql = null;

    /**
     * @var array
     */
    protected $funcs = array();

    /**
     * @var int
     */
    protected static $mod = 0;

    /**
     * @var int
     */
    protected static $type = 0;

    /**
     * 初始化操作
     */
    protected function init() {
        $this->baseInit();
        $this->redisConnect();
        $this->intSignal();
        $this->updateStaticCache(tt_time());
    }

    /**
     * 执行逻辑
     * @param $key
     */
    protected function exec($key) {
        $this->_exec($key);
    }

    /**
     * 执行逻辑(函数)
     * @param $key
     */
    protected function exec2($key) {
        $this->_exec($key, true);
    }

    /**
     * 内部执行逻辑
     * @param $key
     * @param false $isFuncType
     */
    private function _exec($key, $isFuncType = false) {
        $this->init();
        while (true) {
            pcntl_signal_dispatch();

            if($this->isStop()) {
                break;
            }

            $nowTime = tt_time();
            if($this->expire <= $nowTime && !$this->redis->ping()) {
                $this->redisConnect();
            }

            try {
                $queue = $this->redis->blPop($key, $this->timeout);
                if ($queue) {
                    unset($queue[0]);
                    $data = json_decode($queue[1], true);
                } else {
                    usleep(200000);
                    continue;
                }

                if($isFuncType) {
                    $funcType = $data['funcType'] ?? 0;
                    $funcName = $this->funcs[$funcType] ?? '';
                } else {
                    $funcName = $data['func'] ?? '';
                }

                if(!$funcName) {
                    echo json_encode($data)."\n";
                    continue;
                }

                $this->redis->clear();
                Yaf_Dispatcher::getInstance()->getRequest()->setControllerName($this->serviceName);
                Yaf_Dispatcher::getInstance()->getRequest()->setActionName($funcName);

                // 函数不存在
                if (!method_exists ($this, $funcName)) {
                    echo "pls check !! ".$this->serviceName." has no method name ".$funcName."\n";
                    continue;
                }
                call_user_func_array(array($this, 'callback'), array($funcName, $data['data']));
            } catch (Exception $e) {
                echo $e->getMessage() . "\n";
            }
        }
    }

    /**
     * 是否终止守护进程
     * @return bool
     */
    protected function isStop() {
        if($this->stop === true) {
            shell_exec("echo ".date('Y-m-d H:i:s', tt_time()). " " . $this->serviceName . "任务终止 >> {$this->logDir}daemon.log");
            $this->destroy();
            return true;
        }
        return false;
    }

    /**
     * 连接Redis
     */
    protected function redisConnect() {
        $this->destroy();
        $this->redis = RDB($this->redisConfig);
        $this->expire = tt_time() + 60;
    }

    /**
     * 基类Init
     */
    protected function baseInit() {
        $this->logDir = DAEMON_LOG_PATH.C('DAEMON.log').'/';
        $this->serviceName = get_class($this);
    }

    /**
     * 连接Mysql
     */
    protected function mysqlConnect($config = array()) {
        if(empty($config)) {
            $config = C('MYSQL.DEFAULT');
        }
        $this->mysql = DB($config);
    }

    /**
     * 信号初始化
     * @param string $handler
     */
    protected function intSignal($handler = 'signalHandler') {
        pcntl_signal(SIGINT, array($this, $handler));
        pcntl_signal(SIGTERM, array($this, $handler));
    }

    /**
     * 信号监听
     * @param $signal
     */
    protected function signalHandler($signal) {
        shell_exec("echo ".date('Y-m-d H:i:s', tt_time()). " " . $this->serviceName . "收到信号\({$signal}\) >> {$this->logDir}daemon.log");
        switch ($signal) {
            case SIGINT:
            case SIGTERM:
                $this->stop = true;
                break;
        }
    }

    /**
     * 进程销毁
     */
    private function destroy() {
        SingletonCore::destroy();
    }

    /**
     * 更新全部缓存
     */
    protected function updateStaticCache($time) {
        Static_Data::resetUnixTime($time);
        Static_CrossData::resetUnixTime($time);
        Static_Data::clear();
        Static_CrossData::clear();
        M('Common_Tracer')->trace(Model_Common_Tracer::UPDATE_QUEUE_STATIC_CACHE_TYPE, 12, self::$mod, self::$type, [], true);
    }

    /**
     * 更新指定key缓存
     * @param $allKeys
     */
    protected function updateStaticCacheKey($allKeys) {
        list($keys, $crossKeys) = $allKeys;
        Static_Data::resetKey($keys);
        Static_CrossData::resetKey($crossKeys);
        M('Common_Tracer')->trace(Model_Common_Tracer::UPDATE_QUEUE_STATIC_CACHE_TYPE, 22, self::$mod, self::$type, [], true);
    }
}