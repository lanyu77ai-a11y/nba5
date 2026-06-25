<?php
class Model_User_Base extends Model_Base {
    /**
     * 玩家id
     * @var int
     */
    public $uid = 0;

    /**
     * 玩家区服
     * @var int
     */
    public $serverId = 0;


    /**
     * 玩家渠道
     * @var string
     */
    public $channel = '';

    /**
     * 玩家渠道来源
     * @var string
     */
    public $subFrom = '';

    /**
     * 玩家过期时间
     * @var int
     */
    public $playerExpireTime = 0;

    private static $staticPid;
    private static $staticSid;
    private static $staticChannel;
    private static $staticSubFrom;
    private static $staticExpireTime = 0;

    public function __construct() {
        parent::__construct();
        $this->uid = &self::$staticPid;
        $this->serverId = &self::$staticSid;
        $this->channel = &self::$staticChannel;
        $this->subFrom = &self::$staticSubFrom;
        $this->playerExpireTime = &self::$staticExpireTime;
    }

    /**
     * 设置玩家id
     * @param $playerId
     * @return $this
     */
    public function setPlayerId($playerId, $player = array()) {
        if(empty($player)) {
            $player = Redis('Player')->getPlayerById($playerId, ['id', 'expire_time', 'server_id', 'channel', 'sub_from']);
        }
        $staticServer = Static_Data::getServerInfo($player['server_id']);
        self::$staticPid = $playerId;
        self::$staticSid = (int)$player['server_id'];
        self::$staticChannel = $player['channel'];
        self::$staticSubFrom = $player['sub_from'];
        self::$staticExpireTime = (int)$player['expire_time'];
        return $this;
    }

    /**
     * 添加防并发锁
     * @param null $lockKey
     * @param int $ttl
     * @param bool $isDel
     * @return boolean
     * @throws Exception
     */
    protected function addLock($lockKey = null, $ttl = 5, $isDel = true) {
        $exception = 0;
        if(empty($lockKey)) {
            $lockKey = tt_create_rkey(array(Model_Redis_Player::TABLE_LOCK, $this->uid));
            $exception = 1;
        }
        $result = Redis()->addLock($lockKey, $ttl, $isDel);
        if(!$result && $exception) {
            E(Constant_Status::PLAYER_LOCKED);
        }
        return $result;
    }

    /**
     * 设置玩家数据过期时间
     * @param $expireTime int 玩家过期时间
     * @return $this
     */
    public function setPlayerExpireTime(int $expireTime) {
        self::$staticExpireTime = $expireTime;
        return $this;
    }

}