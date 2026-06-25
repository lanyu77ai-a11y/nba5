<?php
class Model_Redis_Base {
    /** @var Parent_Redis_Base $redis */
    protected $redis = null;
    /** @var Parent_Redis_Base $solidRedis */
    protected $solidRedis = null;
    /** @var Parent_Redis_Base $crossRedis */
    protected $crossRedis = null;

    public function __construct() {
        $this->redis = RDB(C('REDIS'));
        $this->solidRedis = RDB(C('SOLID_REDIS'));
        $this->crossRedis = RDB(C('REDIS.CROSS'));
    }

    /**
     * 添加防并发锁
     * @param $lockKey
     * @param $ttl
     * @param $isDel
     * @return int|boolean
     */
    public function addLock($lockKey, $ttl = 5, $isDel = true) {
        return $this->solidRedis->lock($lockKey, $ttl, $isDel);
    }

    /**
     * 删除并发锁
     * @param $lockKey
     */
    public function delLock($lockKey) {
        $this->solidRedis->delete($lockKey);
    }

    /**
     * 获取锁的存储数据(有数据代表锁还未过期)
     * @param $lockKey
     * @return array|bool|string
     */
    public function getLockValue($lockKey) {
        return $this->solidRedis->get($lockKey);
    }

    /**
     * 获取新主键ID
     * @param $tableName
     * @param int $step
     * @return int
     */
    public function getCreateId($tableName, int $step = 0) {
        $key = $tableName.'_id';
        if (!$step) {
            return $this->solidRedis->rawIncr($key);
        }
        return $this->solidRedis->rawIncrBy($key, $step);
    }

    /**
     * 跨服自增id
     * @param $tableName
     * @param int $step
     * @return int
     * @throws Exception
     */
    public function getCrossCreateId($tableName, int $step = 0) {
        $key = $tableName.'_id';
        if (!$step) {
            return $this->crossRedis->rawIncr($key);
        }
        return $this->crossRedis->rawIncrBy($key, $step);
    }

    /**
     * hMGet||hGetAll
     * @param $key
     * @param array $hashKeys
     * @param bool $isSolid
     * @return array|bool|int|string
     */
    protected function getInfoByKey($key, array $hashKeys = array(), $isSolid = false) {
        $redis = $isSolid ? $this->solidRedis : $this->redis;
        if(!empty($hashKeys)) {
            return $redis->hMGet($key, $hashKeys);
        }

        return $redis->hGetAll($key);
    }



    /**
     * 忽略同步
     * @param $ignore true:不同步mysql false:同步
     */
    public function ignoreSync($ignore) {
        $this->redis->setIgnoreSync($ignore);
        $this->solidRedis->setIgnoreSync($ignore);
        $this->crossRedis->setIgnoreSync($ignore);
    }

    /**
     * REDIS提交
     */
    public function commitMulti() {
        $this->solidRedis->commitMulti();
        $this->crossRedis->commitMulti();
        //queue依赖redis提交，必须放在后面执行提交
        $this->redis->commitMulti();
    }

    /**
     * redis批量获取
     * @return array[]
     * @throws Exception
     */
    public function pipeValues() {
        return $this->redis->pipeValues();
    }

    /**
     * solidRedis批量获取
     * @return array[]
     * @throws Exception
     */
    public function sPipeValues() {
        return $this->solidRedis->pipeValues();
    }

    /**
     * REDIS清空
     */
    public function clear() {
        $this->redis->clear();
        $this->solidRedis->clear();
        $this->crossRedis->clear();
    }

    /**
     * 抛异常时加的锁释放掉(只有PHP-FPM在使用,CLI模式没有支持)
     */
    public function throwUnlock() {
        $this->redis->throwUnlock();
        $this->solidRedis->throwUnlock();
        $this->crossRedis->throwUnlock();
    }

    /**
     * 跨服防并发锁
     * @param $lockKey
     * @param int $ttl
     * @param bool $isDel
     * @return bool
     * @throws Exception
     */
    public function addCrossLock($lockKey, $ttl = 5, $isDel = true) {
        return $this->crossRedis->lock($lockKey, $ttl, $isDel);
    }
}