<?php

/**
 * REDIS相关操作
 */
class Parent_Redis_Base
{
    //同步更新
    const SYNC_UPDATE = 1;

    //同步插入
    const SYNC_INSERT = 2;

    //同步mysql队列
    const SYNC_MYSQL_QUEUE = 'sync_mysql:queue';

    //主库类型
    const MASTER_TYPE = 1;

    //队列库类型
    const QUEUE_TYPE = 2;

    //从库类型
    const SLAVE_TYPE = 3;

    //临时库类型
    const TMP_TYPE = 4;

    //多节点队列库类型(多个主库)
    const NODE_QUEUE_TYPE = 5;

    /**
     * 锁列表
     * @var array
     */
    private $locks = array();

    /**
     * 抛异常时会释放锁列表
     * @var array
     */
    private $throwLocks = array();

    /**
     * 批量查询keys [key => hashKeys]
     * @var array
     */
    private $pipelineKeys = array();

    /**
     * redis连接数量
     * @var int
     */
    private $slaveNum = 0;

    //每个实例包含2个key, {func:redis系统函数, args:所有需要的参数,0位置是redis的key}
    private $actions = array();

    //队列库保存内容
    private $queueActions = array();

    //多节点队列库保存内容
    private $nodeQueueActions = array();

    //临时保存内容
    private $tmpActions = array();

    //需要同步到数据库的列表,如果同一条记录多次修改,会被合并,只落地一次
    private $syncList = array();

    //需要同步的数据库列表
    private $syncTables = array();

    //同步数据库的进程数量
    private $syncQueueCount = 0;

    //是否需要同步数据库(commit后会还原该值)
    private $isSync = true;

    /**
     * 是否忽略同步(commit后不会还原该值)
     * @var bool
     */
    private $isIgnoreSync = false;

    //是否初始化
    private $isInit = false;

    /**
     * link列表
     * @var array
     */
    private $links;

    /**
     * db类型
     * @var int
     */
    private $isTmpDb = 0;

    /**
     * 主库连接
     * @var Redis
     */
    private $masterLink = null;

    /**
     * 队列库连接
     * @var Redis
     */
    private $queueLink = null;

    /**
     * 节点队列库连接池
     * @var array
     */
    private $nodeQueueLinks = array();

    /**
     * 临时库连接
     * @var Redis
     */
    private $tmpLink = null;

    /**
     * redis从库连接池
     * @var array
     */
    private $slaveLinks = array();

    /**
     * redis配置
     * @var array
     */
    private $config = array();

    /**
     * 执行批次号id
     * @var int
     */
    public $batchId = 0;

    /**
     * @param $config
     */
    public function __construct($config) {
        if (!empty($config['IS_CROSS'])) {
            $this->syncTables = C('REDIS_SYNC_CROSS_TABLES');
            $this->syncQueueCount = C('DAEMON.services.sync_cross_mysql');
        } else {
            $this->syncTables = C('REDIS_SYNC_TABLES');
            $this->syncQueueCount = C('DAEMON.services.sync_mysql');
        }

        if (!$this->syncQueueCount) {
            $this->syncQueueCount = 1;
        }

        $this->config = $config;
        $this->slaveNum = count($config['SLAVES']);
    }

    /**
     * 设置初始化
     */
    public function initServer() {
        $this->isInit = true;
        return $this;
    }

