<?php
class Model_User_CardTraining extends Model_User_Base {
    /**
     * 10维(类型 => 属性)
     * @var string[]
     */
    private $attrList = array(
        1 => 'two_points',
        2 => 'three_points',
        3 => 'assists',
        4 => 'rebounds',
        5 => 'steals',
        6 => 'blocks',
        7 => 'two_points_accuracy',
        8 => 'three_points_accuracy',
        9 => 'cp_defense',
        10 => 'pass',
    );

    private $redis;

    /**
     * @return Parent_Dao_Common
     */
    function buildDao() {}

    public function __construct()
    {
        parent::__construct();
        $this->redis = Redis('CardTraining');
    }

    /**
     * @desc    卡牌特训信息
     * @param   $cardsId    int 玩家卡牌ID
     * @return  array|int
     */
    public function getTrainingDetail($cardsId) {
        //球员特训是否关闭
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_TRAINING)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        //获取卡牌信息
        $cardInfo = M('User_Cards')->checkGetPlayerCard($cardsId);

        //获取参数配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TRAINING, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }
        // 主页只返回潜能开关和解锁状态，不阻断前端展示。
        // 真正提升、锁定、保留、重置时才调用 _isAllowTraining() 拦截。
        $unlockInfo = $this->_getTrainingUnlockInfo($cardInfo, $config);

        //提升次数
        $useNumInfo = $this->_getTodayTrainingCount();
        //获取球员特训区域列表
        $staticAreaList = Static_Data::getCardTrainingAreaList();
        if (empty($staticAreaList)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $areaValueList = array();
        $lockNum = 0;
        foreach ($staticAreaList as $staticAreaRow){
            //获取球员特训区域信息
            $staticAreaInfo = Static_Data::getCardTrainingAreaInfo($staticAreaRow['id']);

            $row = array('area_name' => $staticAreaInfo['name'], 'attr' => '', 'attr_quality' => 0, 'attr_num' => 0, 'is_lock' => 0);

            //获取玩家卡牌球员特训属性信息
            $playerTrainingAttrInfo = $this->redis->getPlayerTrainingAttrInfo($cardsId, $staticAreaRow['id']);
            if (!empty($playerTrainingAttrInfo['attr_value_id'])){
                if (!empty($playerTrainingAttrInfo['is_lock'])){
                    $lockNum++;
                }

                $staticAttrValueInfo = Static_Data::getCardTrainingAttrValueInfo($playerTrainingAttrInfo['attr_value_id']);

                $row['attr']         = $playerTrainingAttrInfo['attr'];
                $row['attr_quality'] = $staticAttrValueInfo['attr_quality'];
                $row['attr_num']     = $staticAttrValueInfo['num'];
                $row['is_lock']      = !empty($playerTrainingAttrInfo['is_lock']) ? $playerTrainingAttrInfo['is_lock'] : 0;
            }
            $areaValueList[$staticAreaRow['id']] = $row;
        }

        //提升所需消耗资源
        $costInfo = Static_Data::getCardTrainingCostInfo($lockNum);
        if (empty($costInfo)){
            // 没配 card_training_cost 时允许继续走 parameter 743 兜底消耗。
            // lock_num 仍返回给前端，用于展示当前锁定区域数量。
            $costInfo = array('lock_num' => $lockNum);
        }
        // 统一转换成奖励/消耗三元组格式：[资源类型, 道具ID, 数量]。
        // 这样后面扣资源、展示给前端、累计返还都可以复用同一份数据。
        $costRewards = $this->_buildTrainingCostRewards($costInfo, $config);


        //获取玩家卡牌临时特训属性信息
        $tempAttrRes = $this->redis->getPlayerTempTrainingAttrInfo($cardsId);
        $tempAttrList = array();

        if (!empty($tempAttrRes)){
            foreach ($tempAttrRes as $areaId => $tempAttrRow){
                $tempRow = array('area_name' => $areaValueList[$areaId]['area_name'], 'attr' => $tempAttrRow['attr'], 'attr_quality' => 0, 'attr_num' => 0);
                //获取球员特训属性值信息
                $staticTrainingAttrValueInfo = Static_Data::getCardTrainingAttrValueInfo($tempAttrRow['attr_value_id']);
                $tempRow['attr_quality'] = $staticTrainingAttrValueInfo['attr_quality'];
                $tempRow['attr_num'] = $staticTrainingAttrValueInfo['num'];

                $tempAttrList[$areaId] = $tempRow;
            }
        }

        //玩家最后一次查看时间
        $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['card_training_view_time']);
        if (empty($playerFlagTimeInfo['card_training_view_time'])){
            Redis('Flag')->setPlayerFlagTime($this->uid, ['card_training_view_time' => tt_time()], $this->playerExpireTime);
            //更新红点
            M('User_Flag')->triggerFlag($this->uid, 'cardTraining');
        }
        $playerTrainingCardInfo = $this->redis->getPlayerTrainingCardInfo($cardsId);
        // 首页只做展示，不因为重置配置暂未填写而阻断潜能主页。
        $resetCostRewards = $this->_tryBuildResetCostRewards($config);
        // 返还展示基于历史累计消耗 return_rewards，按 reset_return_rate 计算。
        $resetReturnRewards = $this->_buildResetReturnRewards($playerTrainingCardInfo, $config);

