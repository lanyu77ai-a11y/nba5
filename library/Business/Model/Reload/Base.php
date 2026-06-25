<?php
class Model_Reload_Base extends Model_Redis_Base {
    /**
     * 分页加载数量
     */
    const PAGE_LIMIT = 100;

    /**
     * 加载时临时数据(只有在加载中有效，避免数据重复从数据库加载)
     * @var array
     */
    private static $loadData = array();

    /**
     * 玩家区服id
     * @var int
     */
    protected $serverId = 0;

    public static $staticSid;

    public function __construct() {
        parent::__construct();
        $this->serverId = &self::$staticSid;
    }

    /**
     * @param $key
     * @return mixed|null
     */
    protected function getData($key) {
        return self::$loadData[$key] ?? null;
    }

    /**
     * @param $key
     * @param $value
     */
    protected function setData($key, $value) {
        self::$loadData[$key] = $value;
    }

    /**
     * 更改redis key有效期
     * @param $playerId
     * @param $expireTime
     */
    protected function expired($playerId, $expireTime) {}

    /**
     * MySQL拉取数据缓存到redis
     * @param $playerId
     * @param $expireTime
     */
    protected function reload($playerId, $expireTime) {}

    /**
     * 清除加载数据
     */
    public function clear() {
        self::$loadData = array();
    }
}