    /**
     * 连接Redis
     * @param array $types
     * @param int $pos
     * @return bool
     * @throws Exception
     */
    private function initConnect($types = array(), $pos = 0) {
        //链接有效时间60秒
        $expire = 60;
        $testLink = null;
        $nowTime = tt_time();
        foreach($types as $type) {
            if(!empty($this->links[$type][$pos])) {
                //链接有效期内
                if($this->links[$type][$pos]['expire'] > $nowTime) {
                    return true;
                }

                //链接过期后,再次ping成功后,延长有效期,ping失败则销毁链接
                if($this->links[$type][$pos]['link']->ping()) {
                    $this->links[$type][$pos]['expire'] = $nowTime + $expire;
                    return true;
                } else {
                    $this->links[$type][$pos]['link']->close();
                    $this->links[$type][$pos]['link'] = null;
                    unset($this->links[$type][$pos]);
                }
            }
            $link = null;
            switch($type) {
                case self::MASTER_TYPE:
                    if ($this->masterLink !== null) {
                        return true;
                    }
                    $this->masterLink = $this->connect($this->config['MASTER']);
                    $testLink = $this->masterLink;
                    $link = &$this->masterLink;
                    break;
                case self::QUEUE_TYPE:
                    if ($this->queueLink !== null) {
                        return true;
                    }
                    $this->queueLink = $this->connect($this->config['QUEUE']);
                    $link = &$this->queueLink;
                    break;
                case self::TMP_TYPE:
                    if ($this->tmpLink !== null) {
                        return true;
                    }
                    $this->tmpLink = $this->connect($this->config['TMP']);
                    $link = &$this->tmpLink;
                    break;
                case self::NODE_QUEUE_TYPE:
                    if(!empty($this->nodeQueueLinks[$pos])) {
                        return true;
                    }
                    $this->nodeQueueLinks[$pos] = $this->connect($this->config['QUEUE_NODES'][$pos]);
                    $link = &$this->nodeQueueLinks[$pos];
                    break;
                default:
                    if(!empty($this->slaveLinks[$pos])) {
                        return true;
                    }


                    $connect = $this->connect($this->config['SLAVES'][$pos]);

                    $testLink = $connect;
                    $this->slaveLinks[$pos] = $connect;
                    $link = &$this->slaveLinks[$pos];
                    break;
            }

            $this->links[$type][$pos] = array(
                'link' => $link,
                'expire' => $nowTime + $expire,
            );
        }

        //判断redis服务器是否有异常(正在加载数据或者没有写入初始key)
        if(!empty($testLink)) {
            try {
                if(empty($testLink->get('init_key'))) {
                    if(empty($this->isInit)) {
                        E(Constant_Status::CONFIG_ERROR, date('Y-m-d H:i:s', tt_time()) . " redis-server is not init");
                    }
                }
            } catch (Exception $e) {
                E($e->getCode(), date('Y-m-d H:i:s', tt_time()) . " ".$e->getMessage());
            }
        }

        $this->isInit = false;
    }

    /**
     * 监控服务器链接
     * @param $config
     * @param $maxTry
     * @return Redis
     * @throws Exception
     */
    public function monitorConnect($config, $maxTry) {
        return $this->connect($config, 10, $maxTry);
    }

    /**
     * 连接数据库
     * @param $config
     * @param $timeout
     * @param $maxTry
     * @return Redis
     * @throws Exception
     */
    private function connect($config, $timeout = 0, $maxTry = 3) {
        $link = new Redis();
        $try = 1;
        $success = false;
        do {
            try {
                if (!empty($config['persistent'])) {
                    $link->pconnect($config['host'], $config['port'], $timeout);
                } else {
                    $link->connect($config['host'], $config['port'], $timeout);
                }

                if($link->select($config['database'])) {
                    $success = true;
                    break;
                }
            } catch (Exception $e) {
                echo date('Y-m-d H:i:s', tt_time()) . ' try:' . $try .' ' . $e->getMessage(), PHP_EOL;
                $link->close();
                usleep(500000);
            }
        } while (++$try <= $maxTry);

        if(empty($success)) {
            E(Constant_Status::CONFIG_ERROR, date('Y-m-d H:i:s', tt_time()) . " Redis connect failed");
        }

        return $link;
    }

    /**
     * 销毁
     */
    public function destroy() {
        if($this->masterLink) {
            $this->masterLink->close();
            $this->masterLink = null;
        }

        if($this->queueLink) {
            $this->queueLink->close();
            $this->queueLink = null;
        }

        if($this->tmpLink) {
            $this->tmpLink->close();
            $this->tmpLink = null;
        }

        foreach($this->slaveLinks as $link) {
            $link->close();
        }

        foreach($this->nodeQueueLinks as $link) {
            $link->close();
        }

        $this->slaveLinks = array();
        $this->nodeQueueLinks = array();
    }

    /**
     * 同步到mysql队列中
     */
    private function syncDbQueue() {
        if(!$this->syncList || $this->isIgnoreSync) {
            return false;
        }

        $this->initConnect(array(self::QUEUE_TYPE));

        //队列同步到一个额外的数据库中
        foreach($this->syncList as $pos => $syncList) {
            $queueKey = tt_create_rkey(array(self::SYNC_MYSQL_QUEUE, $pos));
            $this->queueLink->rPush($queueKey, json_encode($syncList));
        }

        $this->syncList = array();
    }

    /**
     * 添加同步数据
     * @param $key
     * @param $data
     * @param $incrFields
     */
    private function addSyncList($key, $data, $incrFields = array()) {
        $firstPos = strpos($key, ':');
        if($firstPos !== false) {
            $tableName = substr($key, 0, $firstPos);
            $primaryStr = substr($key, $firstPos + 1);
            $primaries = explode(':', $primaryStr);
            if (isset($this->syncTables[$tableName]) && count($primaries) == $this->syncTables[$tableName]) {
                $syncPos = array_sum($primaries) % $this->syncQueueCount;
                if (!isset($this->syncList[$syncPos][$key])) {
                    $this->syncList[$syncPos][$key] = array(
                        '_table_name' => $tableName,
                        '_primaries' => $primaries,
                    );

                    $this->getSyncState($syncPos, $key);
                }

                foreach ($data as $field => $value) {
                    if(isset($incrFields[$field])) {
                        if(!isset($this->syncList[$syncPos][$key][$field])) {
                            $this->syncList[$syncPos][$key][$field] = 0;
                        }
                        $this->syncList[$syncPos][$key][$field] += $value;
                    } else {
                        $this->syncList[$syncPos][$key][$field] = $value;
                    }
                }

                if ($incrFields) {
                    if (!isset($this->syncList[$syncPos][$key]['incr_fields'])) {
                        $this->syncList[$syncPos][$key]['incr_fields'] = array();
                    }
                    $this->syncList[$syncPos][$key]['incr_fields'] = $this->syncList[$syncPos][$key]['incr_fields'] + $incrFields;
                }
            }
        }
    }

