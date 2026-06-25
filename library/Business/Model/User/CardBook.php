<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:CardBook.php
 * 摘    要: 卡册逻辑层 (2.1.6 重构版)
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2026/06/12
 *
 * 变更记录：
 *   2.1.6 新增：三页签分类（现役/传奇/系列）、加成评分系统、钻石返还、系列宝箱
 *   2.1.6 废弃：全局等级奖励 card_book_level、收集点 card_book_point
 */

class Model_User_CardBook extends Model_User_Base {

    /** @var Model_Redis_CardBook $redis */
    private $redis;

    const REWARD_STATUS_NOT_LIMIT  = 0; //不可领取
    const REWARD_STATUS_ALLOW_GAIN = 1; //可领取
    const REWARD_STATUS_HAS_GAIN   = 2; //已领取

    // 2.1.6 卡册类型常量（对应 card_book.type 字段）
    const TYPE_ACTIVE  = 1; // 现役
    const TYPE_LEGEND  = 2; // 传奇
    const TYPE_SERIES  = 3; // 系列

    // 2.1.6 加成类型（与配置表 bufftype 对齐）
    const BUFFTYPE_TEN_DIM = 1; // 十维属性

    // 2.1.6 传奇钻石返还配置
    const DIAMOND_RETURN_RATE = 0.1; // 10连价值的10%