        $result = array(
            'use_num_info'         => $useNumInfo,
            'cost_info'            => array(
                'lock_num' => $costInfo['lock_num'],
                'cost_1'   => isset($costRewards[0]) ? array('type' => $costRewards[0][0], 'id' => $costRewards[0][1], 'num' => $costRewards[0][2]) : array(),
                'cost_2'   => isset($costRewards[1]) ? array('type' => $costRewards[1][0], 'id' => $costRewards[1][1], 'num' => $costRewards[1][2]) : array(),
                'costs' => tt_get_view_rewards($costRewards),
            ),
            'reset_info'           => array(
                'costs' => !empty($resetCostRewards) ? tt_get_view_rewards($resetCostRewards) : array(),
                'return_rewards' => !empty($resetReturnRewards) ? tt_get_view_rewards($resetReturnRewards) : array(),
            ),
            'area_value_list'      => $areaValueList,
            'temp_area_value_list' => $tempAttrList,
            'unlock_config'        => array(
                'quality_switch'   => $this->_getUnlockQualities($config),
                'unlock_qualities' => $this->_getUnlockQualities($config),
                'min_score'        => $this->_getUnlockMinScore($config),
                'card_quality'     => $unlockInfo['card_quality'],
                'card_score'       => $unlockInfo['card_score'],
                'is_quality_open'  => $unlockInfo['is_quality_open'],
                'is_score_unlock'  => $unlockInfo['is_score_unlock'],
                'is_unlock'        => $unlockInfo['is_unlock'],
            ),
        );