    /**
     * 添加操作行为
     * @param $func
     * @param $args
     * @param $actionType
     * @param $ignore
     */
    private function addActions($func, $args, $actionType = self::MASTER_TYPE, $ignore = false) {
        $key = $args[0] ?? null;
        if(!empty($key)) {
            if($this->isTmpDb) {
                $this->tmpActions[] = array('func' => $func, 'args' => $args);
            }
            else {
                if($actionType == self::MASTER_TYPE) {
                    $data = array('func' => $func, 'args' => &$args);
                    if($ignore) {
                        $data['ignore'] = true;
                    }
                    $this->actions[] = $data;
                }
                elseif($actionType == self::NODE_QUEUE_TYPE) {
                    $node = $args[2] ?? 0;
                    unset($args[2]);
                    $this->nodeQueueActions[$node][] = array('func' => $func, 'args' => $args);
                }
                else {
                    $this->queueActions[] = array('func' => $func, 'args' => $args);
                }
            }
        }
    }

    /**
     * 获取redis连接
     * @param $key
     * @return redis
     * @throws Exception
     */
    private function getSlaveLink($key) {
        if($this->isTmpDb) {
            $this->initConnect(array(self::TMP_TYPE));
            return $this->tmpLink;
        }
        else {
            $pos = $this->getSlavePos($key);
            $this->initConnect(array(self::SLAVE_TYPE), $pos);
            return $this->slaveLinks[$pos];
        }
    }

    /**
     * 获取位置
     * @param $key
     * @return int
     */
    private function getSlavePos($key) {
        return tt_hash_pos($key, $this->slaveNum);
    }

    /**
     * 设置同步状态,从数据库加载的时候,不需要再次同步数据库
     * @param $isSync
     * @return $this
     */
    public function setSync($isSync) {
        $this->isSync = $isSync;
        return $this;
    }

    /**
     * 设置忽略同步数据库
     * @param $isIgnoreSync
     */
    public function setIgnoreSync($isIgnoreSync) {
        $this->isIgnoreSync = $isIgnoreSync;
    }

    /**
     * 设置批次号id
     * @return $this
     */
    public function setBatchId() {
        if(!$this->batchId) {
            //时间戳和随机数(考虑每秒并发)
            $this->batchId = tt_time().mt_rand(1000000, 9999999);
        }
        return $this;
    }

    /**
     * 设置使用临时库(少年,用完记得重置数据库呀)
     * @return $this
     */
    public function setTmpDb() {
        $this->isTmpDb = 1;
        return $this;
    }

    /**
     * 重置数据库
     * @return $this
     */
    public function resetDb() {
        $this->isTmpDb = 0;
        return $this;
    }

    /**
     * 清除行为(针对守护进程)
     */
    public function clear() {
        $this->actions = array();
        $this->queueActions = array();
        $this->nodeQueueActions = array();
        $this->tmpActions = array();
        $this->batchId = 0;
        $this->isTmpDb = 0;
        $this->unlock();
        $this->throwLocks = array();
    }