    // 2.1.6 传奇钻石返还价值（品质 → 10连价值）— 已移至 card_book_config 配置表
    // 保留以下常量作为默认降级值（配置读取失败时使用）
    const DIAMOND_VALUE_QUALITY_5 = 188;
    const DIAMOND_VALUE_QUALITY_4 = 88;
    const DIAMOND_VALUE_DEFAULT   = 28;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('CardBook');
    }

    // ==================== 2.1.6：分类查询 ====================

    /**
     * @desc 获取卡册列表（按分类）
     * @param int $category 1=现役 2=传奇 3=系列 0=全部
     * @return array
     * @throws Exception
     */
    public function getCardBookList($category = 0) {
        $list = array();

        if (empty($category)) {
            $staticCardBookList = Static_Data::getCardBookList();
        } else {
            $staticCardBookList = Static_Data::getCardBookListByType($category);
        }

        if (!empty($staticCardBookList)) {
            foreach ($staticCardBookList as $row) {
                $staticCardBookInfo = Static_Data::getCardBookInfo($row['id']);

                $playerCardBookMemberDetailInfo = $this->redis->getPlayerCardBookMemberDetailInfo($this->uid, $row['id']);
                $playerCardBookMemberDetailInfo['num'] = !empty($playerCardBookMemberDetailInfo['num']) ? $playerCardBookMemberDetailInfo['num'] : 0;

                $staticCardBookMemberList = Static_Data::getCardBookMemberList($row['id']);

                $item = array(
                    'card_book_id' => $staticCardBookInfo['id'],
                    'title'        => $staticCardBookInfo['title'],
                    'image'        => $staticCardBookInfo['image'],
                    'has_num'      => $playerCardBookMemberDetailInfo['num'],
                    'total_num'    => count($staticCardBookMemberList),
                    'image_arg'    => !empty($staticCardBookInfo['image_arg']) ? json_decode($staticCardBookInfo['image_arg'], true) : [],
                    'quality_list' => !empty($staticCardBookInfo['qualitys']) ? json_decode($staticCardBookInfo['qualitys'], true) : [],
                    'category'     => !empty($staticCardBookInfo['type']) ? (int)$staticCardBookInfo['type'] : self::TYPE_SERIES,
                );

                // 2.1.6 系列卡册需要判定宝箱阶段
                if ($item['category'] == self::TYPE_SERIES) {
                    $item['phase'] = $this->_getSeriesPhase($row['id'], $playerCardBookMemberDetailInfo['num'], count($staticCardBookMemberList));
                }

                $list[] = $item;
            }
        }

        // 2.1.6 返回加成信息（替代旧的等级信息）
        $buffInfo = $this->getCardBookBuffInfo();

        return array('list' => $list, 'buff_info' => $buffInfo);
    }

    /**
     * @desc 获取画廊模式球员列表（现役/传奇平铺展示）
     * @param int $category 1=现役 2=传奇
     * @param int $targetCardBookId 目标卡册 ID（用于目标任务进度，0 则取第一个）
     * @return array
     * @throws Exception
     */
    public function getCardBookGalleryList($category, $targetCardBookId = 0) {
        $list = array();

        $staticCardBookList = Static_Data::getCardBookListByType($category);
        if (empty($staticCardBookList)) {
            return array('list' => $list, 'buff_info' => $this->getCardBookBuffInfo(), 'target_info' => array());
        }

        foreach ($staticCardBookList as $row) {
            $staticCardBookMemberList = Static_Data::getCardBookMemberList($row['id']);
            if (empty($staticCardBookMemberList)) {
                continue;
            }

            foreach ($staticCardBookMemberList as $member) {
                $staticCardInfo = Static_Data::getCardInfo($member['card_id']);
                if (empty($staticCardInfo)) {
                    continue;
                }

                $playerCardBookMemberInfo = $this->redis->getPlayerCardBookMemberInfo($this->uid, $row['id'], $member['card_id']);

                $info = array(
                    'card_book_id'   => $row['id'],
                    'card_id'        => $member['card_id'],
                    'card_name'      => $staticCardInfo['name'] ?? '',
                    'quality'        => $staticCardInfo['quality'] ?? 0,
                    'position'       => $staticCardInfo['position'] ?? 0,
                    'ability'        => $staticCardInfo['ability'] ?? 0,
                    'is_collected'   => !empty($playerCardBookMemberInfo) ? 1 : 0,
                    'first_get_time' => 0,
                    'reward_status'  => self::REWARD_STATUS_NOT_LIMIT,
                );

                if (!empty($playerCardBookMemberInfo)) {
                    $info['reward_status'] = self::REWARD_STATUS_ALLOW_GAIN;
                    if (!empty($playerCardBookMemberInfo['gain_reward_time'])) {
                        $info['reward_status'] = self::REWARD_STATUS_HAS_GAIN;
                    }

                    // 第一次获得时间
                    $playerCardGroupInfo = Redis('CardGroup')->getPlayerCardGroupInfo($this->uid, $member['card_id']);
                    if (!empty($playerCardGroupInfo['create_time'])) {
                        $info['first_get_time'] = $playerCardGroupInfo['create_time'];
                    } elseif (!empty($playerCardBookMemberInfo['create_time'])) {
                        $info['first_get_time'] = $playerCardBookMemberInfo['create_time'];
                    }
                }

                $list[] = $info;
            }
        }

        // 按 collection 状态排序：已收集在前
        usort($list, function($a, $b) {
            if ($a['is_collected'] != $b['is_collected']) {
                return $b['is_collected'] - $a['is_collected'];
            }
            return $b['quality'] - $a['quality'];
        });

        $buffInfo = $this->getCardBookBuffInfo();

        // 补充目标任务进度（画廊页仍有目标任务入口，前端需要 target_info 展示进度）
        $targetInfo = array();
        if (!empty($staticCardBookList)) {
            // 使用前端指定的卡册 ID（若有效且在画廊分类中），否则取第一个
            $targetBookId = 0;
            if (!empty($targetCardBookId)) {
                foreach ($staticCardBookList as $row) {
                    if ($row['id'] == $targetCardBookId) {
                        $targetBookId = $targetCardBookId;
                        break;
                    }
                }
            }
            if (empty($targetBookId)) {
                $firstCardBook = reset($staticCardBookList);
                $targetBookId = $firstCardBook['id'];
            }
            $playerDetail = $this->redis->getPlayerCardBookMemberDetailInfo($this->uid, $targetBookId);
            $targetInfo = $this->getCardBookTaskList($targetBookId, 1);
            if (!empty($targetInfo)) {
                $targetInfo['has_num'] = !empty($playerDetail['num']) ? $playerDetail['num'] : 0;
                $targetInfo['card_book_id'] = $targetBookId;
                unset($targetInfo['id'], $targetInfo['reward_list']);
            }
        }

        return array('list' => $list, 'buff_info' => $buffInfo, 'target_info' => $targetInfo);
    }

    /**
     * @desc 判断系列卡册当前阶段
     * @param int $cardBookId
     * @param int $hasNum 已收集数
     * @param int $totalNum 总数
     * @return array ['phase' => 1|2, 'phase1_total' => N]
     */
    private function _getSeriesPhase($cardBookId, $hasNum, $totalNum) {
        // 从静态配置读取阶段分界比例，默认 0.5
        $ratio = 0.5;
        $staticCardBookInfo = Static_Data::getCardBookInfo($cardBookId);
        if (!empty($staticCardBookInfo['series_phase_ratio'])) {
            $ratio = (float)$staticCardBookInfo['series_phase_ratio'];
        }
        $phase1Total = (int)ceil($totalNum * $ratio); // 第一段约 xx%（按配置）
        $phase = ($hasNum < $phase1Total) ? 1 : 2;
        return array(
            'phase'          => $phase,
            'phase1_total'   => $phase1Total,
            'phase1_current' => min($hasNum, $phase1Total),
            'phase2_count'   => $phase == 2 ? ($hasNum - $phase1Total) : 0,
        );
    }

    // ==================== 2.1.6：加成 & 评分系统 ====================

    /**
     * @desc 获取图鉴加成信息
     *       total_score = 已完成任务中最后一个 buffid>0 的任务的 score
     *       buffs[]    = 该 buffid 对应的十维加成（从 buff 表读取）
     *       如果最后一个完成的任务 buffid=0，取上一个有 buffid>0 的
     * @return array
     * @throws Exception
     */
    public function getCardBookBuffInfo() {
        $ret = array(
            'total_score'  => 0,
            'score_detail' => array(),
            'buffs'        => array(),
        );

        // 从已触发的 buff 中取最大 buffid（即最后一个完成的带 buff 的任务）
        $buffData = $this->redis->getPlayerCardBookBuff($this->uid);
        if (empty($buffData)) {
            return $ret;
        }

        // 找出最大 buffid
        $maxBuffId = 0;
        foreach ($buffData as $key => $val) {
            if ((int)$val <= 0) {
                continue;
            }
            $parts = explode('_', $key);
            if (count($parts) == 2) {
                $buffId = (int)$parts[1];
                if ($buffId > $maxBuffId) {
                    $maxBuffId = $buffId;
                }
            }
        }

        if ($maxBuffId <= 0) {
            return $ret;
        }

        // 读取 buff 表获取十维属性
        // total_score = buff 表 title 中的 X 值（如 "十维+5%" → 5），即 three_points 字段
        $buffStaticInfo = Static_Data::getBuffInfo($maxBuffId);
        if (!empty($buffStaticInfo)) {
            $ret['total_score'] = !empty($buffStaticInfo['three_points']) ? (int)$buffStaticInfo['three_points'] : 0;
            $tenDimFields = array('three_points', 'two_points', 'assists', 'rebounds', 'steals', 'blocks', 'two_points_accuracy', 'three_points_accuracy', 'cp_defense', 'pass');
            foreach ($tenDimFields as $field) {
                if (!empty($buffStaticInfo[$field]) && (int)$buffStaticInfo[$field] > 0) {
                    $ret['buffs'][] = array(
                        'bufftype' => self::BUFFTYPE_TEN_DIM,
                        'buffid'   => $maxBuffId,
                        'value'    => (int)$buffStaticInfo[$field],
                        'name'     => $field,
                    );
                }
            }
        }

        // 有评分时才返回评分详情
        if ($ret['total_score'] > 0) {
            $ret['score_detail'][] = array(
                'type' => 'player_card_book',
                'name' => '球员图鉴评分',
                'score' => $ret['total_score'],
            );
        }

        return $ret;
    }

    // ==================== 2.1.6：传奇钻石返还 ====================

    /**
     * @desc 获取钻石返还信息
     * @return array
     * @throws Exception
     */
    public function getDiamondReturnInfo() {
        $diamondData = $this->redis->getPlayerCardBookDiamond($this->uid);

        return array(
            'total_diamond'    => !empty($diamondData['total']) ? (int)$diamondData['total'] : 0,
            'gained_diamond'   => !empty($diamondData['gained']) ? (int)$diamondData['gained'] : 0,
            'can_gain'         => max(0, ((int)($diamondData['total'] ?? 0)) - ((int)($diamondData['gained'] ?? 0))),
        );
    }

    /**
     * @desc 领取钻石返还
     * @return array
     * @throws Exception
     */
    public function gainDiamondReturn() {
        $this->addLock();

        $diamondData = $this->redis->getPlayerCardBookDiamond($this->uid);
        $total   = !empty($diamondData['total']) ? (int)$diamondData['total'] : 0;
        $gained  = !empty($diamondData['gained']) ? (int)$diamondData['gained'] : 0;
        $canGain = $total - $gained;

        if ($canGain <= 0) {
            E(Constant_Status::ACTIVITY_REWARD_NOT_FINISH);
        }

        // 发放钻石
        $exchange = array();
        $exchange['diamond'] = $canGain;
        $exchangeRes = M('User_Player')->exchange($exchange);

        // 更新已领取
        $this->redis->setPlayerCardBookDiamond($this->uid, array('gained' => $canGain), $this->playerExpireTime);

        M('User_Flag')->triggerFlag($this->uid, 'cardBook');

        return array('exchange' => $exchangeRes);
    }

    // ==================== 2.1.6：系列宝箱 ====================

    /**
     * @desc 获取宝箱信息（掉落概率等）
     * @param int $cardBookId
     * @return array
     * @throws Exception
     */
    public function getChestInfo($cardBookId) {
        // 读取静态宝箱配置，由策划在 card_book_task 中标记 chest_id
        $staticTaskList = Static_Data::getCardBookTaskList($cardBookId);
        $chestInfo = array();
        foreach ($staticTaskList as $taskRow) {
            $taskInfo = Static_Data::getCardBookTaskInfo($taskRow['id']);
            if (!empty($taskInfo['is_chest']) && $taskInfo['is_chest'] == 1) {
                $rewardDetailInfo = Static_Data::getRewardDetailInfo($taskInfo['reward_detail_id']);
                if (!empty($rewardDetailInfo)) {
                    $awards = $rewardDetailInfo['awards'];
                    $rewardList = tt_get_view_rewards($awards);

                    // 2.1.6 概率展示：计算总权重及每项概率
                    $probabilityList = array();
                    if (!empty($awards)) {
                        $weights = array();
                        $totalWeight = 0;
                        foreach ($awards as $idx => $award) {
                            $weight = isset($award[3]) ? (int)$award[3] : 1;
                            $weight = max(1, $weight);
                            $weights[$idx] = $weight;
                            $totalWeight += $weight;
                        }
                        foreach ($awards as $idx => $award) {
                            $probabilityList[] = array(
                                'award_type'    => (int)$award[0],
                                'award_type_id' => (int)$award[1],
                                'award_num'     => (int)$award[2],
                                'weight'        => $weights[$idx],
                                'probability'   => $totalWeight > 0 ? round($weights[$idx] / $totalWeight * 100, 1) : 0,
                            );
                        }
                    }

                    $chestInfo = array(
                        'chest_id'          => $taskInfo['id'],
                        'reward_list'       => $rewardList,
                        'probability_list'  => $probabilityList,
                        'description'       => $taskInfo['num'] ?? 0,
                    );
                }
                break;
            }
        }

        // 玩家当前宝箱计数
        $chestData = $this->redis->getPlayerCardBookChest($this->uid, $cardBookId);

        return array(
            'chest_info' => $chestInfo,
            'count'      => !empty($chestData['count']) ? (int)$chestData['count'] : 0,
        );
    }

    /**
     * @desc 领取系列宝箱奖励
     * @param int $cardBookId
     * @return array
     * @throws Exception
     */
    public function gainChestReward($cardBookId) {
        $this->addLock();

        // 检查是否有可领取的宝箱
        $chestData = $this->redis->getPlayerCardBookChest($this->uid, $cardBookId);
        if (empty($chestData['count'])) {
            E(Constant_Status::ACTIVITY_REWARD_NOT_FINISH);
        }

        // 读取宝箱中的奖励配置
        $staticTaskList = Static_Data::getCardBookTaskList($cardBookId);
        $chestTaskId = 0;
        foreach ($staticTaskList as $taskRow) {
            $taskInfo = Static_Data::getCardBookTaskInfo($taskRow['id']);
            if (!empty($taskInfo['is_chest']) && $taskInfo['is_chest'] == 1) {
                $chestTaskId = $taskInfo['id'];
                break;
            }
        }

        if (empty($chestTaskId)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $chestTaskInfo = Static_Data::getCardBookTaskInfo($chestTaskId);
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($chestTaskInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)) {
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        // 随机抽取宝箱奖励 — 按权重随机
        $awards = $rewardDetailInfo['awards'];
        $exchange = array();
        if (!empty($awards)) {
            // 格式：[[type, id, num, weight?], ...] 或 [[type, id, num, [weight]]]
            $weights = array();
            foreach ($awards as $idx => $award) {
                $weight = isset($award[3]) ? (int)$award[3] : 1;
                $weights[$idx] = max(1, $weight);
            }
            $selected = tt_random_by_weight($weights);
            if (isset($awards[$selected])) {
                tt_reward_to_exchange([$awards[$selected]], $exchange);
            }
        }
        $exchangeRes = M('User_Player')->exchange($exchange);

        // 宝箱计数-1并记录领取时间
        $this->redis->setPlayerCardBookChest($this->uid, $cardBookId, array('count' => -1, 'last_gain_time' => tt_time()), $this->playerExpireTime);

        M('User_Flag')->triggerFlag($this->uid, 'cardBook');

        return array('exchange' => $exchangeRes);
    }

    // ==================== 原有方法（按 2.1.6 调整） ====================

    /**
     * @desc 获取卡册球员列表（原有方法升级：增加评分展示）
     */
    public function getCardBookMemberList($cardBookId, $isReturnFlag = 0) {
        $list = array();

        $playerCardBookMemberDetailInfo = $this->redis->getPlayerCardBookMemberDetailInfo($this->uid, $cardBookId);
        $playerCardBookMemberDetailInfo['num'] = !empty($playerCardBookMemberDetailInfo['num']) ? $playerCardBookMemberDetailInfo['num'] : 0;

        $staticCardBookMemberList = Static_Data::getCardBookMemberList($cardBookId);
        if (!empty($staticCardBookMemberList)) {
            foreach ($staticCardBookMemberList as $row) {

                $info = array(
                    'card_book_id' => $cardBookId,
                    'card_id' => (int)$row['card_id'],
                    'reward_list' => array(),
                    'status' => self::REWARD_STATUS_NOT_LIMIT,
                    'first_get_time' => 0,
                );

                $playerCardBookMemberInfo = $this->redis->getPlayerCardBookMemberInfo($this->uid, $cardBookId, $row['card_id']);
                if (!empty($playerCardBookMemberInfo)) {
                    $info['status'] = self::REWARD_STATUS_ALLOW_GAIN;
                    if (!empty($playerCardBookMemberInfo['gain_reward_time'])) {
                        $info['status'] = self::REWARD_STATUS_HAS_GAIN;
                    }

                    $playerCardGroupInfo = Redis('CardGroup')->getPlayerCardGroupInfo($this->uid, $row['card_id']);
                    if (!empty($playerCardGroupInfo['create_time'])) {
                        $info['first_get_time'] = $playerCardGroupInfo['create_time'];
                    } else {
                        if (!empty($playerCardBookMemberInfo['create_time'])) {
                            $info['first_get_time'] = $playerCardBookMemberInfo['create_time'];
                        }
                    }
                }

                if (!empty($row['reward_detail_id'])) {
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($row['reward_detail_id']);
                    if (!empty($rewardDetailInfo)) {
                        $info['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }

                if (!empty($isReturnFlag)) {
                    if ($info['status'] == self::REWARD_STATUS_ALLOW_GAIN) {
                        return 1;
                    }
                }

                $list[] = $info;
            }
        }

        if (!empty($isReturnFlag)) {
            return 0;
        }

        $targetInfo = $this->getCardBookTaskList($cardBookId, 1);
        if (!empty($targetInfo)) {
            $targetInfo['has_num'] = $playerCardBookMemberDetailInfo['num'];
            unset($targetInfo['id'], $targetInfo['reward_list']);
        }

        return array('list' => $list, 'target_info' => $targetInfo);
    }

    /**
     * @desc 领取卡册球员奖励（不变）
     */
    public function gainCardBookMemberReward($cardBookId, $cardId) {
        $this->addLock();

        $staticCardBookMemberInfo = Static_Data::getCardBookMemberInfo($cardBookId, $cardId);
        if (empty($staticCardBookMemberInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticCardBookMemberInfo['reward_detail_id'])) {
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticCardBookMemberInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)) {
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $playerCardBookMemberInfo = $this->redis->getPlayerCardBookMemberInfo($this->uid, $staticCardBookMemberInfo['card_book_id'], $staticCardBookMemberInfo['card_id']);

        if (empty($playerCardBookMemberInfo)) {
            E(Constant_Status::CARD_BOOK_MEMBER_NOT_ENOUGH);
        }

        if (!empty($playerCardBookMemberInfo['gain_reward_time'])) {
            E(Constant_Status::CARD_BOOK_MEMBER_REWARD_HAS_GIAN);
        }

        $this->redis->setPlayerCardBookMemberInfo($this->uid, $staticCardBookMemberInfo['card_book_id'], $staticCardBookMemberInfo['card_id'], array('gain_reward_time' => tt_time()), $this->playerExpireTime);

        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array('exchange' => $exchangeRes);

        M('User_Flag')->triggerFlag($this->uid, 'cardBook');

        return $result;
    }

    /**
     * @desc 一键领取卡册球员奖励（不变）
     */
    public function oneKeyMemberReward($cardBookId) {
        $this->addLock();

        $exchange = array();

        $staticCardBookMemberList = Static_Data::getCardBookMemberList($cardBookId);
        if (!empty($staticCardBookMemberList)) {
            foreach ($staticCardBookMemberList as $row) {
                $staticCardBookMemberInfo = Static_Data::getCardBookMemberInfo($cardBookId, $row['card_id']);

                if (!empty($staticCardBookMemberInfo['reward_detail_id'])) {
                    $playerCardBookMemberInfo = $this->redis->getPlayerCardBookMemberInfo($this->uid, $cardBookId, $staticCardBookMemberInfo['card_id']);
                    if (empty($playerCardBookMemberInfo) || !empty($playerCardBookMemberInfo['gain_reward_time'])) {
                        continue;
                    }

                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticCardBookMemberInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)) {
                        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                    }

                    $this->redis->setPlayerCardBookMemberInfo($this->uid, $staticCardBookMemberInfo['card_book_id'], $staticCardBookMemberInfo['card_id'], array('gain_reward_time' => tt_time()), $this->playerExpireTime);
                }
            }
        }

        $exchangeRes = M('User_Player')->exchange($exchange);

        M('User_Flag')->triggerFlag($this->uid, 'cardBook');

        $result = array('exchange' => $exchangeRes);

        return $result;
    }

    // ==================== 2.1.6 废弃：等级奖励相关 ====================

    /**
     * @desc 获取等级奖励列表（已废弃，返回空）
     * @deprecated 2.1.6 移除等级系统
     */
    public function getLevelRewardList($isReturnFlag = 0) {
        if (!empty($isReturnFlag)) {
            return 0;
        }
        return array('list' => array());
    }

    /**
     * @desc 领取等级奖励（已废弃）
     * @deprecated 2.1.6
     */
    public function gainLevelReward($level) {
        E(Constant_Status::ACTIVITY_REWARD_NOT_BEGIN);
    }

    /**
     * @desc 一键领取等级奖励（已废弃）
     * @deprecated 2.1.6
     */
    public function oneKeyLevelReward() {
        E(Constant_Status::ACTIVITY_REWARD_NOT_BEGIN);
    }

    /**
     * @desc 获取等级信息（已废弃）
     * @deprecated 2.1.6
     */
    private function _getLevelInfo() {
        return array('level' => 0, 'point' => 0, 'next_level_point' => 0, 'curr_level_point' => 0, 'is_last_level' => 1);
    }

    /**
     * @desc 根据收集点获取等级（已废弃）
     * @deprecated 2.1.6
     */
    public function getLevel($point) {
        return 0;
    }

    // ==================== 2.1.6 升级：任务系统 ====================

    /**
     * @desc 获取任务列表（2.1.6 升级：增加评分/加成预览）
     */
    public function getCardBookTaskList($cardBookId, $isReturnFlag = 0) {
        // 2.1.6 传奇卡册不配置任务，防御性拦截
        $staticCardBookInfo = Static_Data::getCardBookInfo($cardBookId);
        if (!empty($staticCardBookInfo['type']) && (int)$staticCardBookInfo['type'] == self::TYPE_LEGEND) {
            return $isReturnFlag ? 0 : array('list' => array());
        }

        $playerCardBookMemberDetailInfo = $this->redis->getPlayerCardBookMemberDetailInfo($this->uid, $cardBookId);
        $playerCardBookMemberDetailInfo['num'] = !empty($playerCardBookMemberDetailInfo['num']) ? $playerCardBookMemberDetailInfo['num'] : 0;

        $staticTaskList = Static_Data::getCardBookTaskList($cardBookId);

        $returnTaskInfo = array();
        $list = array();

        if (!empty($staticTaskList)) {
            foreach ($staticTaskList as $staticTaskRow) {
                $staticTaskInfo = Static_Data::getCardBookTaskInfo($staticTaskRow['id']);

                $info = array(
                    'id'             => $staticTaskRow['id'],
                    'condition_num'  => $staticTaskInfo['num'],
                    'reward_list'    => array(),
                    'status'         => self::REWARD_STATUS_NOT_LIMIT,
                    // 2.1.6 新增字段（需确认配置表 card_book_task 已加这些字段，否则默认 0 不生效）
                    'score'          => !empty($staticTaskInfo['score']) ? (int)$staticTaskInfo['score'] : 0,
                    'bufftype'       => !empty($staticTaskInfo['bufftype']) ? (int)$staticTaskInfo['bufftype'] : 0,
                    'buffid'         => !empty($staticTaskInfo['buffid']) ? (int)$staticTaskInfo['buffid'] : 0,
                    'is_chest'       => !empty($staticTaskInfo['is_chest']) ? (int)$staticTaskInfo['is_chest'] : 0,
                );

                if (!empty($staticTaskInfo['reward_detail_id'])) {
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)) {
                        $info['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }

                if ($playerCardBookMemberDetailInfo['num'] >= $staticTaskInfo['num']) {
                    $info['status'] = self::REWARD_STATUS_ALLOW_GAIN;

                    $playerCardBookTaskInfo = $this->redis->getPlayerCardBookTaskInfo($this->uid, $staticTaskRow['id']);
                    if (!empty($playerCardBookTaskInfo['gain_reward_time'])) {
                        $info['status'] = self::REWARD_STATUS_HAS_GAIN;
                    }
                }

                if (!empty($isReturnFlag)) {
                    if ($isReturnFlag == 1) {
                        if (in_array($info['status'], [self::REWARD_STATUS_NOT_LIMIT, self::REWARD_STATUS_ALLOW_GAIN])) {
                            return $info;
                        }
                        $returnTaskInfo = $info;
                    } else {
                        if ($info['status'] == self::REWARD_STATUS_ALLOW_GAIN) {
                            return 1;
                        }
                    }
                }

                $list[] = $info;
            }
        }

        if (!empty($isReturnFlag)) {
            if ($isReturnFlag == 1) {
                return $returnTaskInfo;
            }
            return 0;
        }

        return array('list' => $list);
    }

    /**
     * @desc 领取卡册任务奖励（2.1.6 升级：完成后累加 buff/评分）
     */
    public function gainCardBookTaskReward($taskId) {
        $this->addLock();

        $staticTaskInfo = Static_Data::getCardBookTaskInfo($taskId);
        if (empty($staticTaskInfo)) {
            E(Constant_Status::CONFIG_ERROR);
        }

        // 2.1.6 传奇卡册不配任务（钻石返还自动发放），防御性拦截
        $staticCardBookInfo = Static_Data::getCardBookInfo($staticTaskInfo['card_book_id']);
        if (!empty($staticCardBookInfo['type']) && (int)$staticCardBookInfo['type'] == self::TYPE_LEGEND) {
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticTaskInfo['reward_detail_id'])) {
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)) {
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $playerCardBookTaskInfo = $this->redis->getPlayerCardBookTaskInfo($this->uid, $taskId);
        if (!empty($playerCardBookTaskInfo['gain_reward_time'])) {
            E(Constant_Status::CARD_BOOK_TASK_REWARD_HAS_GIAN);
        }

        $playerCardBookMemberDetailInfo = $this->redis->getPlayerCardBookMemberDetailInfo($this->uid, $staticTaskInfo['card_book_id']);
        $playerCardBookMemberDetailInfo['num'] = !empty($playerCardBookMemberDetailInfo['num']) ? $playerCardBookMemberDetailInfo['num'] : 0;

        if ($playerCardBookMemberDetailInfo['num'] < $staticTaskInfo['num']) {
            E(Constant_Status::CARD_BOOK_TASK_REWARD_NOT_ENOUGH);
        }

        // --1. 设置领奖记录
        $this->redis->setPlayerCardBookTaskInfo($this->uid, $taskId, array('gain_reward_time' => tt_time()), $this->playerExpireTime);

        // --2. 2.1.6：如果有评分，累加到缓存评分计数
        if (!empty($staticTaskInfo['score'])) {
            $this->redis->incrPlayerCardBookScore($this->uid, (int)$staticTaskInfo['score'], $this->playerExpireTime);
        }

        // --3. 2.1.6：如果有 buff 加成，累加到玩家身上
        if (!empty($staticTaskInfo['bufftype']) && !empty($staticTaskInfo['buffid'])) {
            $buffKey = $staticTaskInfo['bufftype'] . '_' . $staticTaskInfo['buffid'];
            $this->redis->incrPlayerCardBookBuff($this->uid, $buffKey, 1, $this->playerExpireTime);
        }

        // --3. 2.1.6：如果是系列卡册第二阶段的宝箱任务，不发放道具奖励，而是增加宝箱计数
        if (!empty($staticTaskInfo['is_chest']) && $staticTaskInfo['is_chest'] == 1) {
            $this->redis->setPlayerCardBookChest($this->uid, $staticTaskInfo['card_book_id'], array('count' => 1), $this->playerExpireTime);
            $exchangeRes = array(); // 宝箱不直接给道具
        } else {
            // 正常发放道具奖励
            $exchange = array();
            tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            $exchangeRes = M('User_Player')->exchange($exchange);
        }

        $result = array('exchange' => $exchangeRes);

        M('User_Flag')->triggerFlag($this->uid, 'cardBook');

        return $result;
    }

    /**
     * @desc 一键领取卡册任务奖励（2.1.6 升级）
     */
    public function oneKeyTaskReward($cardBookId) {
        $this->addLock();

        // 2.1.6 传奇卡册不配任务，防御性拦截
        $staticCardBookInfo = Static_Data::getCardBookInfo($cardBookId);
        if (!empty($staticCardBookInfo['type']) && (int)$staticCardBookInfo['type'] == self::TYPE_LEGEND) {
            E(Constant_Status::CONFIG_ERROR);
        }

        $exchange = array();
        $hasBuff = false;

        $playerCardBookMemberDetailInfo = $this->redis->getPlayerCardBookMemberDetailInfo($this->uid, $cardBookId);
        $playerCardBookMemberDetailInfo['num'] = !empty($playerCardBookMemberDetailInfo['num']) ? $playerCardBookMemberDetailInfo['num'] : 0;

        $staticTaskList = Static_Data::getCardBookTaskList($cardBookId);
        if (!empty($staticTaskList)) {
            foreach ($staticTaskList as $staticTaskRow) {
                $staticTaskInfo = Static_Data::getCardBookTaskInfo($staticTaskRow['id']);

                if ($playerCardBookMemberDetailInfo['num'] >= $staticTaskInfo['num']) {
                    $playerCardBookTaskInfo = $this->redis->getPlayerCardBookTaskInfo($this->uid, $staticTaskRow['id']);
                    if (empty($playerCardBookTaskInfo['gain_reward_time'])) {
                        if (!empty($staticTaskInfo['reward_detail_id'])) {
                            // --1. 先设置领奖记录，防止重入
                            $this->redis->setPlayerCardBookTaskInfo($this->uid, $staticTaskRow['id'], array('gain_reward_time' => tt_time()), $this->playerExpireTime);

                            // --2. 2.1.6：评分累加
                            if (!empty($staticTaskInfo['score'])) {
                                $this->redis->incrPlayerCardBookScore($this->uid, (int)$staticTaskInfo['score'], $this->playerExpireTime);
                            }

                            // --3. 2.1.6：buff 加成
                            if (!empty($staticTaskInfo['bufftype']) && !empty($staticTaskInfo['buffid'])) {
                                $buffKey = $staticTaskInfo['bufftype'] . '_' . $staticTaskInfo['buffid'];
                                $this->redis->incrPlayerCardBookBuff($this->uid, $buffKey, 1, $this->playerExpireTime);
                                $hasBuff = true;
                            }

                            // --4. 2.1.6：非宝箱任务才直接发道具
                            if (empty($staticTaskInfo['is_chest']) || $staticTaskInfo['is_chest'] != 1) {
                                $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticTaskInfo['reward_detail_id']);
                                if (!empty($rewardDetailInfo)) {
                                    tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
                                }
                            } else {
                                // 宝箱任务增加宝箱计数
                                $this->redis->setPlayerCardBookChest($this->uid, $cardBookId, array('count' => 1), $this->playerExpireTime);
                            }
                        }
                    }
                }
            }
        }

        $exchangeRes = M('User_Player')->exchange($exchange);

        $result = array('exchange' => $exchangeRes);

        M('User_Flag')->triggerFlag($this->uid, 'cardBook');

        return $result;
    }

    // ==================== 队列 & 红点 ====================

    /**
     * @desc 添加卡牌进入卡册触发
     */
    public function triggerAddCardBook($playerId, $staticCardId, $isLogin = 0) {
        $data = array(
            'player_id' => $playerId,
            'card_id'   => $staticCardId,
            'is_login'  => $isLogin,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'addCardBook', $data);
    }

    /**
     * @desc 添加卡牌进入卡册（2.1.6 调整：移除等级/收集点，增加传奇钻石/任务检查）
     */
    public function queueAddCardBook($playerId, $cardId, $isLogin = 0) {
        if (empty($playerId) || empty($cardId)) {
            return false;
        }

        $staticCardInfo = Static_Data::getCardInfo($cardId);
        if (empty($staticCardInfo)) {
            return false;
        }

        $staticCardBookListByCardId = Static_Data::getCardBookListByCardId($cardId);
        if (!empty($staticCardBookListByCardId)) {
            foreach ($staticCardBookListByCardId as $cardBookId) {
                $playerCardBookMemberInfo = $this->redis->getPlayerCardBookMemberInfo($playerId, $cardBookId, $staticCardInfo['id']);
                if (empty($playerCardBookMemberInfo)) {
                    // 记录卡册成员（原有）
                    $this->redis->setPlayerCardBookMemberInfo($playerId, $cardBookId, $staticCardInfo['id'], array('create_time' => tt_time()), $this->playerExpireTime);
                    $this->redis->setPlayerCardBookMemberDetailInfo($playerId, $cardBookId, array('num' => 1), $this->playerExpireTime);
                    $this->redis->addPlayerCardBookCardList($playerId, $cardBookId, $cardId, $this->playerExpireTime);

                    // 2.1.6：获取卡册类型用于后续逻辑
                    $staticCardBookInfo = Static_Data::getCardBookInfo($cardBookId);
                    $type = !empty($staticCardBookInfo['type']) ? (int)$staticCardBookInfo['type'] : self::TYPE_SERIES;

                    // 2.1.6：传奇卡 → 累加钻石返还（仅首次收录触发）
                    if ($type == self::TYPE_LEGEND) {
                        $this->_awardDiamondReturn($playerId, $staticCardInfo);
                    }
                }
            }
        }

        Redis()->commitMulti();
    }

    /**
     * @desc 传奇钻石返还发放
     * @param int $playerId
     * @param array $staticCardInfo
     */
    private function _awardDiamondReturn($playerId, $staticCardInfo) {
        // 从静态配置读取钻石价值映射（quality => 10连价值），默认降级到常量
        $diamondValueMap = array();
        $configValue = Static_Data::getCardBookConfig('diamond_value_map');
        if (!empty($configValue)) {
            $parsed = @json_decode($configValue, true);
            if (is_array($parsed)) {
                $diamondValueMap = $parsed;
            }
        }
        $quality = $staticCardInfo['quality'] ?? 0;
        if (isset($diamondValueMap[(string)$quality])) {
            $diamondValue = (int)$diamondValueMap[(string)$quality];
        } elseif (isset($diamondValueMap['default'])) {
            $diamondValue = (int)$diamondValueMap['default'];
        } else {
            // 降级到硬编码常量
            switch ($quality) {
                case 5: $diamondValue = self::DIAMOND_VALUE_QUALITY_5; break;
                case 4: $diamondValue = self::DIAMOND_VALUE_QUALITY_4; break;
                default: $diamondValue = self::DIAMOND_VALUE_DEFAULT; break;
            }
        }

        // 从配置读取返还率，默认 0.1
        $returnRate = self::DIAMOND_RETURN_RATE;
        $configRate = Static_Data::getCardBookConfig('diamond_return_rate');
        if ($configRate !== '' && $configRate !== null) {
            $rateVal = (float)$configRate;
            if ($rateVal > 0) {
                $returnRate = $rateVal;
            }
        }

        $diamondAward = max(1, (int)($diamondValue * $returnRate));

        $this->redis->setPlayerCardBookDiamond($playerId, array('total' => $diamondAward), $this->playerExpireTime);
    }

    /**
     * @desc 登陆触发补登
     */
    public function triggerLoginCardBook($playerId) {
        $data = array(
            'player_id' => $playerId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'loginCardBook', $data);
    }

    /**
     * @desc 登陆触发（原有逻辑不变）
     */
    public function queueLoginCardBook($playerId) {
        if (empty($playerId)) {
            return false;
        }

        $playerCardGroupList = Redis('CardGroup')->getPlayerCardGroupList($playerId);
        $cardIdArr = array();

        if (!empty($playerCardGroupList)) {
            $nowTime = tt_time();
            $staticCardBookList = Static_Data::getCardBookList();

            if (!empty($staticCardBookList)) {
                foreach ($staticCardBookList as $staticCardBookRow) {
                    $staticCardBookInfo = Static_Data::getCardBookInfo($staticCardBookRow['id']);

                    if (!empty($staticCardBookInfo['activity_id'])) {
                        $isActive = 0;
                        $activityInfo = Static_Data::getActivityInfo($staticCardBookInfo['activity_id']);
                        if (!empty($activityInfo['state']) && $nowTime >= $activityInfo['start_time'] && $nowTime <= $activityInfo['reward_end_time']) {
                            $isActive = 1;
                        }
                    } else {
                        $isActive = 1;
                    }

                    if ($isActive) {
                        $playerCardBookCardList = $this->redis->getPlayerCardBookCardList($playerId, $staticCardBookRow['id']);
                        if (!empty($playerCardBookCardList)) {
                            $res = array_diff($playerCardGroupList, $playerCardBookCardList);
                        } else {
                            $res = $playerCardGroupList;
                        }

                        if (!empty($res)) {
                            foreach ($res as $cardId) {
                                $cardIdArr[$cardId] = $cardId;
                            }
                        }
                    }
                }
            }
        }

        if (!empty($cardIdArr)) {
            foreach ($cardIdArr as $cardId) {
                $this->queueAddCardBook($playerId, $cardId, 1);
            }

            M('User_Flag')->triggerFlag($playerId, 'cardBook');
            Redis()->commitMulti();
        }
    }

    /**
     * @desc 更新红点（2.1.6 调整：移除等级红点，增加新系统红点）
     */
    public function queueUpdateFlag() {
        $data = array(
            'level'     => 0, // 2.1.6 等级红点已废弃
            'type_list' => array(),
            'book_list' => array(),
        );

        $cardBookList = Static_Data::getCardBookList();
        foreach ($cardBookList as $cardBookRow) {
            $data['book_list'][$cardBookRow['id']]['task']   = $this->getCardBookTaskFlag($cardBookRow['id']);
            $data['book_list'][$cardBookRow['id']]['member'] = $this->getCardBookMemberFlag($cardBookRow['id']);
        }

        // 钻石返还红点
        $diamondInfo = $this->getDiamondReturnInfo();
        if ($diamondInfo['can_gain'] > 0) {
            $data['diamond'] = 1;
        }

        // 宝箱红点
        $chestFlag = 0;
        foreach ($cardBookList as $cardBookRow) {
            $chestData = $this->redis->getPlayerCardBookChest($this->uid, $cardBookRow['id']);
            if (!empty($chestData['count'])) {
                $chestFlag = 1;
                break;
            }
        }
        $data['chest'] = $chestFlag;

        // 2.1.6 注：type_list 聚合基于旧的 type（赛季/巅峰等），
        // 前端如已切换为 book_list 的 category 分类红点，此段可废弃。
        // 暂保留以保证旧前端兼容。
        $typeList = Static_Data::getCardBookTypeList();
        foreach ($typeList as $typeRow) {
            $list = Static_Data::getCardBookListByType($typeRow['type']);
            if (!empty($list)) {
                foreach ($list as $row) {
                    if (empty($data['type_list'][$typeRow['type']]['task'])) {
                        $data['type_list'][$typeRow['type']]['task'] = $data['book_list'][$row['id']]['task'];
                    }
                    if (empty($data['type_list'][$typeRow['type']]['member'])) {
                        $data['type_list'][$typeRow['type']]['member'] = $data['book_list'][$row['id']]['member'];
                    }
                    if (!empty($data['type_list'][$typeRow['type']]['task']) && !empty($data['type_list'][$typeRow['type']]['member'])) {
                        break;
                    }
                }
            }
        }

        M('User_Flag')->setPlayerFlag(array('card_book' => $data));

        Redis()->commitMulti();

        return array('card_book' => $data);
    }

    // ==================== 红点检测 ====================

    /**
     * @desc 获取卡册等级红点（已废弃）
     * @deprecated 2.1.6
     */
    public function getCardBookLevelFlag() {
        return 0;
    }

    /**
     * @desc 获取卡册任务红点（不变）
     */
    public function getCardBookTaskFlag($cardBookId) {
        $flag = 0;
        $playerCardBookMemberDetailInfo = $this->redis->getPlayerCardBookMemberDetailInfo($this->uid, $cardBookId);
        $playerCardBookMemberDetailInfo['num'] = !empty($playerCardBookMemberDetailInfo['num']) ? $playerCardBookMemberDetailInfo['num'] : 0;

        $taskList = array();
        $staticTaskList = Static_Data::getCardBookTaskList($cardBookId);
        if (!empty($staticTaskList)) {
            foreach ($staticTaskList as $staticTaskRow) {
                $staticTaskInfo = Static_Data::getCardBookTaskInfo($staticTaskRow['id']);
                $taskList[$staticTaskRow['id']] = !empty($staticTaskInfo['num']) ? $staticTaskInfo['num'] : 0;
            }
            $taskIds = array_column($staticTaskList, "id");
            $playerCardBookTaskInfos = $this->redis->pipePlayerCardBookTaskInfo($this->uid, $taskIds, ['gain_reward_time']);

            foreach ($playerCardBookTaskInfos as $index => $playerCardBookTaskInfo) {
                if (!empty($taskList[$taskIds[$index]]) && $playerCardBookMemberDetailInfo['num'] >= $taskList[$taskIds[$index]] && empty($playerCardBookTaskInfo['gain_reward_time'])) {
                    $flag = 1;
                    break;
                }
            }
        }
        return $flag;
    }

    /**
     * @desc 获取卡册球员红点（不变）
     */
    public function getCardBookMemberFlag($cardBookId) {
        $flag = 0;
        $staticCardBookMemberList = Static_Data::getCardBookMemberList($cardBookId);
        if (!empty($staticCardBookMemberList)) {
            $cardIds = array_column($staticCardBookMemberList, "card_id");

            $playerCardBookMemberInfos = $this->redis->pipePlayerCardBookMemberInfo($this->uid, $cardBookId, $cardIds, ['create_time', 'gain_reward_time']);
            if (!empty($playerCardBookMemberInfos)) {
                foreach ($playerCardBookMemberInfos as $playerCardBookMemberInfo) {
                    if (!empty($playerCardBookMemberInfo['create_time']) && empty($playerCardBookMemberInfo['gain_reward_time'])) {
                        $flag = 1;
                        break;
                    }
                }
            }
        }
        return $flag;
    }
}