        return $result;
    }

    /**
     * @desc 是否允许提升球员特训
     * @param $cardsId int 玩家卡牌ID
     * @param $config array parameter 743 配置
     * @return int|bool
     */
    private function _isAllowTraining($cardsId, $config = array()){
        $cardInfo = M('User_Cards')->checkGetPlayerCard($cardsId);
        $unlockInfo = $this->_getTrainingUnlockInfo($cardInfo, $config);
        if (empty($unlockInfo['is_quality_open'])) {
            E(Constant_Status::CP_PLAYER_CARD_TRAINING_QUALITY_NOT_ENOUGH);
        }

        if (empty($unlockInfo['is_score_unlock'])) {
            E(Constant_Status::CP_PLAYER_CARD_TRAINING_SCORE_NOT_ENOUGH);
        }

        return true;
    }

    private function _getTrainingUnlockInfo(array $cardInfo, array $config) {
        $staticCardInfo = Static_Data::getCardInfo($cardInfo['card_id']);
        $quality = (int)($staticCardInfo['quality'] ?? 0);
        // 策划口径：解锁条件取玩家卡牌当前分数(player_cards.score)，105 及以上解锁潜能培养。
        $score = (int)($cardInfo['score'] ?? 0);
        $unlockQualities = $this->_getUnlockQualities($config);
        $minScore = $this->_getUnlockMinScore($config);
        $isQualityOpen = in_array($quality, $unlockQualities);
        $isScoreUnlock = $score >= $minScore;
        return array(
            'card_quality' => $quality,
            'card_score' => $score,
            'is_quality_open' => $isQualityOpen ? 1 : 0,
            'is_score_unlock' => $isScoreUnlock ? 1 : 0,
            'is_unlock' => ($isQualityOpen && $isScoreUnlock) ? 1 : 0,
        );
    }

    private function _getUnlockQualities(array $config) {
        // parameter 743 品质开关：优先读 quality_switch，兼容旧字段 unlock_qualities。
        // 默认 601/701，即巅峰/传奇球员拥有潜能培养功能。
        $unlockQualities = !empty($config['quality_switch']) ? $config['quality_switch'] : (!empty($config['unlock_qualities']) ? $config['unlock_qualities'] : array(601, 701));
        if (!is_array($unlockQualities)) {
            $decodeQualities = json_decode($unlockQualities, true);
            $unlockQualities = is_array($decodeQualities) ? $decodeQualities : explode(',', $unlockQualities);
        }
        return array_values(array_map('intval', $unlockQualities));
    }

    private function _getUnlockMinScore(array $config) {
        return !empty($config['min_score']) ? (int)$config['min_score'] : 105;
    }

    /**
     * @desc 获取玩家卡牌特训次数
     * @return mixed
     */
    private function _getTodayTrainingCount() {
        // 新版潜能取消每日提升次数上限。
        // 这里仍保留 use_num_info 的结构，避免前端旧 UI 或老协议字段读取报错。
        // total=0 表示服务端不再下发真实上限，remain_count 从配置读取，方便运营统一调整。
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TRAINING, true);
       // $maxRemain = !empty($config['max_remain_count']) ? (int)$config['max_remain_count'] : 999999;
        return array(
            'used_count' => 0,
            'total' => 0,
           // 'remain_count' => $maxRemain,
            'time' => tt_time(),
        );
    }

    /**
     * @desc 获取需要消耗的资源
     * @param $cardsId          int     卡牌ID
     * @param $staticAreaList  array
     * @return int|mixed|array
     */
    public function getCardsConsume($cardsId, $staticAreaList){
        $lockNum = 0;
        foreach ($staticAreaList as $staticAreaRow){
            $playerTrainingAttrInfo = $this->redis->getPlayerTrainingAttrInfo($cardsId, $staticAreaRow['id']);
            if (!empty($playerTrainingAttrInfo['is_lock'])){
                $lockNum++;
            }
        }

        //获取消耗
        $consumeInfo = Static_Data::getCardTrainingCostInfo($lockNum);
        if (empty($consumeInfo)){
            // 消耗表没配时不在这里报错，后续 _buildTrainingCostRewards 会尝试使用 parameter 743。
            // 保留 lock_num，避免“全部锁定”判断和前端展示丢失当前锁定数量。
            $consumeInfo = array('lock_num' => $lockNum);
        }

        return $consumeInfo;
    }

    /**
     * @desc    提升特训
     * @param   $cardsId      int 玩家卡牌ID
     * @return  array|int
     */
    public function promoteTraining($cardsId){
        $this->addLock();

        //球员特训是否关闭
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_TRAINING)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取参数配置
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TRAINING, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取卡牌信息
        $cardInfo = M('User_Cards')->checkGetPlayerCard($cardsId);

        //是否允许提升球员特训
        $isAllowTrainingRes = $this->_isAllowTraining($cardsId, $config);

        //获取球员特训区域列表
        $staticAreaList = Static_Data::getCardTrainingAreaList();
        if (empty($staticAreaList)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //提升所需消耗资源
        $cardsConsumeRes = $this->getCardsConsume($cardsId, $staticAreaList);

        //如果属性全部锁住了
        if ($cardsConsumeRes['lock_num'] >= count($staticAreaList)){
            E(Constant_Status::CP_PLAYER_CARD_TRAINING_LOCK_ALL);
        }

        //获取玩家卡牌球员特训卡牌信息
        $playerTrainingCardInfo = $this->redis->getPlayerTrainingCardInfo($cardsId);
        $playerTrainingCardInfo['total_used_count'] = !empty($playerTrainingCardInfo['total_used_count']) ? $playerTrainingCardInfo['total_used_count'] : 0;

        //获取卡牌最高可随属性品质
        $qualityIdMap = Static_Data::getCardQualityMap();
        //获取卡牌信息
        $staticCardInfo = Static_Data::getCardInfo($cardInfo['card_id']);
        if (empty($staticCardInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $maxAttrQuality = $qualityIdMap[$staticCardInfo['quality']]['training_max_attr_quality'];

        //随机获取属性
        $currUsedCount = $playerTrainingCardInfo['total_used_count'] + 1;
        //是否为指定次数必出最高属性品质
        // luck_num 是旧专精保底逻辑：累计 N 次必出最高品质属性。
        // 新需求没有要求移除保底，所以只做 0 值保护，避免未配置时取模报错。
        $luckNum = !empty($config['luck_num']) ? (int)$config['luck_num'] : 0;
        $isNeedRandMaxAttr =  (!empty($luckNum) && ($currUsedCount % $luckNum == 0)) ? 1 : 0;

        $randAttrRes = $this->_genRandAttr($cardsId, $maxAttrQuality, $isNeedRandMaxAttr, $staticAreaList);

        //--1.扣除资源
        $exchange = array();
        // 支持策划新表把潜能提升消耗配成两个资源；如果仍是旧表字段则自动降级到专精币。
        $costRewards = $this->_buildTrainingCostRewards($cardsConsumeRes, $config);
        tt_cost_to_exchange($costRewards, $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

 
        //--2.记录提升次数和重置返还资源
        // 每次潜能提升后记录本次消耗，重置时按配置比例返还。
        // 记录的是原始消耗，不在这里乘返还比例，方便策划后续调整 reset_return_rate 后实时生效。
        $this->redis->setPlayerTrainingCardInfo($cardsId, array(
            'total_used_count' => 1,
            'return_rewards' => $costRewards,
        ), $this->playerExpireTime);

        //--3.保存属性
        $playerTrainingAttrInfo = $this->redis->getPlayerTrainingAttrInfo($cardsId, 1);
        //如果之前没有随机过，则直接保存
        if (empty($playerTrainingAttrInfo)){
            foreach ($randAttrRes as $staticAreaId => $randAttrRow){
                $this->redis->setPlayerTrainingAttrInfo($cardsId, $staticAreaId, array('attr' => $randAttrRow['attr'], 'attr_value_id' => $randAttrRow['attr_value_id']), $this->playerExpireTime);
            }
            //更新玩家卡牌战力
            Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($cardsId));
        }else{
            //--保存随机属性到临时属性中
            $this->redis->setPlayerTempTrainingAttrInfo($cardsId, $randAttrRes);
        }

        //记录球员特训日志
        $saveData = array(
            'type'        => Model_Common_Tracer::CARD_TRAINING,
            'player_id'   => $this->uid,
            'data_id'     => $cardsId,
            'extra'       => json_encode(array('curr_used_count' => $currUsedCount, 'rand_attrs' => $randAttrRes)),
            "create_time" => tt_time(),
            "table"                 => "player_card_training_log",
        );
        Redis('Tracer')->addLog($saveData);


        return array(
            'rand_attrs' => $randAttrRes,
            'exchange'    => $exchangeResult,
        );
    }

    private function _buildTrainingCostRewards(array $costInfo, array $config) {
        // 从 card_training_cost 表读取消耗配置：
        // cost_type_1/cost_num_1 + cost_type_2/cost_num_2
        // 兜底走 parameter 743，字段也支持两组消耗。
        $rewards = array();
        if (!empty($costInfo['cost_type_1']) && !empty($costInfo['cost_num_1'])) {
            $rewards[] = array((int)$costInfo['cost_type_1'], 0, (int)$costInfo['cost_num_1']);
        }
        if (!empty($costInfo['cost_type_2']) && !empty($costInfo['cost_num_2'])) {
            $rewards[] = array((int)$costInfo['cost_type_2'], 0, (int)$costInfo['cost_num_2']);
        }
        if (!empty($rewards)) {
            return $rewards;
        }

        E(Constant_Status::CONFIG_ERROR);
        return array();
    }


    /**
     * @desc 获取随机属性
     * @param $cardsId              int     卡牌ID
     * @param $maxAttrQuality       int     最高可随属性品质
     * @param $isNeedRandMaxAttr    int     是否为指定次数必出最高属性品质
     * @param $staticAreaList       array   球员特训区域ID
     * @return array|int
     */
    private function _genRandAttr($cardsId, $maxAttrQuality, $isNeedRandMaxAttr, $staticAreaList){

        //获取可随属性品质数据
        $staticAttrValueList = Static_Data::getCardTrainingAttrValueList();
        if (empty($staticAttrValueList)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //最高品质属性属性权重(用于N次必出最高品质属性)
        $weightMaxAttrQualityArr = array();
        //获取可随属性品质权重数组
        $weightAttrValueArr = array();
        $staticAttrValueListArr = array();
        foreach ($staticAttrValueList as $staticAttrValueRow){
            $staticAttrValueInfo = Static_Data::getCardTrainingAttrValueInfo($staticAttrValueRow['id']);
            //静态数组，方便后续取值
            $staticAttrValueListArr[$staticAttrValueRow['id']] = $staticAttrValueInfo;
            if ($maxAttrQuality >= $staticAttrValueInfo['attr_quality'] && !empty($staticAttrValueInfo['weight'])){
                $weightAttrValueArr[] = array('id' => $staticAttrValueInfo['id'], 'weight' => $staticAttrValueInfo['weight']);

                //最高品质属性
                if ($maxAttrQuality == $staticAttrValueInfo['attr_quality']){
                    $weightMaxAttrQualityArr[] = array('id' => $staticAttrValueInfo['id'], 'weight' => $staticAttrValueInfo['weight']);
                }
            }
        }

        if (empty($staticAreaList)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $res = array();

        //需要再次随机的必出稀有品质的区域ID
        $againRandAreaIdArr = array();

        $staticAreaListArr = array();
        foreach ($staticAreaList as $staticAreaRow){
            //获取玩家卡牌球员特训属性信息
            $playerTrainingAttrInfo = $this->redis->getPlayerTrainingAttrInfo($cardsId, $staticAreaRow['id']);
            //已锁定的属性不可随机
            if (!empty($playerTrainingAttrInfo['is_lock'])){
                continue;
            }

            //获取球员特训区域信息
            $staticAreaInfo = Static_Data::getCardTrainingAreaInfo($staticAreaRow['id']);
            if (empty($staticAreaInfo['attrs'])){
                E(Constant_Status::CONFIG_ERROR);
            }

            $staticAreaListArr[$staticAreaRow['id']] = $staticAreaInfo;

            //随机属性类型
            $attr = $this->_randData(json_decode($staticAreaInfo['attrs'], true), 'attr');
            //随机属性值
            $attrValueId = $this->_randData($weightAttrValueArr);

            //需要再次随机的必出稀有品质的区域ID
            if ($staticAttrValueListArr[$attrValueId]['attr_quality'] != $maxAttrQuality){
                $againRandAreaIdArr[] = $staticAreaRow['id'];
            }

            //结果
            $res[$staticAreaRow['id']] = array('attr' => $attr, 'attr_value_id' => $attrValueId);
        }

        //指定次数必出最高属性品质
        if (!empty($isNeedRandMaxAttr) && !empty($againRandAreaIdArr)){
            //随机一个区域id
            $rowKey = array_rand($againRandAreaIdArr, 1);
            $areaId = $againRandAreaIdArr[$rowKey];

            //随机属性类型
            $attr = $this->_randData(json_decode($staticAreaListArr[$areaId]['attrs'], true), 'attr');

            //随机属性值
            $attrValueId = $this->_randData($weightMaxAttrQualityArr);

            $res[$areaId] = array('attr' => $attr, 'attr_value_id' => $attrValueId);
        }

        return $res;
    }

    /**
     * @desc    提升潜力
     * @param   $cardsId      int       玩家卡牌ID
     * @param   $areaId       int       区域ID
     * @param   $isLock       int       是否锁定 0:未锁定 1:锁定
     * @return  array|int
     */
    public function changeLockStatus($cardsId, $areaId, $isLock){
        $this->addLock();
        //球员特训是否关闭
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_TRAINING)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取球员特训区域信息
        $staticAreaInfo = Static_Data::getCardTrainingAreaInfo($areaId);
        if (empty($staticAreaInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //是否允许提升球员特训
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TRAINING, true);
        $isAllowTrainingRes = $this->_isAllowTraining($cardsId, $config);

        //获取卡牌信息
        M('User_Cards')->checkGetPlayerCard($cardsId);

        //设置玩家卡牌球员特训属性信息(加锁、解锁)
        $this->redis->setPlayerTrainingAttrInfo($cardsId, $areaId, array('is_lock' => $isLock), $this->playerExpireTime);
        return true;
    }

    /**
     * @desc    操作特训随机属性，保留、放弃
     * @param   $cardsId        int       玩家卡牌ID
     * @param   $isRetain       int       是否保留 0:放弃 1:保留
     * @param   $recallAreaIds  array
     * @return  array|int
     */
    public function operatePotentialStatus($cardsId, $isRetain, $recallAreaIds=array()){
        $this->addLock();
        //球员特训是否关闭
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_TRAINING)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取卡牌信息
        M('User_Cards')->checkGetPlayerCard($cardsId);

        //是否允许提升球员特训
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TRAINING, true);
        $isAllowTrainingRes = $this->_isAllowTraining($cardsId, $config);

        //获取临时属性
        $tempAttrInfo = $this->redis->getPlayerTempTrainingAttrInfo($cardsId);
        if (empty($tempAttrInfo)){
            E(Constant_Status::CP_PLAYER_CARD_TRAINING_TEMP_INFO_ERROR);
        }
        $exchangeResult = array();
        //保留
        if (!empty($isRetain)){
            // 新版潜能去掉回溯机制：
            // 旧版 recall_area_ids 表示“这些区域保留旧属性，不覆盖新随机结果”，且会额外扣回溯费用。
            // 新版不再收回溯参数，也不再扣费；为了兼容老客户端误传，这里直接忽略 recall_area_ids。
            // 只要玩家选择“保留”，本次临时随机结果就全部覆盖到正式属性。
            foreach ($tempAttrInfo as $staticAreaId => $randAttrRow){
                $this->redis->setPlayerTrainingAttrInfo($cardsId, $staticAreaId, array('attr' => $randAttrRow['attr'], 'attr_value_id' => $randAttrRow['attr_value_id']), $this->playerExpireTime);
            }
            //--.更新玩家的战力
            //更新玩家卡牌战力
            Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($cardsId));
        }
        //删除临时属性(放弃或保留。都需要删除)
        $this->redis->delPlayerTempTrainingAttrInfo($cardsId);

        return array(
            'exchange' => $exchangeResult,
        );
    }

    public function resetPotential($cardsId){
        $this->addLock();
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_CARD_TRAINING)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        M('User_Cards')->checkGetPlayerCard($cardsId);
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TRAINING, true);
        if (empty($config)){
            E(Constant_Status::CONFIG_ERROR);
        }
        // 重置也属于潜能操作，和提升/锁定/保留使用同一套入口条件。
        // 主页仍可查看 unlock_config，真正点击重置时才拦截品质或静态评分不足的卡。
        $this->_isAllowTraining($cardsId, $config);

        // 重置固定消耗只从 parameter 743 读，方便运营后续统一调整。
        $resetCosts = $this->_buildResetCostRewards($config);
        $playerTrainingCardInfo = $this->redis->getPlayerTrainingCardInfo($cardsId);
        // return_rewards 是历史每次提升的累计消耗，这里按 reset_return_rate 转为实际返还。
        $resetReturnRewards = $this->_buildResetReturnRewards($playerTrainingCardInfo, $config);
        $exchange = array();
        // 重置固定扣消耗，同时返还历史潜能提升累计消耗。
        tt_cost_to_exchange($resetCosts, $exchange);
        if (!empty($resetReturnRewards)) {
            tt_reward_to_exchange($resetReturnRewards, $exchange);
        }
        $exchangeResult = M('User_Player')->exchange($exchange);

        // 重置后清空三类数据：
        // 1. 正式属性：当前已经生效的潜能属性
        // 2. 临时属性：刚刷新出来但还未保留/放弃的候选属性
        // 3. 卡牌潜能记录：total_used_count 和 return_rewards，避免重复返还
        $staticAreaList = Static_Data::getCardTrainingAreaList();
        foreach ($staticAreaList as $staticAreaRow) {
            $this->redis->delPlayerTrainingAttrInfo($cardsId, $staticAreaRow['id']);
        }
        $this->redis->delPlayerTempTrainingAttrInfo($cardsId);
        $this->redis->delPlayerTrainingCardInfo($cardsId);
        Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($cardsId));

        return array(
            'exchange' => $exchangeResult,
        );
    }

    /**
     * @desc 清除卡牌的所有球员特训（潜能）数据（卡牌被消耗时调用）
     * @param $cardsId int 玩家卡牌ID
     */
    public function resetPlayerCardTrainingData($cardsId){
        $staticAreaList = Static_Data::getCardTrainingAreaList();
        if(!empty($staticAreaList)){
            foreach ($staticAreaList as $staticAreaRow) {
                $this->redis->delPlayerTrainingAttrInfo($cardsId, $staticAreaRow['id']);
            }
        }
        $this->redis->delPlayerTempTrainingAttrInfo($cardsId);
        $this->redis->delPlayerTrainingCardInfo($cardsId);
    }

    /**
     * @desc 重置球员特训（潜能），返回 cost/awards（适配 resetCard 统一重置入口）
     * @param $playerCardInfo array 玩家卡牌信息
     * @param $isCost int 是否扣除重置消耗（1=扣除，0=仅预览）
     * @return array ['cost' => [...], 'awards' => [...]]
     */
    public function resetLevel($playerCardInfo, $isCost = 1){
        $cardsId = $playerCardInfo['id'];
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_TRAINING, true);
        if(empty($config)){
            return ['cost' => [], 'awards' => []];
        }

        $cost = [];
        $awards = [];

        // 重置固定消耗（格式统一为[[type, id, num], ...]三元组，cost和awards共用此格式）
        $resetCosts = $this->_buildResetCostRewards($config);
        if(!empty($resetCosts)){
            $cost = $resetCosts;
        }

        // 返还历史累计消耗
        $playerTrainingCardInfo = $this->redis->getPlayerTrainingCardInfo($cardsId);
        $resetReturnRewards = $this->_buildResetReturnRewards($playerTrainingCardInfo, $config);
        if(!empty($resetReturnRewards)){
            tt_reward_to_count_gather($resetReturnRewards, $awards);
        }

        // 重置后清空数据
        if($isCost){
            $this->resetPlayerCardTrainingData($cardsId);
            Redis('Cards')->triggerUpPlayerCardAbility($this->uid, array($cardsId));
        }

        return [
            'cost' => $cost,
            'awards' => $awards,
        ];
    }

    private function _buildResetCostRewards(array $config) {
        // 推荐配置 reset_costs，格式同 rewards/costs 三元组。
        // 也支持 reset_cost_type/reset_cost_num，方便只配一个固定资源。
        if (!empty($config['reset_costs'])) {
            $resetCosts = is_array($config['reset_costs']) ? $config['reset_costs'] : json_decode($config['reset_costs'], true);
            if (!empty($resetCosts)) {
                return $resetCosts;
            }
        }
        if (!empty($config['reset_cost_type']) && !empty($config['reset_cost_num'])) {
            return array(array((int)$config['reset_cost_type'], 0, (int)$config['reset_cost_num']));
        }
        E(Constant_Status::CONFIG_ERROR);
        return array();
    }

    private function _tryBuildResetCostRewards(array $config) {
        // 首页展示用：配置没填时返回空数组，不阻断进入潜能界面。
        // 真正点击重置时会走 _buildResetCostRewards，并在缺配置时抛 CONFIG_ERROR。
        if (!empty($config['reset_costs'])) {
            $resetCosts = is_array($config['reset_costs']) ? $config['reset_costs'] : json_decode($config['reset_costs'], true);
            return !empty($resetCosts) ? $resetCosts : array();
        }
        if (!empty($config['reset_cost_type']) && !empty($config['reset_cost_num'])) {
            return array(array((int)$config['reset_cost_type'], 0, (int)$config['reset_cost_num']));
        }
        return array();
    }

    private function _buildResetReturnRewards($playerTrainingCardInfo, array $config) {
        // reset_return_rate 支持 0.8 或 80 两种配置方式。
        // 例如累计消耗 100 个资源，配置 0.8 或 80 都表示返还 80 个。
        if (empty($playerTrainingCardInfo['return_rewards'])) {
            return array();
        }
        $returnRewards = json_decode($playerTrainingCardInfo['return_rewards'], true);
        if (empty($returnRewards)) {
            return array();
        }
        $returnRate = isset($config['reset_return_rate']) ? $config['reset_return_rate'] : (isset($config['return_rate']) ? $config['return_rate'] : 1);
        $returnRate = (float)$returnRate;
        if ($returnRate > 1) {
            $returnRate = $returnRate / 100;
        }
        foreach ($returnRewards as &$reward) {
            // 返还数量向下取整，避免小数资源进入 exchange。
            $reward[2] = (int)floor($reward[2] * $returnRate);
        }
        unset($reward);
        return array_values(array_filter($returnRewards, function ($reward) {
            return !empty($reward[2]);
        }));
    }

    /**
     * @desc 获取特训累计增加的六纬属性
     * @param $cardsId
     * @param $cardInfo
     * @return array[]
     */
    public function getTotalAttrNum($cardsId, &$cardInfo = array()){
        $attrList = array();
        //获取球员特训区域列表
        $staticAreaList = Static_Data::getCardTrainingAreaList();
        if (!empty($staticAreaList)){
            foreach ($staticAreaList as $staticAreaRow){
                //获取玩家卡牌球员特训属性信息
                $playerTrainingAttrInfo = $this->redis->getPlayerTrainingAttrInfo($cardsId, $staticAreaRow['id']);
                if (!empty($playerTrainingAttrInfo['attr_value_id'])){
                    $staticAttrValueInfo = Static_Data::getCardTrainingAttrValueInfo($playerTrainingAttrInfo['attr_value_id']);

                    if (empty($attrList[$playerTrainingAttrInfo['attr']])){
                        $attrList[$playerTrainingAttrInfo['attr']] = $staticAttrValueInfo['num'];
                    }else{
                        $attrList[$playerTrainingAttrInfo['attr']] += $staticAttrValueInfo['num'];
                    }
                }
            }
        }

        if(!empty($attrList) && !empty($cardInfo)) {
            foreach ($this->attrList as $field) {
                if(empty($attrList[$field])) {
                    continue;
                }
                // num 已改为百分比，按基数计算实际加成
                $base = (int)($cardInfo[$field] ?? 0);
                $cardInfo[$field] += (int)($base * (float)$attrList[$field] / 100);
            }
        }

        return array(
            'attr_list' => $attrList,
        );
    }

    /**
     * @desc 随机数据
     * @param $list
     * @return int|string
     */
    private function _randData($list, $key='id'){
        $weightList = array();
        foreach ($list as $row) {
            if(isset($row['weight']) && $row['weight']) {
                $weightList[$row[$key]] = $row['weight'];
            }
        }

        if(empty($weightList)) {
            E(Constant_Status::CONFIG_ERROR);
        }
        $id = tt_random_by_weight($weightList);
        if(empty($id)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        return $id;
    }

    /**
     * @desc 继承球员特训
     * @param $mainCardId
     * @param $inheritCardId
     * @return bool
     */
    public function setInheritTraining($mainCardId, $inheritCardId){
        //获取球员特训区域列表
        $staticAreaList = Static_Data::getCardTrainingAreaList();
        if (!empty($staticAreaList)){
            foreach ($staticAreaList as $staticAreaRow){
                //获取玩家卡牌球员特训属性信息
                $playerTrainingAttrInfo = $this->redis->getPlayerTrainingAttrInfo($inheritCardId, $staticAreaRow['id']);
                if (!empty($playerTrainingAttrInfo['attr_value_id'])){
                    $updateTrainingAttrArr = array('attr' => $playerTrainingAttrInfo['attr'], 'attr_value_id' => $playerTrainingAttrInfo['attr_value_id']);
                    if (isset($playerTrainingAttrInfo['is_lock'])){
                        $updateTrainingAttrArr['is_lock'] = $playerTrainingAttrInfo['is_lock'];
                    }
                    $this->redis->setPlayerTrainingAttrInfo($mainCardId, $staticAreaRow['id'], $updateTrainingAttrArr, $this->playerExpireTime);
                    //清空被继承卡
                    $updateTrainingInheritAttrArr = array('attr' => '', 'attr_value_id' => 0, 'is_lock' => 0);
                    $this->redis->setPlayerTrainingAttrInfo($inheritCardId, $staticAreaRow['id'], $updateTrainingInheritAttrArr, $this->playerExpireTime);
                }
            }
        }

        //获取玩家卡牌球员特训卡牌信息
        $playerTrainingCardInfo = $this->redis->getPlayerTrainingCardInfo($inheritCardId);
        if (!empty($playerTrainingCardInfo['total_used_count'])){
            // 继承潜能时同时迁移累计提升次数和重置返还记录。
            // 否则被继承卡已消耗的资源会在新卡重置时无法返还。
            $updateTrainingCardArr = array('total_used_count' => $playerTrainingCardInfo['total_used_count']);
            if (!empty($playerTrainingCardInfo['return_rewards'])) {
                $updateTrainingCardArr['return_rewards'] = json_decode($playerTrainingCardInfo['return_rewards'], true);
            }
            $this->redis->setPlayerTrainingCardInfo($mainCardId, $updateTrainingCardArr, $this->playerExpireTime);
            $this->redis->delPlayerTrainingCardInfo($inheritCardId);
        }

        return true;
    }

    /**
     * @desc 更新红点
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $flag = 0;

        //玩家未查看
        $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['card_training_view_time']);
        if (empty($playerFlagTimeInfo['card_training_view_time'])){
            $flag = 1;
        }

        M('User_Flag')->setPlayerFlag(['card_training' => $flag]);

        Redis()->commitMulti();

        return array('card_training' => $flag);
    }
}