    /**
     * 批量提交(redis事务)
     */
    public function commitMulti() {
        if($this->actions) {
            $syncActions = $syncFunctions = array();
            if($this->isSync && !$this->isIgnoreSync) {
                foreach($this->actions as $ak => $action) {
                    $redisKey = $action['args'][0];
                    $firstPos = strpos($redisKey, ':');
                    if($firstPos !== false) {
                        $tableName = substr($redisKey, 0, $firstPos);
                        $primaryStr = substr($redisKey, $firstPos + 1);
                        $primaries = explode(':', $primaryStr);
                        if (isset($this->syncTables[$tableName]) 
                            && count($primaries) == $this->syncTables[$tableName] && isset($action['args'][1]) && !isset($action['ignore'])) {
                            $syncPos = array_sum($primaries) % $this->syncQueueCount;

                            if (!isset($syncActions[$syncPos][$redisKey])) {
                                $syncActions[$syncPos][$redisKey] = array();
                            }

                            if (!isset($this->syncList[$syncPos][$redisKey])) {
                                $this->syncList[$syncPos][$redisKey] = array();
                            }

                            //如果使用自增字段，则使用增量信息，不能用新值覆盖
                            if (isset($this->syncList[$syncPos][$redisKey]['incr_fields']) && $this->syncList[$syncPos][$redisKey]['incr_fields']) {
                                foreach ($this->syncList[$syncPos][$redisKey]['incr_fields'] as $incrField) {
                                    if (isset($action['args'][1][$incrField])) {
                                        unset($action['args'][1][$incrField]);
                                    }
                                }
                            }

                            $syncActions[$syncPos][$redisKey] = $action['args'][1] + $syncActions[$syncPos][$redisKey];

                            $this->syncList[$syncPos][$redisKey] = $syncActions[$syncPos][$redisKey] + $this->syncList[$syncPos][$redisKey];
                            $this->syncList[$syncPos][$redisKey]['_table_name'] = $tableName;

                            $this->syncList[$syncPos][$redisKey]['_primaries'] = $primaries;

                            $syncFunctions[$syncPos][$redisKey] = $action['func'];

                            $this->getSyncState($syncPos, $redisKey);
                        }
                    }
                }
            }

            $this->initConnect(array(self::MASTER_TYPE));
            $this->masterLink->multi(Redis::PIPELINE);
            foreach($this->actions as $action) {
                call_user_func_array(array($this->masterLink, $action['func']), $action['args']);
            }
            $this->masterLink->exec();
        }
        //执行同步操作
        $this->syncDbQueue();

        //节点队列库同步
        if($this->nodeQueueActions) {
            foreach($this->nodeQueueActions as $node => $actions) {
                $this->initConnect(array(self::NODE_QUEUE_TYPE), $node);
                foreach($actions as $action) {
                    call_user_func_array(array($this->nodeQueueLinks[$node], $action['func']), $action['args']);
                }
            }
        }

        //临时库同步
        if($this->tmpActions) {
            $this->initConnect(array(self::TMP_TYPE));
            $this->tmpLink->multi(Redis::PIPELINE);
            foreach($this->tmpActions as $action) {
                call_user_func_array(array($this->tmpLink, $action['func']), $action['args']);
            }
            $this->tmpLink->exec();
        }

        //队列库同步
        if($this->queueActions) {
            $this->initConnect(array(self::QUEUE_TYPE));
            $this->queueLink->multi(Redis::PIPELINE);
            foreach($this->queueActions as $action) {
                call_user_func_array(array($this->queueLink, $action['func']), $action['args']);
            }
            $this->queueLink->exec();
        }

        $this->clear();

        $this->setSync(true);
    }

    /**
     * 获取数据库同步状态
     * @param $syncPos
     * @param $redisKey
     */
    private function getSyncState($syncPos, $redisKey) {
        if(!isset($this->syncList[$syncPos][$redisKey]['_sync_state'])) {
            $link = $this->getSlaveLink($redisKey);
            $keyExists = $link->exists($redisKey);
            if ($keyExists) {
                $this->syncList[$syncPos][$redisKey]['_sync_state'] = self::SYNC_UPDATE;
            } else {
                $this->syncList[$syncPos][$redisKey]['_sync_state'] = self::SYNC_INSERT;
            }
        }
    }

    /**
     * @param $key
     * @return int
     * @throws Exception
     */
    public function rawIncrBy($key, $value = 1) {
        $this->initConnect(array(self::MASTER_TYPE));
        return $this->masterLink->incrBy($key, $value);
    }

    /**
     * @param $key
     * @return int
     */
    public function rawIncr($key) {
        $this->initConnect(array(self::MASTER_TYPE));
        return $this->masterLink->incr($key);
    }

    /**
     * @param string $key
     * @param string|array $value
     * @param bool|false $encode
     * @return void
     */
    public function set($key, $value, $encode = false) {
        if($encode) {
            $value = json_encode($value);
        }
        $this->addActions(__FUNCTION__, array($key, $value));
    }

    /**
     * @param string $key
     * @param bool $decode
     * @return bool|string|array
     */
    public function get($key, $decode = false) {
        $link = $this->getSlaveLink($key);
        $result = $link->get($key);
        if($decode) {
            if($result) {
                $result = json_decode($result, true);
            }
            else {
                $result = array();
            }
        }
        return $result;
    }

    /**
     * @param string $key
     * @return bool|string
     * @throws Exception
     */
    public function rawGet($key) {
        $this->initConnect(array(self::MASTER_TYPE));
        return $this->masterLink->get($key);
    }

    /**
     * @param $key
     * @param $value
     * @return mixed
     */
    public function rPush($key, $value, $isQueue = false) {
        if($isQueue) {
            $this->addActions(__FUNCTION__, array($key, $value), self::QUEUE_TYPE);
        } else {
            $this->addActions(__FUNCTION__, array($key, $value));
        }
    }

    /**
     * 节点队列处理(多库操作)
     * @param $node
     * @param $key
     * @param $value
     */
    public function rPushNode($node, $key, $value) {
        $this->addActions('rPush', array($key, $value, $node), self::NODE_QUEUE_TYPE);
    }

    /**
     * @param $node
     * @param $key
     * @param $value
     * @throws Exception
     */
    public function rawRPushNode($node, $key, $value) {
        $this->initConnect(array(self::NODE_QUEUE_TYPE), $node);
        $this->nodeQueueLinks[$node]->rPush($key, $value);
    }

    /**
     * @param $key
     * @param $value
     * @return mixed
     * @throws Exception
     */
    public function rawLPush($key, $value) {
        $this->initConnect(array(self::QUEUE_TYPE));
        return $this->queueLink->lPush($key, $value);
    }

    /**
     * @param $key
     * @param $value
     * @param $isQueue
     * @return mixed
     */
    public function lPush($key, $value, $isQueue = false) {
        if($isQueue) {
            $this->addActions(__FUNCTION__, array($key, $value), self::QUEUE_TYPE);
        } else {
            $this->addActions(__FUNCTION__, array($key, $value));
        }
    }

    /**
     * @param $key
     * @param $start
     * @param $stop
     * @return mixed
     */
    public function lTrim($key, $start, $stop) {
        $this->addActions(__FUNCTION__, array($key, $start, $stop));
    }

    /**
     * 根据参数 $count 的值，移除列表中与参数 $value 相等的元素
     * count > 0 : 从表头开始向表尾搜索，移除与 VALUE 相等的元素，数量为 COUNT
     * count < 0 : 从表尾开始向表头搜索，移除与 VALUE 相等的元素，数量为 COUNT 的绝对值
     * count = 0 : 移除表中所有与 VALUE 相等的值
     *
     * @param $key
     * @param $count
     * @param $value
     * @return mixed
     */
    public function lRem($key, $count, $value) {
        $this->addActions(__FUNCTION__, array($key, $count, $value));
    }

    /**
     * @param $key
     * @param $start
     * @param $end
     * @param $isQueue
     * @return array
     * @throws Exception
     */
    public function lRange($key, $start, $end, $isQueue = false) {
        if($isQueue) {
            $this->initConnect(array(self::QUEUE_TYPE));
            return $this->queueLink->lRange($key, $start, $end);
        }
        else {
            $link = $this->getSlaveLink($key);
            return $link->lRange($key, $start, $end);
        }
    }

    /**
     * @param $type
     * @return bool|string
     * @throws RedisException
     */
    public function ping($type = self::QUEUE_TYPE) {
        $this->initConnect(array($type));
        return $this->queueLink->ping();
    }

    /**
     * @param $key
     * @param $timeout
     * @return mixed
     * @throws Exception
     */
    public function blPop($key, $timeout = 0) {
        $this->initConnect(array(self::QUEUE_TYPE));
        return $this->queueLink->blPop($key, $timeout);
    }

    /**
     * @desc 目前只用于红包
     * @param $key
     * @return mixed
     * @throws Exception
     */
    public function lPop($key) {
        $this->initConnect(array(self::MASTER_TYPE));
        return $this->masterLink->lPop($key);
    }

    /**
     * @param $node
     * @param $key
     * @param $timeout
     * @return mixed
     * @throws Exception
     */
    public function blPopNode($node, $key, $timeout = 0) {
        $this->initConnect(array(self::NODE_QUEUE_TYPE), $node);
        return $this->nodeQueueLinks[$node]->blPop($key, $timeout);
    }

    /**
     * 更新单个hash key
     * @param string $key
     * @param string $filed
     * @param string|array $value
     * @param bool|false $encode
     * @return void
     */
    public function hSet($key, $filed, $value, $encode = false) {
        if($encode) {
            $value = json_encode($value);
        }
        $this->hMSet($key, array($filed => $value));
    }

    /**
     * 更新多个hash key(不提供字段值为数组,需要手动转换)
     * @param string $key
     * @param array $fields
     * @return void
     */
    public function hMSet($key, $fields) {
        $this->addActions(__FUNCTION__, array($key, $fields));
    }

    /**
     * @param $key
     * @param $field
     */
    public function hDel($key, $field) {
        $this->addActions(__FUNCTION__, array($key, $field), self::MASTER_TYPE, true);
    }

    /**
     * @param string $key
     * @param string $field
     * @param int $value
     * @return int
     */
    public function hIncrBy($key, $field, $value) {
        $this->addActions(__FUNCTION__, array($key, $field, $value), self::MASTER_TYPE, true);
        $this->addSyncList($key, array($field => $value), array($field => $field));
    }

    /**
     * @param string $key
     * @param array $hashKeys
     * @return array|bool|int|string
     */
    public function hMGet($key, $hashKeys) {
        $link = $this->getSlaveLink($key);
        $info = $link->hMGet($key, $hashKeys);
        return $info;
    }

    /**
     * @param $key
     * @param $hashKeys
     * @return array
     */
    public function hMGetByMaster($key, $hashKeys) {
        $this->initConnect(array(self::MASTER_TYPE));
        $info = $this->masterLink->hMGet($key, $hashKeys);
        return $info;
    }

    /**
     * @param string $key
     * @param string $field
     * @param bool|false $decode
     * @return array|bool|int|string
     */
    public function hGet($key, $field, $decode = false) {
        $link = $this->getSlaveLink($key);
        $value = $link->hGet($key, $field);
        if($decode) {
            $value = json_decode($value, true);
        }
        return $value;
    }

    /**
     * @param string $key
     * @param bool $isMaster
     * @return array|bool|int|string
     */
    public function hGetAll($key, $isMaster = false) {
        if($isMaster) {
            $this->initConnect(array(self::MASTER_TYPE));
            $link = $this->masterLink;
        } else {
            $link = $this->getSlaveLink($key);
        }
        $info = $link->hGetAll($key);

        return $info;
    }

    /**
     * 添加一个VALUE到HASH STORE中，如果FIELD不存在
     * @param $key
     * @param $field
     * @param $value
     * @param bool $encode
     * @return bool
     * @throws Exception
     */
    public function hSetNx($key, $field, $value, $encode = false) {
        if($encode) {
            $value = json_encode($value);
        }
        $this->initConnect(array(self::MASTER_TYPE));
        return $this->masterLink->hSetNx($key, $field, $value);
    }

    /**
     * @param string $key
     * @param int $start
     * @param int $end
     * @param bool|true|false $withScore
     * @return array|void
     */
    public function zRange($key, $start, $end, $withScore = null) {
        $link = $this->getSlaveLink($key);
        return $link->zRange($key, $start, $end, $withScore);
    }

    /**
     * @param string $key
     * @param int $start
     * @param int $end
     * @param bool|true|false $withScore
     * @return array|void
     */
    public function zRevRange($key, $start, $end, $withScore = null) {
        $link = $this->getSlaveLink($key);
        return $link->zRevRange($key, $start, $end, $withScore);
    }

    /**
     * @param $key
     * @param $start
     * @param $end
     * @param $withScore
     * @return array
     */
    public function zRevRangeByMaster($key, $start, $end, $withScore = null) {
        $this->initConnect(array(self::MASTER_TYPE));
        $link = $this->masterLink;
        return $link->zRevRange($key, $start, $end, $withScore);
    }

    /**
     * @param string $key
     * @param string $member
     * @return int|void
     */
    public function zRem($key, $member) {
        $this->addActions(__FUNCTION__, array($key, $member));
    }

    /**
     * @param $key
     * @param $start
     * @param $end
     */
    public function zRemRangeByRank($key , $start , $end){
        $this->addActions(__FUNCTION__, array($key, $start, $end));
    }

    /**
     * @param string $key
     * @param float $score
     * @param string $member
     * @return int|void
     */
    public function zAdd($key, $score, $member) {
        $this->addActions(__FUNCTION__, array($key, $score, $member));
    }

    /**
     * @param string $key
     * @param string $member
     * @param bool $isMaster
     * @return float
     */
    public function zScore($key, $member, $isMaster = false) {
        if($isMaster) {
            $this->initConnect(array(self::MASTER_TYPE));
            $link = $this->masterLink;
        } else {
            $link = $this->getSlaveLink($key);
        }
        return $link->zScore($key, $member);
    }

    /**
     * @param string $key
     * @return int
     */
    public function zCard($key) {
        $link = $this->getSlaveLink($key);
        return $link->zCard($key);
    }

    /**
     * @param string $key
     * @param int $minScore
     * @param int $maxScore
     * @param bool|true|false $withScore
     * @return array
     */
    public function zRangeByScore($key, $minScore, $maxScore, $withScore = false) {
        $link = $this->getSlaveLink($key);
        return $link->zRangeByScore($key, $minScore, $maxScore, array('withscores' => $withScore));
    }

    /**
     * @param $key
     * @param $minScore
     * @param $maxScore
     * @param array $options
     * @return array
     */
    public function zRangeByScoreWithOptions($key, $minScore, $maxScore, array $options = array() ) {
        $link = $this->getSlaveLink($key);
        return $link->zRangeByScore($key, $minScore, $maxScore, $options);
    }

    /**
     * @param string $key
     * @param int $minScore
     * @param int $maxScore
     * @param bool|true|false $withScore
     * @return array
     */
    public function zRevRangeByScore($key, $maxScore, $minScore, $withScore = false) {
        $link = $this->getSlaveLink($key);
        return $link->zRevRangeByScore($key, $maxScore, $minScore, array('withscores' => $withScore));
    }

    /**
     * @param $key
     * @param $minScore
     * @param $maxScore
     * @param array $options
     * @return array
     */
    public function zRevRangeByScoreWithOptions($key, $maxScore, $minScore, array $options = array() ) {
        $link = $this->getSlaveLink($key);
        return $link->zRevRangeByScore($key, $maxScore, $minScore, $options);
    }

    /**
     * @param string $key
     * @param float $addScore
     * @param float $member
     * @return void
     */
    public function zIncrBy($key, $addScore, $member) {
        $this->addActions(__FUNCTION__, array($key, $addScore, $member));
    }

    /**
     * @param $key
     * @param $start
     * @param $end
     */
    public function zRemRangeByScore($key, $start, $end) {
        $this->addActions(__FUNCTION__, array($key, $start, $end));
    }

    /**
     * @param $key
     * @param $member
     * @return int
     */
    public function zRank($key, $member) {
        $link = $this->getSlaveLink($key);
        $rank = $link->zRank($key, $member);
        if($rank === false) {
            $rank = 0;
        }
        else {
            $rank++;
        }
        return $rank;
    }

    /**
     * @param $key
     * @param $member
     * @return int
     */
    public function zRevRank($key, $member) {
        $link = $this->getSlaveLink($key);
        $rank = $link->zRevRank($key, $member);
        if($rank === false) {
            $rank = 0;
        }
        else {
            $rank++;
        }
        return $rank;
    }

    /**
     * @param $key
     * @param $ttl
     */
    public function expire($key, $ttl) {
        $this->addActions(__FUNCTION__, array($key, $ttl), self::MASTER_TYPE, true);
    }

    /**
     * @param $key
     * @param $ttl
     */
    public function expireAt($key, $ttl) {
        if(!$ttl) {
            return;
        }
        $this->addActions(__FUNCTION__, array($key, $ttl), self::MASTER_TYPE, true);
    }

    /**
     * @param $key
     * @return int
     */
    public function ttl($key) {
        $link = $this->getSlaveLink($key);
        return $link->ttl($key);
    }

    /**
     * 同步删除,会阻塞,平常使用
     * @param $key
     */
    public function delete($key) {
        $this->addActions('del', array($key));
    }

    /**
     * 异步删除,清除脚本使用(使用后,不会修改mysql数据库)
     * @param $key
     */
    public function unlink($key) {
        $this->addActions(__FUNCTION__, array($key));
    }

    /**
     * @param $key
     */
    public function incr($key) {
        $this->addActions(__FUNCTION__, array($key));
    }

    /**
     * @param $key
     */
    public function incrBy($key , $value) {
        $this->addActions(__FUNCTION__, array($key , $value));
    }

    /**
     * @param $key
     * @param $value
     * @param $ttl
     * @return void
     * @throws RedisException
     */
    public function setAndEx($key, $value, $ttl) {
        $this->initConnect(array(self::MASTER_TYPE));
        $this->masterLink->set($key, $value, array('ex' => $ttl));
    }

    /**
     * @param $key
     * @param $ttl
     * @param $isDel
     * @return bool
     * @throws Exception
     */
    public function lock($key, $ttl, $isDel = true) {
        $this->initConnect(array(self::MASTER_TYPE));
        if ($ttl < 0) {
            echo $key, PHP_EOL;
        }
        $ret = $this->masterLink->set($key, $ttl, array('nx', 'ex' => $ttl));
        if($ret) {
            if($isDel) {
                $this->locks[$key] = $ttl;
            } else {
                $this->throwLocks[$key] = $ttl;
            }
        }
        return $ret;
    }

    /**
     * @return bool
     * @throws Exception
     */
    public function unlock() {
        if($this->locks) {
            $this->initConnect(array(self::MASTER_TYPE));
            foreach($this->locks as $key => $value) {
                $this->masterLink->del($key);
            }
        }
        $this->locks = array();
        return true;
    }

    /**
     * 抛异常时删除锁
     * @return true
     * @throws Exception
     */
    public function throwUnlock() {
        if ($this->throwLocks) {
            $this->initConnect(array(self::MASTER_TYPE));
            foreach($this->throwLocks as $key => $value) {
                $this->masterLink->del($key);
            }
        }
        $this->throwLocks = array();
        return true;
    }

    /**
     * @param $key
     * @param $member
     * @return void
     */
    public function sAdd($key, $member) {
        $this->addActions(__FUNCTION__, array($key, $member));
    }

    /**
     * @param $key
     * @param $member
     * @return void
     */
    public function sRem($key, $member) {
        $this->addActions(__FUNCTION__, array($key, $member));
    }

    /**
     * @param $key
     * @param $member
     * @return bool
     */
    public function sIsMember($key, $member) {
        $link = $this->getSlaveLink($key);
        return $link->sIsMember($key, $member);
    }

    /**
     * @param $key
     * @param $count
     * @return array
     */
    public function sRandMember($key, $count = 1) {
        $link = $this->getSlaveLink($key);
        return $link->sRandMember($key, $count);
    }

    /**
     * @param $key
     * @return array
     */
    public function sMembers($key){
        $link = $this->getSlaveLink($key);
        return $link->sMembers($key);
    }


    /**
     * @param $key
     * @return int
     */
    public function sCard($key) {
        $link = $this->getSlaveLink($key);
        return $link->sCard($key);
    }

    /**
     * @param $key1
     * @param $key2
     * @param null $keyN
     * @return array
     */
    public function sDiff($key1 , $key2, $keyN = null ){
        $link = $this->getSlaveLink($key1);
        return $link->sDiff($key1, $key2, $keyN);
    }

    /**
     * @param $key
     * @return int
     */
    public function lLen($key){
        $this->initConnect(array(self::QUEUE_TYPE));
        return $this->queueLink->lLen($key);
    }

    /**
     * @param $pattern
     * @return array
     */
    public function keys($pattern) {
        $link = $this->getSlaveLink($pattern);
        return $link->keys($pattern);
    }

    /**
     * @param $key
     * @return int
     */
    public function type($key) {
        $link = $this->getSlaveLink($key);
        return $link->type($key);
    }

    /**
     * @param $key
     * @return bool
     */
    public function exists($key) {
        $link = $this->getSlaveLink($key);
        return $link->exists($key);
    }

    /**
     * 查看redis系统信息
     * @return string
     * @throws Exception
     */
    public function info() {
        $this->initConnect(array(self::MASTER_TYPE));
        return $this->masterLink->info();
    }

    /**
     * 跳过redis,直接写入到DB
     * @param $table
     * @param $id
     * @param $data
     */
    public function setDbQueue($table, $id, $data) {
        $redisKey = tt_create_rkey(array($table, $id));
        $this->addSyncList($redisKey, $data, array());
    }

    /**
     * 程序专用
     * @param $str
     * @return bool
     */
    public function programmer($str) {
        $str = trim(str_replace('programmer', '', $str));
        $args = explode(' ', $str);
        if(count($args) > 1) {
            $func = array_shift($args);
            if(method_exists($this, $func)) {
                if(strtoupper($func) === 'HMSET') {
                    $args[1] = json_decode($args[1], true);
                }
                call_user_func_array(array($this, $func), $args);
                $this->commitMulti();
                return true;
            }
        }
        return false;
    }

    /**
     * 重命名
     * @param string $oldKey
     * @param string $newKey
     * @return void
     */
    public function rename($oldKey, $newKey) {
        $this->addActions(__FUNCTION__, array($oldKey, $newKey),  self::MASTER_TYPE, true);
    }

    /**
     * 删除key过期时间
     * @param $key
     */
    public function persist($key) {
        $this->addActions(__FUNCTION__, array($key));
    }

    /**
     * @param $keys
     * @param $func
     * @param mixed ...$args
     * @return array|false|void
     * @throws Exception
     */
    public function pipeline($keys, $func, ...$args) {
        if(empty($keys) || !is_array($keys)) {
            return array();
        }
        $link = $this->getSlaveLink($keys[0]);

        $limit = 1000;
        $group = ceil(count($keys) / $limit);
        $result = [];
        for ($i = 0; $i < $group; $i++) {
            $slices = array_slice($keys, $i * $limit, $limit);
            $link->multi(Redis::PIPELINE);
            foreach ($slices as $key) {
                call_user_func(array($link, $func), $key, ...$args);
            }
            $sliceResult = $link->exec();
            array_push($result, ...$sliceResult);
        }
        return $result;
    }
    
    /**
     * scan迭代器
     * @param $iterator
     * @param null $pattern
     * @param int $count
     * @return array|false
     * @throws Exception
     */
    public function scan(&$iterator, $pattern = null, $count = 0) {
        $link = $this->getSlaveLink($pattern);
        return $link->scan($iterator, $pattern, $count);
    }

    /**
     * 添加批量查询
     * @param $key
     * @param $hashKeys
     */
    public function addPipelineKeys($key, $hashKeys) {
        array_push($this->pipelineKeys, [$key, $hashKeys]);
    }

    /**
     * 批量查询返回值
     * @return array|void
     * @throws Exception
     */
    public function pipeValues() {
        if (empty($this->pipelineKeys)) {
            return array();
        }
        $link = $this->getSlaveLink($this->pipelineKeys[0][0]);
        $link->multi(Redis::PIPELINE);
        foreach ($this->pipelineKeys as $ks) {
            call_user_func(array($link, 'hMGet'), $ks[0], $ks[1]);
        }
        $result = $link->exec();
        $this->pipelineKeys = [];
        return $result;
    }
}
